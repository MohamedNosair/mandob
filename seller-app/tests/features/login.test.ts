import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory } from 'vue-router'
import { makeInvoice } from '../support/factories'
import { createAppRouter } from '@/app/router'
import { db } from '@/db'
import LoginPage from '@/features/auth/LoginPage.vue'
import { useSessionStore } from '@/features/auth/sessionStore'
import { nextDeviceNumber } from '@/features/invoices/createInvoice'

const granted = { token: 'abc', invoice_prefix: 'D07', user: { id: 1, name: 'سيد', phone: '+201012345678', role: 'seller' } }

function respond(status: number, body: unknown) {
  return vi.fn<typeof fetch>(async () => new Response(JSON.stringify(body), { status }))
}

async function submitLogin() {
  const wrapper = mount(LoginPage, { global: { plugins: [createAppRouter(createMemoryHistory())] } })
  await wrapper.get('input[type=tel]').setValue('01012345678')
  await wrapper.get('input[type=password]').setValue('123456')
  await wrapper.get('form').trigger('submit')
  await vi.waitFor(() => expect(wrapper.get('button[type=submit]').attributes('disabled')).toBeUndefined())
  await flushPromises()
  return wrapper
}

describe('login', () => {
  beforeEach(async () => {
    setActivePinia(createPinia())
    await db.meta.clear()
  })
  afterEach(() => vi.unstubAllGlobals())

  it('saves the session, so the next start needs no internet', async () => {
    vi.stubGlobal('fetch', respond(200, { data: granted }))
    await submitLogin()

    setActivePinia(createPinia())
    const nextStart = useSessionStore()
    await nextStart.restore()
    expect(nextStart.session).toEqual(granted)
  })

  it('sends the same device id on every attempt', async () => {
    const fetchMock = respond(422, { errors: { phone: ['غلط'] } })
    vi.stubGlobal('fetch', fetchMock)
    await submitLogin()
    await submitLogin()

    const ids = fetchMock.mock.calls.map(([, init]) => JSON.parse(String(init?.body)).device_uuid)
    expect(ids).toHaveLength(2)
    expect(ids[0]).toBe(ids[1])
  })

  it('shows the server message under its field', async () => {
    vi.stubGlobal('fetch', respond(422, { errors: { phone: ['رقم التليفون أو الباسورد غلط.'] } }))

    const wrapper = await submitLogin()
    const message = wrapper.get('[role=alert]')
    expect(message.text()).toBe('رقم التليفون أو الباسورد غلط.')
    expect(wrapper.get('input[type=tel]').attributes('aria-describedby')).toBe(message.attributes('id'))
  })

  it('asks for the company code only when the server needs it', async () => {
    vi.stubGlobal('fetch', respond(422, { errors: { tenant_code: ['اكتب كود الشركة الصحيح.'] } }))

    expect((await submitLogin()).text()).toContain('كود الشركة')
  })

  it('asks for the code of an admin who switched the second step on', async () => {
    const fetchMock = respond(422, { errors: { code: ['اكتب الكود'] } })
    vi.stubGlobal('fetch', fetchMock)
    const wrapper = await submitLogin()
    await wrapper.get('input[autocomplete=one-time-code]').setValue('123456')
    await wrapper.get('form').trigger('submit')
    await vi.waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(2))

    expect(JSON.parse(String(fetchMock.mock.calls[1]?.[1]?.body)).code).toBe('123456')
  })

  it.each([
    ['no connection', vi.fn(() => Promise.reject(new TypeError('Failed to fetch'))), 'مش عارفين نوصل للسيرفر'],
    ['too many attempts', respond(429, {}), 'محاولات كتير'],
    ['server failure', respond(500, {}), 'حصلت مشكلة'],
  ])('explains: %s', async (_case, fetchMock, message) => {
    vi.stubGlobal('fetch', fetchMock)

    expect((await submitLogin()).get('[role=alert]').text()).toContain(message)
    expect(useSessionStore().isLoggedIn).toBe(false)
  })

  describe('on a phone another seller used', () => {
    async function logInAsNext() {
      const store = useSessionStore()
      store.session = { ...granted, user: { ...granted.user, id: 2 } }
      vi.stubGlobal('fetch', respond(200, { data: granted }))
      return submitLogin()
    }
    beforeEach(async () => {
      await Promise.all(db.tables.map((table) => table.clear()))
    })

    it('is refused while sales are not sent', async () => {
      await db.invoices.add(makeInvoice())

      expect((await logInAsNext()).get('[role=alert]').text()).toContain('لمندوب تاني')
      expect(await db.invoices.count()).toBe(1)
    })

    it('is refused after the first seller logged out too', async () => {
      const store = useSessionStore()
      store.session = { ...granted, user: { ...granted.user, id: 2 } }
      await db.invoices.add(makeInvoice())
      vi.stubGlobal('fetch', respond(200, { data: {} }))
      await store.logOut()
      vi.stubGlobal('fetch', respond(200, { data: granted }))

      expect((await submitLogin()).get('[role=alert]').text()).toContain('لمندوب تاني')
      expect(await db.invoices.count()).toBe(1)
    })

    it('starts clean but never reuses invoice numbers', async () => {
      await db.invoices.add(makeInvoice({ sync_status: 'synced' }))
      await db.meta.put({ key: 'invoice_counter:D07', value: 41 })
      await logInAsNext()

      expect(useSessionStore().session?.user.id).toBe(1)
      expect(await db.invoices.count()).toBe(0)
      expect(await nextDeviceNumber(db, 'D07')).toBe('D07-000042')
    })
  })
})
