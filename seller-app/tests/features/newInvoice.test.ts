import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory } from 'vue-router'
import { giveStock, makePhoto, makeSale } from '../support/factories'
import { createAppRouter } from '@/app/router'
import { db } from '@/db'
import { useSessionStore } from '@/features/auth/sessionStore'
import { useDraftStore } from '@/features/invoices/new/draftStore'
import NewInvoicePage from '@/features/invoices/new/NewInvoicePage.vue'

async function startApp() {
  setActivePinia(createPinia())
  useSessionStore().session = { token: 't', invoice_prefix: 'D07', user: { id: 1, name: 'سيد', phone: '+201012345678', role: 'seller' } }
  const store = useDraftStore()
  await store.load()
  return store
}

describe('the new invoice screen', () => {
  beforeEach(async () => {
    vi.stubGlobal('fetch', vi.fn(() => Promise.reject(new TypeError('Failed to fetch'))))
    await Promise.all(db.tables.map((table) => table.clear()))
    await giveStock(db)
  })

  afterEach(() => vi.unstubAllGlobals())

  async function fillDraft() {
    const store = await startApp()
    store.draft = makeSale().draft
    await store.setPhoto('paper_invoice', makePhoto())
    await flushPromises()
    await vi.waitFor(async () => expect(await db.meta.get('invoice_draft')).toBeDefined())
    return store
  }

  it('continues after a restart from the first unfinished step', async () => {
    await fillDraft()
    const store = await startApp()

    expect(store.draft).toEqual(makeSale().draft)
    expect(store.photos.paper_invoice?.size_bytes).toBe(5)
    expect(store.step).toBe('place')
  })

  it('stops the warm-up watch before asking for the position', async () => {
    const calls: string[] = []
    vi.stubGlobal('navigator', {
      onLine: false,
      geolocation: {
        watchPosition: () => calls.push('watch'),
        clearWatch: () => calls.push('stop'),
        getCurrentPosition: (_ok: unknown, fail: PositionErrorCallback) => {
          calls.push('ask')
          fail({ code: 2 } as GeolocationPositionError)
        },
      },
    })
    const store = await fillDraft()
    await store.setPhoto('place', makePhoto())
    store.step = 'review'
    const wrapper = mount(NewInvoicePage, { global: { plugins: [createAppRouter(createMemoryHistory())] } })
    await vi.waitFor(() => expect(wrapper.find('main').exists()).toBe(true))
    await wrapper.get('footer button').trigger('click')

    await vi.waitFor(async () => expect(await db.invoices.count()).toBe(1))
    expect(calls).toEqual(['watch', 'stop', 'ask'])
    wrapper.unmount()
  })

  it('saves without internet or GPS and shows the number', async () => {
    const store = await fillDraft()
    await store.setPhoto('place', makePhoto())
    store.step = 'review'
    const wrapper = mount(NewInvoicePage, { global: { plugins: [createAppRouter(createMemoryHistory())] } })
    await vi.waitFor(() => expect(wrapper.find('footer button').exists()).toBe(true))
    await wrapper.get('footer button').trigger('click')

    await vi.waitFor(() => expect(wrapper.text()).toContain('الفاتورة اتحفظت على الموبايل'))
    expect(wrapper.text()).toContain('D07-000001')
    expect(await db.invoices.count()).toBe(1)
    expect(store.draft.customer).toBeNull()
    wrapper.unmount()
  })
})
