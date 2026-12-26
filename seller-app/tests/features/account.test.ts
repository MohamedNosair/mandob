import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory } from 'vue-router'
import { makeInvoice } from '../support/factories'
import { createAppRouter } from '@/app/router'
import { db } from '@/db'
import AccountPage from '@/features/account/AccountPage.vue'
import { useSessionStore } from '@/features/auth/sessionStore'

const session = { token: 'abc', invoice_prefix: 'D07', user: { id: 1, name: 'سيد', phone: '+201012345678', role: 'seller' } }
const respond = (status: number, body: unknown) => vi.fn<typeof fetch>(async () => new Response(JSON.stringify(body), { status }))

describe('the account page', () => {
  beforeEach(async () => {
    setActivePinia(createPinia())
    await Promise.all(db.tables.map((table) => table.clear()))
    await db.meta.put({ key: 'session', value: session })
    await useSessionStore().restore()
  })
  afterEach(() => vi.unstubAllGlobals())

  const open = () => mount(AccountPage, { global: { plugins: [createAppRouter(createMemoryHistory())] } })
  const button = (page: ReturnType<typeof open>, text: string) => page.findAll('button').find((candidate) => candidate.text() === text)

  async function changePassword(fetchMock: typeof fetch) {
    vi.stubGlobal('fetch', fetchMock)
    const page = open()
    const [current, next] = page.findAll('input')
    await current?.setValue('old-secret')
    await next?.setValue('new-secret')
    await page.get('form').trigger('submit')
    await flushPromises()
    return page
  }

  async function logOut(fetchMock: typeof fetch) {
    vi.stubGlobal('fetch', fetchMock)
    const page = open()
    await button(page, 'تسجيل خروج')?.trigger('click')
    await button(page, 'تسجيل خروج')?.trigger('click')
    await vi.waitFor(() => expect(page.find('[role=alert]').exists() || !useSessionStore().session).toBe(true))
    return page
  }

  it('changes the password and forgets what was typed', async () => {
    const fetchMock = respond(200, { data: { changed: true } })
    const page = await changePassword(fetchMock)

    expect(JSON.parse(String(fetchMock.mock.calls[0]?.[1]?.body))).toEqual({ current_password: 'old-secret', password: 'new-secret' })
    expect(page.get('[role=status]').text()).toContain('الباسورد اتغيّر')
    expect(page.findAll('input').map((input) => input.element.value)).toEqual(['', ''])
  })

  it('shows a wrong current password under its field', async () => {
    const page = await changePassword(respond(422, { errors: { current_password: ['الباسورد الحالي غلط.'] } }))

    expect(page.get('[role=alert]').text()).toBe('الباسورد الحالي غلط.')
  })

  it('logs out and keeps the unsent work', async () => {
    await db.invoices.add(makeInvoice())
    await logOut(respond(200, { data: {} }))

    expect(await db.meta.get('session')).toBeUndefined()
    expect(await db.invoices.count()).toBe(1)
  })

  it('stays logged in when there is no internet', async () => {
    const page = await logOut(vi.fn(() => Promise.reject(new TypeError('Failed to fetch'))))

    expect(page.get('[role=alert]').text()).toContain('مش عارفين نوصل للسيرفر')
    expect(useSessionStore().isLoggedIn).toBe(true)
  })

  it('logs out when the server had already dropped the token', async () => {
    await logOut(respond(401, {}))

    expect(useSessionStore().isLoggedIn).toBe(false)
  })
})
