import { afterEach, describe, expect, it, vi } from 'vitest'
import { open, Refusal, serve, settle } from './support/server'
import { localToday, nextMonth, stateOf } from '@/features/platform/subscription'
import type { Company } from '@/services/records'

const company: Company = { id: 3, name: 'النور', code: 'el-nour', is_active: true, ends_on: '2027-01-26', days_left: 5, renewals: [] }
const lists = { 'GET platform/companies': { data: [company] }, 'GET platform/people': { data: [{ company_id: 3, admins: [{ name: 'منى', phone: '+201011112222' }], sellers_count: 2, last_seen_at: null }] } }
type Wrapper = Awaited<ReturnType<typeof open>>['wrapper']
const press = async (wrapper: Wrapper, label: string) => {
  await wrapper.findAll('button').find((button) => button.text() === label)?.trigger('click')
  await settle()
}

describe('subscription rules', () => {
  it('tells running, ending soon, ended and stopped apart', () => {
    const state = (days_left: number | null, is_active = true) => stateOf({ is_active, days_left })
    expect([state(null), state(8), state(7), state(0), state(-1), state(30, false)]).toEqual(['running', 'running', 'soon', 'soon', 'ended', 'stopped'])
  })

  it('suggests one more month from the current end, or from today once it ended', () => {
    expect(nextMonth('2027-01-15', '2027-01-02')).toBe('2027-02-15')
    expect(nextMonth('2026-11-15', '2026-12-26')).toBe('2027-01-26')
    expect(nextMonth(null, '2027-01-31')).toBe('2027-02-28')
    expect(localToday(new Date(2027, 0, 5, 0, 10))).toBe('2027-01-05')
  })
})

describe('platform', () => {
  afterEach(() => vi.unstubAllGlobals())

  it('can be reached from the login page of the companies, and back', async () => {
    serve({})
    const { wrapper } = await open('/login', { isLoggedIn: false })
    expect(wrapper.get('a[href="/platform/login"]').text()).toBe('صاحب المنصة؟ ادخل من هنا')

    const platform = await open('/platform/login', { isLoggedIn: false })
    expect(platform.wrapper.get('a[href="/login"]').text()).toBe('أدمن شركة؟ ادخل من هنا')
  })

  it('has its own login, home and logout', async () => {
    const calls = serve({ 'POST auth/platform-login': { data: { token: 'new', user: { name: 'المنصة', phone: '+20' } } }, 'POST platform/logout': { data: {} }, ...lists })
    const { wrapper, router } = await open('/platform', { isLoggedIn: false })
    expect(router.currentRoute.value.name).toBe('platformLogin')
    await wrapper.get('input[type=tel]').setValue('01200000000')
    await wrapper.get('input[type=password]').setValue('secret')
    await wrapper.get('form').trigger('submit')
    await settle()

    expect(router.currentRoute.value.name).toBe('platform')
    expect(wrapper.text()).toContain('منى')
    expect(wrapper.text()).toContain('قرب يخلص')
    expect(wrapper.text()).not.toContain('العهدة')

    await press(wrapper, 'تسجيل خروج')
    expect(calls.at(-1)?.path).toBe('platform/logout')
    expect(router.currentRoute.value.name).toBe('platformLogin')
  })

  it('keeps a super admin out of the panel and an admin out of the platform', async () => {
    serve({ ...lists, 'GET admin/custodies': new Refusal(500), 'GET admin/sellers': new Refusal(500), 'GET admin/seller-cash': new Refusal(500) })
    expect((await open('/products', { isPlatform: true })).router.currentRoute.value.name).toBe('platform')
    expect((await open('/platform')).router.currentRoute.value.name).toBe('custody')
  })

  it('records a renewal with its amount, and asks for one that cannot be read', async () => {
    const calls = serve({ ...lists, 'POST platform/companies/3/renewals': { data: company } })
    const { wrapper } = await open('/platform', { isPlatform: true })
    await press(wrapper, 'جدّد الاشتراك')
    await wrapper.get('dialog input[inputmode=decimal]').setValue('abc')
    await wrapper.get('dialog form').trigger('submit')
    expect(wrapper.get('dialog [role=alert]').text()).toContain('رقم صحيح')

    await wrapper.get('dialog input[type=date]').setValue('2027-02-26')
    await wrapper.get('dialog input[inputmode=decimal]').setValue('٥٠٠')
    await wrapper.get('dialog form').trigger('submit')
    await settle()
    expect(calls.find(({ method }) => method === 'POST')?.body).toEqual({ ends_on: '2027-02-26', amount_minor: 50000 })
    expect(wrapper.find('dialog').exists()).toBe(false)
  })

  it('asks for the first admin right after a company is added', async () => {
    const calls = serve({ ...lists, 'POST platform/companies': { data: company }, 'POST platform/companies/3/admins': { data: {} } })
    const { wrapper } = await open('/platform', { isPlatform: true })
    await press(wrapper, 'ضيف شركة')
    await wrapper.get('dialog form').trigger('submit')
    await settle()
    expect(wrapper.get('dialog').text()).toContain('أدمن جديد لـ النور')

    await wrapper.get('dialog form').trigger('submit')
    await settle()
    expect(calls.some(({ path }) => path === 'platform/companies/3/admins')).toBe(true)
  })

  it('stops a company only after a confirmation', async () => {
    const calls = serve({ ...lists, 'PUT platform/companies/3/status': { data: company } })
    const { wrapper } = await open('/platform', { isPlatform: true })
    await press(wrapper, 'وقّف الشركة')
    expect(calls.some(({ method }) => method === 'PUT')).toBe(false)
    await wrapper.get('dialog .btn-danger').trigger('click')
    await settle()
    expect(calls.find(({ method }) => method === 'PUT')?.body).toEqual({ is_active: false })
  })
})
