import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { giveStock, makeInvoice } from '../support/factories'
import { MandoobDatabase } from '@/db/database'
import { readMeta } from '@/db/meta'
import { pullRouteData } from '@/features/sync/pullRouteData'
import { pushInvoices } from '@/features/sync/pushInvoices'
import type { InvoiceSyncResult, RouteData, SyncApi } from '@/features/sync/syncApi'
import { syncNow } from '@/features/sync/syncEngine'
import { NetworkError } from '@/services/apiClient'

type Sent = { uuid: string; customer_id?: number; new_customer?: unknown }

const routeData = (overrides: Partial<RouteData> = {}): RouteData => ({
  products: [{ id: 10, sku: 'A', name: 'منتج', unit_price_minor: 1050 }],
  customers: [{ id: 1, area_id: 1, name: 'سوبر ماركت النور', phone: null, address: null }],
  areas: [{ id: 1, name: 'وسط البلد' }],
  custody: { assignment_id: 1, business_date: '2026-12-26', lines: [{ product_id: 10, assigned_milli: 5000, balance_milli: 5000 }] },
  open_invoices: [],
  latest_invoices: [],
  latest_collections: [],
  ...overrides,
})

/** Behaves like the server: a known uuid is a duplicate with the same id. */
function fakeServer() {
  const stored = new Map<string, number>()
  const accept = (sent: Sent): InvoiceSyncResult => {
    const status = stored.has(sent.uuid) ? 'duplicate' : 'created'
    if (status === 'created') stored.set(sent.uuid, stored.size + 1)
    return { uuid: sent.uuid, status, server_id: stored.get(sent.uuid) ?? 0, customer_id: sent.customer_id ?? 77, invoice_number: 'INV-1' }
  }
  const api = {
    sendInvoices: vi.fn(async (invoices: unknown[]) => (invoices as Sent[]).map(accept)),
    fetchRouteData: vi.fn<SyncApi['fetchRouteData']>(async () => ({ data: routeData(), etag: 'v1' })),
    sendPayments: vi.fn<SyncApi['sendPayments']>(async (payments) => payments.map(({ uuid }) => ({ uuid, status: 'created' }))),
    requestPhotoUpload: vi.fn<SyncApi['requestPhotoUpload']>(async (photo) => ({ upload: { url: `https://store/${photo.uuid}`, headers: {} } })),
    sendFile: vi.fn<SyncApi['sendFile']>(async () => undefined),
    completePhoto: vi.fn<SyncApi['completePhoto']>(async () => undefined),
  }
  return { stored, accept, api }
}

describe('sync', () => {
  let db: MandoobDatabase
  let server: ReturnType<typeof fakeServer>

  beforeEach(() => {
    db = new MandoobDatabase(`test-${crypto.randomUUID()}`)
    server = fakeServer()
  })
  afterEach(() => db.delete())

  const addInvoices = (count: number) =>
    db.invoices.bulkAdd(Array.from({ length: count }, (_, index) => makeInvoice({ device_number: `D07-${index}`, issued_at: new Date(index * 1000).toISOString() })))
  const statuses = async () => (await db.invoices.toArray()).map((invoice) => invoice.sync_status)

  it('sends everything in small batches, oldest first', async () => {
    await addInvoices(23)
    await pushInvoices(db, server.api)

    expect(server.api.sendInvoices.mock.calls.map(([batch]) => batch.length)).toEqual([10, 10, 3])
    expect((server.api.sendInvoices.mock.calls[0]?.[0][0] as { device_number: string }).device_number).toBe('D07-0')
    expect(new Set(await statuses())).toEqual(new Set(['synced']))
  })

  it('keeps an invoice whose answer was lost and sends it again without a duplicate', async () => {
    await addInvoices(1)
    server.api.sendInvoices.mockImplementationOnce(async (invoices) => {
      ;(invoices as Sent[]).forEach(server.accept)
      throw new NetworkError('dropped')
    })

    await expect(pushInvoices(db, server.api)).rejects.toThrow(NetworkError)
    expect(await statuses()).toEqual(['pending'])

    await pushInvoices(db, server.api)
    expect(await statuses()).toEqual(['synced'])
    expect(server.stored.size).toBe(1)
  })

  it('marks a rejected invoice with the reason and never deletes it', async () => {
    await addInvoices(1)
    server.api.sendInvoices.mockImplementationOnce(async ([sent]) => [{ uuid: (sent as Sent).uuid, status: 'rejected', errors: { total_minor: ['الإجمالي غلط'] } }])
    await pushInvoices(db, server.api)

    expect((await db.invoices.toArray())[0]).toMatchObject({ sync_status: 'failed', last_error: 'الإجمالي غلط', attempts: 1 })
  })

  it('stops instead of looping when the server asks to retry', async () => {
    await addInvoices(1)
    server.api.sendInvoices.mockImplementation(async ([sent]) => [{ uuid: (sent as Sent).uuid, status: 'retry' }])
    await pushInvoices(db, server.api)

    expect(server.api.sendInvoices).toHaveBeenCalledTimes(1)
    expect(await statuses()).toEqual(['pending'])
  })

  it('sends a new customer inside the invoice and learns its server id', async () => {
    const customer = { uuid: crypto.randomUUID(), name: 'كشك', area_id: 1, phone: null }
    await db.new_customers.add(customer)
    await db.invoices.add(makeInvoice({ customer_id: null, new_customer: customer }))
    await pushInvoices(db, server.api)

    const sent = server.api.sendInvoices.mock.calls[0]?.[0][0]
    expect(sent).toMatchObject({ new_customer: customer })
    expect(sent).not.toHaveProperty('customer_id')
    expect((await db.invoices.toArray())[0]?.customer_id).toBe(77)
    expect(await db.new_customers.count()).toBe(0)
  })

  it('takes sales the server has not counted off the downloaded stock', async () => {
    await db.invoices.bulkAdd([
      makeInvoice({ device_number: 'a', sync_status: 'failed' }),
      makeInvoice({ device_number: 'b', sync_status: 'synced' }),
      makeInvoice({ device_number: 'c', assignment_id: 99 }),
    ])
    await pullRouteData(db, server.api)

    expect((await db.stock.toArray())[0]).toMatchObject({ assigned_milli: 5000, available_milli: 3000 })
  })

  it('replaces the old custody and old records', async () => {
    await giveStock(db)
    await db.customers.put({ id: 9, area_id: 1, name: 'قديم', phone: null, address: null })
    server.api.fetchRouteData.mockResolvedValueOnce({ data: routeData({ custody: null }), etag: 'v2' })
    await pullRouteData(db, server.api)

    expect([await db.stock.count(), await db.customers.get(9)]).toEqual([0, undefined])
  })

  it('keeps the offline copy when nothing changed, and still records the time', async () => {
    await pullRouteData(db, server.api)
    server.api.fetchRouteData.mockResolvedValueOnce(null)
    await pullRouteData(db, server.api)

    expect(server.api.fetchRouteData).toHaveBeenLastCalledWith('v1')
    expect(await db.products.count()).toBe(1)
    expect(await readMeta(db, 'last_synced_at')).toBeDefined()
  })

  it('runs once when asked twice at the same time', async () => {
    await addInvoices(1)
    await Promise.all([syncNow(db, server.api), syncNow(db, server.api)])

    expect(server.api.sendInvoices).toHaveBeenCalledTimes(1)
    expect(server.api.fetchRouteData).toHaveBeenCalledTimes(1)
  })
})
