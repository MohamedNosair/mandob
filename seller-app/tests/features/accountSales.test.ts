import { afterEach, beforeEach, describe, expect, it } from 'vitest'
import { makeInvoice } from '../support/factories'
import { MandoobDatabase } from '@/db/database'
import type { AccountInvoice } from '@/db/types'
import { cashInHand } from '@/features/home/cashInHand'
import { salesOfDay } from '@/features/invoices/accountSales'
import { recentInvoices } from '@/features/invoices/recentInvoices'

const DAY = '2026-12-26'
const sale = (overrides: Partial<AccountInvoice> = {}): AccountInvoice => ({
  uuid: crypto.randomUUID(), device_number: 'D01-000001', customer_name: 'النور', business_date: DAY, issued_at: '2026-12-26T08:00:00.000Z',
  payment_type: 'cash', total_minor: 1000, paid_minor: 1000, ...overrides,
})

describe("ADR 0010: the seller's sales on every phone", () => {
  let db: MandoobDatabase

  beforeEach(() => {
    db = new MandoobDatabase(`test-${crypto.randomUUID()}`)
  })
  afterEach(() => db.delete())

  it('shows a new phone what was sold and collected on another one', async () => {
    await db.account_invoices.bulkPut([sale(), sale({ business_date: '2026-12-25' })])
    await db.account_collections.put({ uuid: 'p', business_date: DAY, amount_minor: 250 })

    expect(await salesOfDay(db, DAY)).toHaveLength(1)
    expect(await cashInHand(db, DAY)).toBe(1250)
    expect((await recentInvoices(db, 100)).map(({ sync_status }) => sync_status)).toEqual(['synced', 'synced'])
  })

  it('counts a sale of this phone once, with the correction of the admin, and keeps the unsent ones', async () => {
    const synced = makeInvoice({ device_number: 'D07-1', business_date: DAY, issued_at: '2026-12-26T09:00:00.000Z', sync_status: 'synced' })
    const unsent = makeInvoice({ device_number: 'D07-2', business_date: DAY, issued_at: '2026-12-26T10:00:00.000Z', sync_status: 'pending', total_minor: 300, paid_minor: 300 })
    await db.invoices.bulkAdd([synced, unsent])
    await db.account_invoices.put(sale({ uuid: synced.uuid, device_number: 'D07-1', issued_at: synced.issued_at, total_minor: 700, paid_minor: 700 }))

    expect(await cashInHand(db, DAY)).toBe(1000)
    expect((await recentInvoices(db, 100)).map(({ device_number, sync_status, total_minor }) => [device_number, sync_status, total_minor])).toEqual([['D07-2', 'pending', 300], ['D07-1', 'synced', 700]])
  })
})
