import { afterEach, beforeEach, describe, expect, it } from 'vitest'
import { MandoobDatabase } from '@/db/database'
import type { LocalInvoice, StockLine } from '@/db/types'

const stockLine: StockLine = {
  assignment_id: 1,
  product_id: 10,
  business_date: '2026-12-26',
  assigned_milli: 5000,
  available_milli: 5000,
}

function makeInvoice(overrides: Partial<LocalInvoice> = {}): LocalInvoice {
  return {
    uuid: crypto.randomUUID(),
    device_number: 'D07-000001',
    customer_id: 1,
    assignment_id: 1,
    business_date: '2026-12-26',
    payment_type: 'cash',
    payment_status: 'paid',
    items: [{ product_id: 10, product_name: 'منتج', quantity_milli: 2000, unit_price_minor: 1050, line_total_minor: 2100 }],
    total_minor: 2100,
    paid_minor: 2100,
    location: { status: 'timeout' },
    issued_at: '2026-12-26T08:00:00Z',
    server_id: null,
    sync_status: 'pending',
    attempts: 0,
    last_error: null,
    ...overrides,
  }
}

describe('MandoobDatabase', () => {
  let db: MandoobDatabase

  beforeEach(() => {
    db = new MandoobDatabase(`test-${crypto.randomUUID()}`)
  })
  afterEach(() => db.delete())

  it('opens with every store the offline app needs', async () => {
    await db.open()

    expect(db.tables.map((table) => table.name).sort()).toEqual(
      ['areas', 'customers', 'invoice_installments', 'invoice_photos', 'invoices', 'meta', 'payments', 'products', 'stock'],
    )
  })

  it('keeps an invoice across a restart and finds it by sync status', async () => {
    const invoice = makeInvoice()
    await db.invoices.add(invoice)
    db.close()

    const reopened = new MandoobDatabase(db.name)
    expect(await reopened.invoices.where({ sync_status: 'pending' }).toArray()).toEqual([invoice])
    reopened.close()
  })

  it('refuses the same local invoice number twice', async () => {
    await db.invoices.add(makeInvoice())

    await expect(db.invoices.add(makeInvoice())).rejects.toThrow()
  })

  it('rolls the stock back when the invoice cannot be saved', async () => {
    await db.stock.add(stockLine)
    await db.invoices.add(makeInvoice())

    const sale = db.transaction('rw', db.stock, db.invoices, async () => {
      await db.stock.update([1, 10], { available_milli: 3000 })
      await db.invoices.add(makeInvoice())
    })

    await expect(sale).rejects.toThrow()
    expect((await db.stock.get([1, 10]))?.available_milli).toBe(5000)
  })
})
