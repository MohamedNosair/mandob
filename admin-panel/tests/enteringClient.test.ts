import { afterEach, describe, expect, it, vi } from 'vitest'
import { open, Refusal, serve, settle } from './support/server'
import type { Company } from '@/services/records'

const company: Company = { id: 3, name: 'النور', code: 'el-nour', is_active: true, ends_on: '2027-01-26', days_left: 5, renewals: [{ id: 1, amount_minor: 50000, ends_on: '2027-01-26', recorded_at: '2026-12-26T09:00:00+00:00' }] }
const platform = { 'GET platform/companies': { data: [company] }, 'GET platform/people': { data: [] }, 'POST platform/companies/3/entry': { data: { token: 'inside' } } }
const panel = { 'GET admin/custodies': new Refusal(500), 'GET admin/sellers': new Refusal(500), 'GET admin/seller-cash': new Refusal(500), 'GET admin/subscription': { data: company } }

async function enter(answers: Record<string, unknown> = {}) {
  const calls = serve({ ...platform, ...panel, ...answers })
  const opened = await open('/platform', { isPlatform: true })
  await opened.wrapper.findAll('button').find((button) => button.text() === 'ادخل لوحته')?.trigger('click')
  await settle()
  return { calls, ...opened }
}

describe('a super admin in the panel of a client', () => {
  afterEach(() => vi.unstubAllGlobals())

  it('works with the token of that client only, and is told whose panel it is', async () => {
    const { calls, wrapper, router } = await enter()

    expect(router.currentRoute.value.name).toBe('custody')
    expect(calls.filter(({ path }) => path.startsWith('admin/')).every(({ token }) => token === 'Bearer inside')).toBe(true)
    expect(wrapper.get('main [role=status]').text()).toContain('إنت جوه لوحة النور')
    expect(wrapper.text()).not.toContain('تسجيل خروج')
  })

  it('returns to the list of clients on leaving, still logged in', async () => {
    const { calls, wrapper, router } = await enter({ 'POST auth/logout': { data: {} } })
    await wrapper.get('main [role=status] button').trigger('click')
    await settle()

    expect(calls.find(({ path }) => path === 'auth/logout')?.token).toBe('Bearer inside')
    expect(router.currentRoute.value.name).toBe('platform')
    expect(calls.at(-1)?.token).toBe('Bearer abc')
  })

  it('returns to the list of clients when the entry ends by itself', async () => {
    const { router } = await enter({ 'GET admin/custodies': new Refusal(401) })
    expect(router.currentRoute.value.name).toBe('platform')
  })

  it('hides the password and the second step, which belong to no client', async () => {
    const { wrapper, router } = await enter()
    await router.push('/account')
    await settle()
    expect(wrapper.text()).toContain('المدفوعات')
    expect(wrapper.find('input[type=password]').exists()).toBe(false)
  })
})

describe('the subscription of a client', () => {
  afterEach(() => vi.unstubAllGlobals())
  const secondFactor = { 'GET admin/second-factor': { data: { is_on: false, recovery_codes_left: 0 } } }

  it('is on the account page with every payment', async () => {
    serve({ ...secondFactor, 'GET admin/subscription': { data: { ...company, days_left: 20 } } })
    const { wrapper } = await open('/account')
    expect(wrapper.text()).toContain('فاضل 20 يوم.')
    expect(wrapper.text()).toContain('500.00')
    expect(wrapper.text()).not.toContain('اشتراكك قرب يخلص')
  })

  it('is mentioned on every page in its last week', async () => {
    serve({ ...panel })
    const { wrapper } = await open('/')
    expect(wrapper.text()).toContain('اشتراكك قرب يخلص. فاضل 5 أيام.')
  })
})
