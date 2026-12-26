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

  it('asks for the second step only after the server did, and keeps what was typed', async () => {
    let attempts = 0
    const calls = serve({ 'POST auth/admin-login': () => (++attempts === 1 ? new Refusal(422, { code: ['اكتب الكود'] }) : { data: { token: 'new', user: { name: 'أسماء', phone: '+20' } } }), ...home })
    const { wrapper, router } = await open('/login', { isLoggedIn: false })
    expect(wrapper.find('[autocomplete=one-time-code]').exists()).toBe(false)
    await logIn(wrapper)

    await wrapper.get('[autocomplete=one-time-code]').setValue('123456')
    await wrapper.get('form').trigger('submit')
    await settle()
    expect(calls[1]?.body).toMatchObject({ phone: '01000000000', password: 'secret', code: '123456' })
    expect(router.currentRoute.value.name).toBe('custody')
  })

  it('switches the second step on and shows the recovery codes once', async () => {
    let isOn = false
    const calls = serve({
      'GET admin/second-factor': () => ({ data: { is_on: isOn, recovery_codes_left: isOn ? 2 : 0 } }),
      'POST admin/second-factor': { data: { secret: 'ABCDEFGH', uri: 'otpauth://totp/x?secret=ABCDEFGH' } },
      'POST admin/second-factor/confirmation': () => {
        isOn = true
        return { data: { recovery_codes: ['AAAAA-BBBBB', 'CCCCC-DDDDD'] } }
      },
    })
    const { wrapper } = await open('/account')
    await wrapper.findAll('button').find((button) => button.text() === 'شغّله')?.trigger('click')
    await wrapper.get('dialog input').setValue('secret')
    await wrapper.get('dialog form').trigger('submit')
    await settle()
    expect(wrapper.get('dialog').text()).toContain('ABCD EFGH')
    expect(wrapper.get('dialog [role=img] path').attributes('d')).toContain('h1v1h-1z')

    await wrapper.get('dialog input').setValue('123456')
    await wrapper.get('dialog form').trigger('submit')
    await settle()
    expect(calls.filter(({ method }) => method === 'POST').map(({ body }) => body)).toEqual([{ current_password: 'secret' }, { code: '123456' }])
    expect(wrapper.findAll('dialog li').map((item) => item.text())).toEqual(['AAAAA-BBBBB', 'CCCCC-DDDDD'])
    expect(wrapper.text()).toContain('فاضل كودين طوارئ')
  })

  it('returns to the login page with a reason when the server ends the session', async () => {
    serve({ 'GET admin/products': new Refusal(401), 'GET admin/store': new Refusal(401) })
    const { wrapper, router } = await open('/products')

    expect(router.currentRoute.value.name).toBe('login')
    expect(wrapper.text()).toContain('الجلسة انتهت')
    expect(sessionStorage.getItem('session')).toBeNull()
  })

  it('stays logged in when logging out did not reach the server', async () => {
    serve({ 'GET admin/second-factor': { data: { is_on: false, recovery_codes_left: 0 } }, 'POST auth/logout': new Refusal(500) })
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
