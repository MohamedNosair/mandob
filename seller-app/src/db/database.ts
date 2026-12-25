import Dexie, { type EntityTable, type Table } from 'dexie'
import type {
  CachedArea,
  CachedCustomer,
  CachedProduct,
  LocalInstallment,
  LocalInvoice,
  LocalInvoicePhoto,
  LocalPayment,
  MetaEntry,
  StockLine,
} from './types'

export class MandoobDatabase extends Dexie {
  declare invoices: EntityTable<LocalInvoice, 'uuid'>
  declare invoice_installments: EntityTable<LocalInstallment, 'uuid'>
  declare payments: EntityTable<LocalPayment, 'uuid'>
  declare invoice_photos: EntityTable<LocalInvoicePhoto, 'uuid'>
  declare stock: Table<StockLine, [assignmentId: number, productId: number]>
  declare products: EntityTable<CachedProduct, 'id'>
  declare customers: EntityTable<CachedCustomer, 'id'>
  declare areas: EntityTable<CachedArea, 'id'>
  declare meta: EntityTable<MetaEntry, 'key'>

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
  }
}
