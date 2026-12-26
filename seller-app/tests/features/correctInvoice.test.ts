import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory } from 'vue-router'
import { giveStock, makeSale } from '../support/factories'
import { createAppRouter } from '@/app/router'
import { db } from '@/db'
import { useSessionStore } from '@/features/auth/sessionStore'
import { correctInvoice, draftOfRefused, productsToCorrect } from '@/features/invoices/correctInvoice'
import { createInvoice, nextDeviceNumber } from '@/features/invoices/createInvoice'
import { useDraftStore } from '@/features/invoices/new/draftStore'
import NewInvoicePage from '@/features/invoices/new/NewInvoicePage.vue'
import SyncQueuePage from '@/features/sync/SyncQueuePage.vue'

const refuse = (uuid: string, refused_fields = ['customer_id']) => db.invoices.update(uuid, { sync_status: 'failed', last_error: 'العميل مش موجود.', attempts: 1, refused_fields })
const available = async () => (await db.stock.toArray()).map((line) => line.available_milli)

/** Two of five units sold, then refused. */
async function refusedSale(draft: Parameters<typeof makeSale>[0] = {}, fields?: string[]) {
  const invoice = await createInvoice(db, makeSale(draft))
  await db.invoices.update(invoice.uuid, { issued_at: '2026-12-25T10:00:00.000Z', business_date: '2026-12-25' })
  await refuse(invoice.uuid, fields)
  return invoice
}

beforeEach(async () => {
  await Promise.all(db.tables.map((table) => table.clear()))
  await db.products.put({ id: 10, sku: 'P', name: 'منتج', unit_price_minor: 1200 })
  await db.customers.put({ id: 2, area_id: 1, name: 'كشك المحطة', phone: null, address: null })
  await giveStock(db)
})

describe('correcting a refused invoice', () => {
  it('opens it without the customer that no longer exists, and keeps the rest', async () => {
    const { uuid } = await refusedSale()
    const { draft, photos } = await draftOfRefused(db, uuid)

    expect(draft).toEqual({ ...makeSale().draft, customer: null, correcting: { uuid, device_number: 'D07-000001' } })
    expect(photos.place?.size_bytes).toBe(5)
  })

  it('keeps the number, the day and the place, and is sent again', async () => {
    const { uuid } = await refusedSale()
    const { draft, photos } = await draftOfRefused(db, uuid)
    await correctInvoice(db, uuid, { draft: { ...draft, customer: { kind: 'known', id: 2, name: 'كشك المحطة' } }, photos, invoicePrefix: 'D07' })

    expect(await db.invoices.toArray()).toMatchObject([
      { uuid, device_number: 'D07-000001', customer_id: 2, business_date: '2026-12-25', issued_at: '2026-12-25T10:00:00.000Z', location: { status: 'timeout' }, sync_status: 'pending', last_error: null, corrected_at: expect.any(String) },
    ])
    expect(await db.invoice_photos.count()).toBe(2)
    expect(await nextDeviceNumber(db, 'D07')).toBe('D07-000002')
  })

  it('takes only the difference from the stock, at the price of the sale', async () => {
    const { uuid } = await refusedSale()
    expect(await productsToCorrect(db, uuid)).toEqual([{ product_id: 10, product_name: 'منتج', unit_price_minor: 1050, available_milli: 5000 }])

    const { draft, photos } = await draftOfRefused(db, uuid)
    const customer = { kind: 'known' as const, id: 2, name: 'كشك المحطة' }
    const lines = (quantity_milli: number) => draft.lines.map((line) => ({ ...line, quantity_milli }))
    await expect(correctInvoice(db, uuid, { draft: { ...draft, customer, lines: lines(6000) }, photos, invoicePrefix: 'D07' })).rejects.toThrow('Not enough')
    expect(await available()).toEqual([3000])

    await correctInvoice(db, uuid, { draft: { ...draft, customer, lines: lines(4000) }, photos, invoicePrefix: 'D07' })
    expect(await available()).toEqual([1000])
  })

  it('leaves the present stock alone for goods of an earlier custody', async () => {
    const { uuid } = await refusedSale()
    await db.stock.clear()
    await db.stock.put({ assignment_id: 2, product_id: 10, business_date: '2026-12-26', assigned_milli: 9000, available_milli: 9000 })
    expect(await productsToCorrect(db, uuid)).toMatchObject([{ available_milli: 2000 }])

    const { draft, photos } = await draftOfRefused(db, uuid)
    const saved = await correctInvoice(db, uuid, { draft: { ...draft, customer: { kind: 'known', id: 2, name: 'x' } }, photos, invoicePrefix: 'D07' })
    expect(saved.assignment_id).toBe(1)
    expect(await available()).toEqual([9000])
  })

  it('moves the sale to the present custody when the server does not know the old one', async () => {
    const { uuid } = await refusedSale({}, ['assignment_id'])
    await db.stock.clear()
    await db.stock.put({ assignment_id: 2, product_id: 10, business_date: '2026-12-26', assigned_milli: 9000, available_milli: 9000 })
    const { draft, photos } = await draftOfRefused(db, uuid)
    const saved = await correctInvoice(db, uuid, { draft: { ...draft, customer: { kind: 'known', id: 2, name: 'x' } }, photos, invoicePrefix: 'D07' })

    expect(saved.assignment_id).toBe(2)
    expect(await available()).toEqual([7000])
  })

  it('replaces the plan and the debt when the payment changes', async () => {
    const { uuid } = await refusedSale({ payment_type: 'installments', down_payment_minor: 100, installments: [{ due_date: '2027-01-26', amount_minor: 2000 }] })
    const { draft, photos } = await draftOfRefused(db, uuid)
    expect(draft).toMatchObject({ down_payment_minor: 100, installments: [{ due_date: '2027-01-26', amount_minor: 2000 }] })

    await correctInvoice(db, uuid, { draft: { ...draft, customer: { kind: 'known', id: 2, name: 'x' }, payment_type: 'cash' }, photos, invoicePrefix: 'D07' })
    expect([await db.invoice_installments.count(), await db.receivables.count()]).toEqual([0, 0])
  })

  it('never changes an invoice that was sent meanwhile', async () => {
    const { uuid } = await refusedSale()
    const { draft, photos } = await draftOfRefused(db, uuid)
    await db.invoices.update(uuid, { sync_status: 'synced' })

    await expect(correctInvoice(db, uuid, { draft, photos, invoicePrefix: 'D07' })).rejects.toThrow()
  })
})

describe('the button on the sync screen', () => {
  beforeEach(() => {
    vi.stubGlobal('fetch', vi.fn(() => Promise.reject(new TypeError('Failed to fetch'))))
    setActivePinia(createPinia())
    useSessionStore().session = { token: 't', invoice_prefix: 'D07', user: { id: 1, name: 'سيد', phone: '+20', role: 'seller' } }
  })
  afterEach(() => vi.unstubAllGlobals())

  async function openSync() {
    const router = createAppRouter(createMemoryHistory())
    await router.push('/sync')
    const wrapper = mount(SyncQueuePage, { global: { plugins: [router] } })
    const button = () => wrapper.findAll('button').find((candidate) => candidate.text() === 'عدّلها')
    await vi.waitFor(() => expect(button()).toBeDefined())
    return { router, wrapper, button }
  }

  async function pressCorrect() {
    const { router, wrapper, button } = await openSync()
    await button()?.trigger('click')
    return { router, wrapper }
  }

  it('shows what was sold, so the seller recognizes the invoice', async () => {
    await refusedSale()
    const { wrapper } = await openSync()
    const card = wrapper.get('li').text()

    for (const text of ['سوبر ماركت النور', 'العميل مش موجود', 'منتج', '10.50', '21.00', 'كاش']) expect(card).toContain(text)
  })

  it('opens the invoice at what is missing, and can be left without a change', async () => {
    const { uuid } = await refusedSale()
    const { router } = await pressCorrect()
    await vi.waitFor(() => expect(router.currentRoute.value.name).toBe('newInvoice'))
    expect(useDraftStore().step).toBe('customer')

    const page = mount(NewInvoicePage, { global: { plugins: [router] } })
    expect(page.text()).toContain('D07-000001')
    await page.findAll('button').find((button) => button.text() === 'سيب التعديل')?.trigger('click')
    await vi.waitFor(() => expect(router.currentRoute.value.name).toBe('sync'))
    expect((await db.invoices.get(uuid))?.sync_status).toBe('failed')
    expect(useDraftStore().draft.correcting).toBeUndefined()
    page.unmount()
  })

  it('does not throw away an invoice that is being written', async () => {
    await refusedSale()
    const store = useDraftStore()
    await store.load()
    store.draft = makeSale().draft
    await flushPromises()
    const { router, wrapper } = await pressCorrect()

    await vi.waitFor(() => expect(wrapper.find('[role=alert]').text()).toContain('خلّصها الأول'))
    expect(router.currentRoute.value.name).toBe('sync')
    expect(store.draft).toEqual(makeSale().draft)
  })
})
