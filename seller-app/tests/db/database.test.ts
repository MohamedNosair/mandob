import Dexie from 'dexie'
import { afterEach, beforeEach, describe, expect, it } from 'vitest'
import { MandoobDatabase } from '@/db/database'
import type { StockLine } from '@/db/types'
import { makeInvoice } from '../support/factories'

const stockLine: StockLine = {
  assignment_id: 1,
  product_id: 10,
  business_date: '2026-12-26',
  assigned_milli: 5000,
  available_milli: 5000,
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
      ['account_collections', 'account_invoices', 'areas', 'customers', 'invoice_installments', 'invoice_photos', 'invoices', 'meta', 'new_customers', 'payments', 'products', 'receivables', 'stock'],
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

  it('asks for all route data again after the update that added the latest sales', async () => {
    const before = new Dexie('upgraded')
    before.version(4).stores({ meta: 'key' })
    await before.table('meta').bulkPut([{ key: 'route_data_etag', value: 'old' }, { key: 'last_synced_at', value: 'then' }])
    before.close()

    const updated = new MandoobDatabase('upgraded')
    expect((await updated.meta.toArray()).map(({ key }) => key)).toEqual(['last_synced_at'])
    await updated.delete()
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
