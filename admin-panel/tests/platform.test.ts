import { mount } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory } from 'vue-router'
import { open, Refusal, serve, settle } from './support/server'
import { createAppRouter } from '@/app/router'
import { byUrgency, localToday, nextMonth, paidInMonth, stateOf } from '@/shared/subscription'
import type { Company } from '@/services/records'

const company: Company = { id: 3, name: 'النور', code: 'el-nour', is_active: true, ends_on: '2027-01-26', days_left: 5, renewals: [] }
const lists = { 'GET platform/companies': { data: [company] }, 'GET platform/people': { data: [{ company_id: 3, admins: [{ id: 8, name: 'منى', phone: '+201011112222', may_sell: false }], sellers_count: 2, last_seen_at: null }] } }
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

  it('adds up what was paid this month, and lists who needs a renewal first', () => {
    const paid = (amount_minor: number, recorded_at: string) => ({ id: amount_minor, amount_minor, ends_on: '2027-01-26', recorded_at })
    const renewals = [paid(50000, '2026-12-10T09:00:00Z'), paid(700, '2026-11-10T09:00:00Z'), paid(20000, '2026-12-20T09:00:00Z')]
    expect(paidInMonth([{ ...company, renewals }, company], '2026-12-26')).toBe(70000)

    const stopped = { ...company, is_active: false }
    const running = { ...company, days_left: null }
    const ended = { ...company, days_left: -2 }
    expect([stopped, running, company, ended].sort(byUrgency)).toEqual([ended, company, running, stopped])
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

  it('is not mentioned on the login page of the clients, and leads back to it', async () => {
    serve({})
    const { wrapper } = await open('/login', { isLoggedIn: false })
    expect(wrapper.find('a[href*="platform"]').exists()).toBe(false)
    expect(wrapper.text()).not.toContain('المنصة')

    const platform = await open('/platform/login', { isLoggedIn: false })
    expect(platform.wrapper.get('a[href="/login"]').text()).toBe('أدمن عند عميل؟ ادخل من هنا')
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

  it('shows nothing of the panel while its first page is still loading', async () => {
    const calls = serve(lists)
    await open('/platform', { isPlatform: true })
    const { default: App } = await import('@/app/App.vue')
    const early = mount(App, { global: { plugins: [createAppRouter(createMemoryHistory())] } })
    expect(early.find('nav').exists()).toBe(false)
    expect(calls.every(({ path }) => path.startsWith('platform/'))).toBe(true)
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

  async function fillCompany(wrapper: Wrapper) {
    await press(wrapper, 'ضيف عميل')
    const [name, code] = wrapper.findAll('dialog input')
    await name?.setValue('النور')
    await code?.setValue('el-nour')
    await wrapper.get('dialog form').trigger('submit')
  }

  it('adds a client in two steps and saves nothing before its admin is there', async () => {
    const calls = serve({ ...lists, 'POST platform/companies': { data: { id: 3 } } })
    const { wrapper } = await open('/platform', { isPlatform: true })
    await press(wrapper, 'ضيف عميل')
    await wrapper.get('dialog form').trigger('submit')
    expect(wrapper.findAll('dialog [role=alert]')).toHaveLength(2)
    await press(wrapper, 'ضيف عميل')

    await fillCompany(wrapper)
    expect(wrapper.get('dialog [aria-current=step]').text()).toContain('حساب الأدمن')
    expect(calls.some(({ method }) => method === 'POST')).toBe(false)

    const [name, phone, password] = wrapper.findAll('dialog input')
    await name?.setValue('منى')
    await phone?.setValue('01011112222')
    await password?.setValue('a-long-password')
    await wrapper.findAll('dialog input[type=radio]')[1]?.setValue()
    await wrapper.get('dialog form').trigger('submit')
    await settle()
    expect(calls.find(({ method }) => method === 'POST')?.body).toMatchObject({ name: 'النور', code: 'el-nour', admin: { name: 'منى', phone: '01011112222', password: 'a-long-password', may_sell: true } })
    expect(wrapper.find('dialog').exists()).toBe(false)
  })

  it('changes what an admin may do after a confirmation', async () => {
    const calls = serve({ ...lists, 'PUT platform/companies/3/admins/8/selling': { data: {} } })
    const { wrapper } = await open('/platform', { isPlatform: true })
    expect(wrapper.get('article').text()).toContain('أدمن فقط')
    await press(wrapper, 'غيّر')
    await press(wrapper, 'خليه مندوب كمان')
    expect(calls.find(({ method }) => method === 'PUT')?.body).toEqual({ may_sell: true })
    expect(wrapper.find('dialog').exists()).toBe(false)
  })

  it('returns to the step the server refused, and keeps what was typed', async () => {
    const refusals = [new Refusal(422, { 'admin.phone': ['رقم غلط'] }), new Refusal(422, { code: ['الكود متسجل'] })]
    serve({ ...lists, 'POST platform/companies': () => refusals.shift() })
    const { wrapper } = await open('/platform', { isPlatform: true })
    await fillCompany(wrapper)

    await wrapper.get('dialog form').trigger('submit')
    await settle()
    expect(wrapper.get('dialog [role=alert]').text()).toBe('رقم غلط')

    await wrapper.get('dialog form').trigger('submit')
    await settle()
    expect(wrapper.get('dialog [role=alert]').text()).toBe('الكود متسجل')
    expect(wrapper.get<HTMLInputElement>('dialog input').element.value).toBe('النور')
  })

  it('stops a company only after a confirmation', async () => {
    const calls = serve({ ...lists, 'PUT platform/companies/3/status': { data: company } })
    const { wrapper } = await open('/platform', { isPlatform: true })
    await press(wrapper, 'وقّف العميل')
    expect(calls.some(({ method }) => method === 'PUT')).toBe(false)
    await wrapper.get('dialog .btn-danger').trigger('click')
    await settle()
    expect(calls.find(({ method }) => method === 'PUT')?.body).toEqual({ is_active: false })
  })
})
