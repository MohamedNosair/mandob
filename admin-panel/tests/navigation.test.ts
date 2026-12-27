import { afterEach, describe, expect, it, vi } from 'vitest'
import { open, Refusal, serve, settle } from './support/server'

afterEach(() => {
  vi.restoreAllMocks()
  vi.unstubAllEnvs()
  vi.unstubAllGlobals()
})

const home = { 'GET admin/second-factor': { data: { is_on: false } }, 'GET admin/areas': { data: [] }, 'GET admin/sellers': { data: [] }, 'GET admin/sellers/5/custodies?page=1': { data: [], meta: { current_page: 1, last_page: 1, total: 0 } } }

describe('the side bar', () => {
  it('leads to the account and to the seller app', async () => {
    vi.stubEnv('VITE_SELLER_APP_URL', 'https://seller.test/')
    serve(home)
    const { wrapper } = await open('/areas')

    expect(wrapper.findAll('a[href="/account"]').some((link) => link.text() === 'حسابي')).toBe(true)
    expect(wrapper.get('a[href="https://seller.test/"]').text()).toBe('ادخل كمندوب')
  })

  it('offers the seller app to an admin who sells, not to one who only manages', async () => {
    vi.stubEnv('VITE_SELLER_APP_URL', 'https://seller.test/')
    serve(home)
    const { wrapper, router } = await open('/areas', { maySell: false })
    expect(wrapper.text()).not.toContain('ادخل كمندوب')
    await router.push('/more')
    await settle()
    expect(wrapper.text()).not.toContain('ادخل كمندوب')
  })

  it('hides the seller app when its address is not set', async () => {
    vi.stubEnv('VITE_SELLER_APP_URL', '')
    serve(home)
    const { wrapper } = await open('/areas')

    expect(wrapper.text()).not.toContain('ادخل كمندوب')
  })

  it('goes one step back, and to the section when the page was opened from a link', async () => {
    serve(home)
    const { wrapper, router } = await open('/areas')
    const back = () => wrapper.findAll('button').find((button) => button.text() === 'رجوع')
    const goBack = vi.spyOn(router, 'back').mockImplementation(() => undefined)
    const history = vi.spyOn(router.options.history, 'state', 'get').mockReturnValue({ back: '/more' })
    await back()?.trigger('click')
    expect(goBack).toHaveBeenCalledOnce()

    history.mockReturnValue({})
    await router.push('/sellers/5/custodies')
    await settle()
    const push = vi.spyOn(router, 'push').mockResolvedValue(undefined)
    await back()?.trigger('click')
    expect(push).toHaveBeenCalledWith(expect.objectContaining({ name: 'sellers' }))
  })

  it('has no way back on the first page', async () => {
    serve({ 'GET admin/custodies': new Refusal(500), 'GET admin/sellers': new Refusal(500), 'GET admin/seller-cash': new Refusal(500) })
    const { wrapper } = await open('/')

    expect(wrapper.findAll('button').some((button) => button.text() === 'رجوع')).toBe(false)
  })

  it('logs out from any page', async () => {
    const calls = serve({ ...home, 'POST auth/logout': { data: {} } })
    const { wrapper, router } = await open('/areas')
    await wrapper.findAll('button').find((button) => button.text() === 'تسجيل خروج')?.trigger('click')
    await settle()

    expect(calls.some(({ path }) => path === 'auth/logout')).toBe(true)
    await vi.waitFor(() => expect(router.currentRoute.value.name).toBe('login'))
  })
})
