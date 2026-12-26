import { afterEach, describe, expect, it, vi } from 'vitest'
import { open, Refusal, serve, settle } from './support/server'

const day = { data: { date: '2026-12-27', today: '2026-12-27', custodies: [], unsettled: [] } }
const home = { 'GET admin/custodies': day, 'GET admin/sellers': { data: [] } }

async function logIn(wrapper: Awaited<ReturnType<typeof open>>['wrapper']) {
  await wrapper.get('input[type=tel]').setValue('01000000000')
  await wrapper.get('input[type=password]').setValue('secret')
  await wrapper.get('form').trigger('submit')
  await settle()
}

describe('session', () => {
  afterEach(() => vi.unstubAllGlobals())

  it('sends a guest to the login page and an admin on to the panel', async () => {
    const calls = serve({ 'POST auth/admin-login': { data: { token: 'new', user: { name: 'أسماء', phone: '+20' } } }, ...home })
    const { wrapper, router } = await open('/products', { isLoggedIn: false })
    expect(router.currentRoute.value.name).toBe('login')

    await logIn(wrapper)

    expect(router.currentRoute.value.name).toBe('custody')
    expect(calls.at(-1)?.token).toBe('Bearer new')
    expect(JSON.parse(String(sessionStorage.getItem('session'))).token).toBe('new')
  })

  it('shows why a login was refused, and asks for the company code only when needed', async () => {
    serve({ 'POST auth/admin-login': new Refusal(422, { tenant_code: ['اكتب كود الشركة الصحيح.'] }) })
    const { wrapper } = await open('/login', { isLoggedIn: false })
    expect(wrapper.text()).not.toContain('كود الشركة')

    await logIn(wrapper)

    expect(wrapper.get('[role=alert]').text()).toBe('اكتب كود الشركة الصحيح.')
  })

  it('returns to the login page with a reason when the server ends the session', async () => {
    serve({ 'GET admin/products': new Refusal(401) })
    const { wrapper, router } = await open('/products')

    expect(router.currentRoute.value.name).toBe('login')
    expect(wrapper.text()).toContain('الجلسة انتهت')
    expect(sessionStorage.getItem('session')).toBeNull()
  })

  it('stays logged in when logging out did not reach the server', async () => {
    serve({ 'POST auth/logout': new Refusal(500) })
    const { wrapper, router } = await open('/account')
    await wrapper.findAll('button').find((button) => button.text() === 'تسجيل خروج')?.trigger('click')
    await settle()

    expect(router.currentRoute.value.name).toBe('account')
    expect(wrapper.get('[role=alert]').text()).toContain('حصلت مشكلة')
  })

  it('switches the language and the direction, and remembers it', async () => {
    serve(home)
    const { wrapper } = await open('/')
    await wrapper.get('button[aria-label="Passer au français"]').trigger('click')

    expect(document.documentElement.dir).toBe('ltr')
    expect(wrapper.get('h1').text()).toBe('Dotation des vendeurs')
    expect(localStorage.getItem('language')).toBe('fr')

    await wrapper.get('button[aria-label="التبديل إلى العربية"]').trigger('click')
    expect(document.documentElement.dir).toBe('rtl')
  })
})
