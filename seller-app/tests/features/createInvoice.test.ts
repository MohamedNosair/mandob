import { afterEach, beforeEach, describe, expect, it } from 'vitest'
import { giveStock, makeSale } from '../support/factories'
import { MandoobDatabase } from '@/db/database'
import { createInvoice, nextDeviceNumber, NotEnoughStock } from '@/features/invoices/createInvoice'
import { dayStock } from '@/features/stock/dayStock'

describe('creating an invoice on the phone', () => {
  let db: MandoobDatabase

  beforeEach(async () => {
    db = new MandoobDatabase(`test-${crypto.randomUUID()}`)
    await giveStock(db)
  })
  afterEach(() => db.delete())

  const available = async () => (await db.stock.get([1, 10]))?.available_milli

  it('saves the invoice, both photos and the stock together', async () => {
    const invoice = await createInvoice(db, makeSale())

    expect(await db.invoices.get(invoice.uuid)).toMatchObject({ total_minor: 2100, paid_minor: 2100, payment_status: 'paid', assignment_id: 1, sync_status: 'pending', location: { status: 'timeout' } })
    expect((await db.invoice_photos.where('[invoice_uuid+type]').between([invoice.uuid, ''], [invoice.uuid, '\uffff']).toArray()).map((photo) => photo.type).sort()).toEqual(['paper_invoice', 'place'])
    expect(await available()).toBe(3000)
  })

  it("counts an unsent sale in the day's stock", async () => {
    await db.products.put({ id: 10, sku: 'P1', name: 'زيت', unit_price_minor: 1050 })
    await createInvoice(db, makeSale())

    expect(await dayStock(db)).toEqual({ business_date: '2026-12-26', lines: [{ product_id: 10, product_name: 'زيت', assigned_milli: 5000, sold_milli: 2000, left_milli: 3000 }] })
    await db.stock.clear()
    expect(await dayStock(db)).toBeNull()
  })

  it('gives the number that was shown to be written on the paper', async () => {
    for (const expected of ['D07-000001', 'D07-000002']) {
      const shown = await nextDeviceNumber(db, 'D07')
      const invoice = await createInvoice(db, makeSale({ lines: [{ product_id: 10, product_name: 'منتج', unit_price_minor: 1050, quantity_milli: 1000 }] }))
      expect([shown, invoice.device_number]).toEqual([expected, expected])
    }
  })

  it('refuses to sell more than the seller holds and saves nothing', async () => {
    await giveStock(db, 1999)

    await expect(createInvoice(db, makeSale())).rejects.toThrow(NotEnoughStock)
    expect([await db.invoices.count(), await db.invoice_photos.count(), await available()]).toEqual([0, 0, 1999])
    expect(await nextDeviceNumber(db, 'D07')).toBe('D07-000001')
  })

  it('takes nothing from the stock when a photo is missing', async () => {
    const sale = makeSale({ payment_type: 'deferred' })

    await expect(createInvoice(db, { ...sale, photos: { paper_invoice: sale.photos.paper_invoice } })).rejects.toThrow('place')
    expect([await db.invoices.count(), await available()]).toEqual([0, 5000])
  })

  it('ADR 0004 #8: saves a cash sale without photos, or with the one that was taken', async () => {
    await createInvoice(db, { ...makeSale(), photos: {} })
    expect(await db.invoice_photos.count()).toBe(0)

    await createInvoice(db, { ...makeSale(), photos: { place: makeSale().photos.place } })
    expect((await db.invoice_photos.toArray()).map((photo) => photo.type)).toEqual(['place'])
  })

  it('sells the last units only once when two saves race', async () => {
    await giveStock(db, 2000)
    const results = await Promise.allSettled([createInvoice(db, makeSale()), createInvoice(db, makeSale())])

    expect(results.map((result) => result.status).sort()).toEqual(['fulfilled', 'rejected'])
    expect(await available()).toBe(0)
  })

  it('removes the draft in the same step, so a crash cannot sell it twice', async () => {
    await db.meta.bulkPut([{ key: 'invoice_draft', value: {} }, { key: 'invoice_draft_place', value: {} }])
    await createInvoice(db, makeSale())

    expect(await db.meta.where('key').startsWith('invoice_draft').count()).toBe(0)
  })

  it('keeps the down payment and the installments', async () => {
    const invoice = await createInvoice(db, makeSale({
      payment_type: 'installments',
      down_payment_minor: 100,
      installments: [{ due_date: '2027-01-26', amount_minor: 1000 }, { due_date: '2027-02-26', amount_minor: 1000 }],
    }))

    expect(invoice).toMatchObject({ paid_minor: 100, payment_status: 'partial' })
    expect((await db.invoice_installments.orderBy('due_date').toArray()).map(({ sequence, amount_minor }) => [sequence, amount_minor])).toEqual([[1, 1000], [2, 1000]])
  })

  it('remembers a customer registered offline for the next invoice', async () => {
    const details = { uuid: crypto.randomUUID(), name: 'كشك جديد', area_id: 1, phone: null }
    const invoice = await createInvoice(db, makeSale({ customer: { kind: 'new', name: details.name, details }, payment_type: 'deferred' }))

    expect(invoice).toMatchObject({ customer_id: null, new_customer: details, payment_status: 'unpaid' })
    expect(await db.new_customers.toArray()).toEqual([details])
  })
})
