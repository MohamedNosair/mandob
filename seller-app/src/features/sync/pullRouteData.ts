import type { RouteData, SyncApi } from './syncApi'
import type { MandoobDatabase } from '@/db/database'
import { readMeta, writeMeta } from '@/db/meta'
import type { StockLine } from '@/db/types'

/** Replaces the offline copy of products, customers, areas, stock, debts and latest sales in one step. */
export async function pullRouteData(db: MandoobDatabase, api: SyncApi): Promise<void> {
  const reply = await api.fetchRouteData(await readMeta(db, 'route_data_etag'))

  if (reply) await store(db, reply.data, reply.etag)
  await writeMeta(db, 'last_synced_at', new Date().toISOString())
}

function store(db: MandoobDatabase, data: RouteData, etag: string | null): Promise<void> {
  const stores = [db.products, db.customers, db.areas, db.stock, db.receivables, db.invoices, db.account_invoices, db.account_collections, db.meta]

  return db.transaction('rw', stores, async () => {
    await Promise.all([db.products.clear(), db.customers.clear(), db.areas.clear(), db.stock.clear(), db.account_invoices.clear(), db.account_collections.clear()])
    await db.products.bulkPut(data.products)
    await db.customers.bulkPut(data.customers)
    await db.areas.bulkPut(data.areas)
    await db.account_invoices.bulkPut(data.latest_invoices)
    await db.account_collections.bulkPut(data.latest_collections)
    await db.stock.bulkPut(await stockLeft(db, data.custody))
    await replaceReceivables(db, data.open_invoices)
    if (etag) await writeMeta(db, 'route_data_etag', etag)
  })
}

/** Debts of invoices the server has not seen yet exist only here. */
async function replaceReceivables(db: MandoobDatabase, openInvoices: RouteData['open_invoices']): Promise<void> {
  const unsent = await db.invoices.where('sync_status').notEqual('synced').primaryKeys()
  const kept = (await db.receivables.bulkGet(unsent)).filter((receivable) => receivable !== undefined)
  await db.receivables.clear()
  await db.receivables.bulkPut([...openInvoices, ...kept])
}

/** The server has not counted sales that are still on this phone, so they are taken off here. */
async function stockLeft(db: MandoobDatabase, custody: RouteData['custody']): Promise<StockLine[]> {
  if (!custody) return []

  const soldOnPhone = await unsentQuantities(db, custody.assignment_id)

  return custody.lines.map(({ product_id, assigned_milli, balance_milli }) => ({
    assignment_id: custody.assignment_id,
    business_date: custody.business_date,
    product_id,
    assigned_milli,
    available_milli: Math.max(0, balance_milli - (soldOnPhone.get(product_id) ?? 0)),
  }))
}

/** Per product, what unsent invoices took from this custody. */
async function unsentQuantities(db: MandoobDatabase, assignmentId: number): Promise<Map<number, number>> {
  const unsent = await db.invoices.where('sync_status').notEqual('synced').toArray()
  const items = unsent.filter((invoice) => invoice.assignment_id === assignmentId).flatMap((invoice) => invoice.items)
  const quantities = new Map<number, number>()
  for (const item of items) quantities.set(item.product_id, (quantities.get(item.product_id) ?? 0) + item.quantity_milli)

  return quantities
}
