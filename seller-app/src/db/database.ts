import Dexie, { type EntityTable, type Table } from 'dexie'
import type {
  AccountCollection,
  AccountInvoice,
  CachedArea,
  CachedCustomer,
  CachedProduct,
  LocalInstallment,
  LocalInvoice,
  LocalInvoicePhoto,
  LocalPayment,
  MetaEntry,
  NewCustomer,
  Receivable,
  StockLine,
} from './types'

export class MandoobDatabase extends Dexie {
  declare invoices: EntityTable<LocalInvoice, 'uuid'>
  declare invoice_installments: EntityTable<LocalInstallment, 'uuid'>
  declare payments: EntityTable<LocalPayment, 'uuid'>
  declare receivables: EntityTable<Receivable, 'uuid'>
  declare account_invoices: EntityTable<AccountInvoice, 'uuid'>
  declare account_collections: EntityTable<AccountCollection, 'uuid'>
  declare invoice_photos: EntityTable<LocalInvoicePhoto, 'uuid'>
  declare stock: Table<StockLine, [assignmentId: number, productId: number]>
  declare products: EntityTable<CachedProduct, 'id'>
  declare customers: EntityTable<CachedCustomer, 'id'>
  declare new_customers: EntityTable<NewCustomer, 'uuid'>
  declare areas: EntityTable<CachedArea, 'id'>
  declare meta: EntityTable<MetaEntry, 'key'>

  // eslint-disable-next-line max-lines-per-function -- the schema history: one line per store, in release order
  constructor(name = 'mandoob') {
    super(name)

    // Phones hold unsynced invoices: never edit a released version, add this.version(n + 1) instead.
    this.version(1).stores({
      invoices: 'uuid, &device_number, sync_status, customer_id, business_date, issued_at',
      invoice_installments: 'uuid, &[invoice_uuid+sequence], due_date',
      payments: 'uuid, invoice_uuid, sync_status, collected_at',
      invoice_photos: 'uuid, [invoice_uuid+type], sync_status',
      stock: '[assignment_id+product_id], product_id, business_date',
      products: 'id, name, sku',
      customers: 'id, name, area_id',
      areas: 'id, name',
      meta: 'key',
    })
    this.version(2).stores({ new_customers: 'uuid, name' })
    this.version(3).stores({ invoice_photos: 'uuid, [invoice_uuid+type], sync_status, [sync_status+invoice_uuid]' })
    this.version(4).stores({
      receivables: 'uuid',
      payments: 'uuid, invoice_uuid, sync_status, collected_at, business_date',
    })
    this.version(5).stores({ account_invoices: 'uuid, business_date, issued_at', account_collections: 'uuid, business_date' })
      // The app before this one may have remembered the reply without keeping the new lists: ask for all of it again.
      .upgrade((transaction) => transaction.table('meta').delete('route_data_etag'))
  }
}
