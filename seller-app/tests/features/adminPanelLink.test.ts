import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { makeInvoice } from '../support/factories'
import { db } from '@/db'
import AdminPanelLink from '@/features/account/AdminPanelLink.vue'
import { useSessionStore } from '@/features/auth/sessionStore'
import { useSyncStore } from '@/features/sync/syncStore'

const logInAs = (role: string) => {
  useSessionStore().session = { token: 't', invoice_prefix: 'D01', user: { id: 1, name: 'أسماء', phone: '+20', role } }
}

beforeEach(async () => {
  await Promise.all(db.tables.map((table) => table.clear()))
  setActivePinia(createPinia())
  vi.stubEnv('VITE_ADMIN_PANEL_URL', 'https://panel.test/')
})
afterEach(() => {
  vi.unstubAllEnvs()
  vi.unstubAllGlobals()
})

describe('the way to the admin panel', () => {
  it('is there for an admin and not for a seller', () => {
    logInAs('admin')
    expect(mount(AdminPanelLink).get('a').attributes('href')).toBe('https://panel.test/')
    logInAs('seller')
    expect(mount(AdminPanelLink).find('a').exists()).toBe(false)
  })
})

describe('a sync the server could not finish', () => {
  it('says so instead of looking done', async () => {
    logInAs('seller')
    const invoice = makeInvoice()
    await db.invoices.put(invoice)
    vi.stubGlobal('fetch', async (url: string) =>
      Response.json(url.includes('sync/invoices') ? { data: [{ uuid: invoice.uuid, status: 'retry' }] } : { data: { products: [], customers: [], areas: [], custody: null, open_invoices: [], latest_invoices: [], latest_collections: [] } }),
    )
    const store = useSyncStore()
    await store.sync()

    expect(store.errorKey).toBe('errors.notTaken')
  })
})
