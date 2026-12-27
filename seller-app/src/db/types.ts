/**
 * Records stored on the device. Money is an integer in minor units (piasters) and quantities are
 * integers in thousandths, so the phone and the server's DECIMAL columns can never disagree by a rounding error.
 * Timestamps are ISO 8601 in UTC; dates are YYYY-MM-DD.
 */
export type SyncStatus = 'pending' | 'syncing' | 'synced' | 'failed'
export type PhotoSyncStatus = 'pending' | 'uploading' | 'uploaded' | 'failed'
export type PhotoType = 'paper_invoice' | 'place'
export type PaymentType = 'cash' | 'installments' | 'deferred'
export type PaymentStatus = 'unpaid' | 'partial' | 'paid'
export type LocationStatus = 'captured' | 'low_accuracy' | 'unavailable' | 'permission_denied' | 'timeout'

interface SyncState<TStatus> {
  sync_status: TStatus
  attempts: number
  last_error: string | null
}

export type InvoiceLocation =
  | { status: 'captured' | 'low_accuracy'; latitude: number; longitude: number; accuracy_m: number; captured_at: string }
  | { status: Exclude<LocationStatus, 'captured' | 'low_accuracy'> }

export interface LocalInvoiceItem {
  product_id: number
  product_name: string
  quantity_milli: number
  unit_price_minor: number
  line_total_minor: number
}

export interface LocalInvoice extends SyncState<SyncStatus> {
  uuid: string
  device_number: string
  /** Null until the server knows a customer that was registered on this device. */
  customer_id: number | null
  new_customer: NewCustomer | null
  customer_name: string
  assignment_id: number
  business_date: string
  payment_type: PaymentType
  payment_status: PaymentStatus
  items: LocalInvoiceItem[]
  total_minor: number
  paid_minor: number
  location: InvoiceLocation
  issued_at: string
  server_id: number | null
  invoice_number: string | null
  /** What the server refused, by field. Missing on invoices refused before the app kept it. */
  refused_fields?: string[]
  /** When the seller last corrected it after a refusal. */
  corrected_at?: string
}

/** Registered by the seller offline. It travels inside its invoices. */
export interface NewCustomer {
  uuid: string
  name: string
  /** Null when the area is not in the company's list yet: then area_name carries it. */
  area_id: number | null
  /** This and the address are missing on customers saved by an older version of the app. */
  area_name?: string | null
  address?: string | null
  phone: string | null
}

/** Synced inside its invoice, so it has no sync state of its own. */
export interface LocalInstallment {
  uuid: string
  invoice_uuid: string
  sequence: number
  due_date: string
  amount_minor: number
}

/** Cash the seller took for an invoice after the sale. */
export interface LocalPayment extends SyncState<SyncStatus> {
  uuid: string
  invoice_uuid: string
  /** Kept here because a paid invoice leaves the receivables. */
  customer_name: string
  device_number: string
  amount_minor: number
  business_date: string
  collected_at: string
}

/** An invoice that still has money to collect, whichever phone sold it. */
export interface Receivable {
  uuid: string
  device_number: string
  customer_name: string
  business_date: string
  total_minor: number
  /** Without payments still waiting on this phone. */
  paid_minor: number
  installments: { due_date: string; amount_minor: number }[]
}

/** A sale the server has, from any of the seller's phones. It carries corrections the admin made since. */
export type AccountInvoice = Pick<LocalInvoice, 'uuid' | 'device_number' | 'customer_name' | 'business_date' | 'issued_at' | 'payment_type' | 'total_minor' | 'paid_minor'>

/** Money the server knows the seller collected, on any phone. */
export type AccountCollection = Pick<LocalPayment, 'uuid' | 'business_date' | 'amount_minor'>

export interface LocalInvoicePhoto extends SyncState<PhotoSyncStatus> {
  uuid: string
  invoice_uuid: string
  type: PhotoType
  /** Null once the server has checked its copy: the phone keeps the thumbnail and gets the space back. */
  blob: Blob | null
  thumb_blob: Blob
  mime: 'image/webp' | 'image/jpeg'
  size_bytes: number
  width: number
  height: number
  sha256: string
  captured_at: string
}

export interface StockLine {
  assignment_id: number
  product_id: number
  business_date: string
  assigned_milli: number
  available_milli: number
}

export interface CachedProduct {
  id: number
  sku: string | null
  name: string
  unit_price_minor: number
}

export interface CachedCustomer {
  id: number
  area_id: number
  name: string
  phone: string | null
  address: string | null
}

export interface CachedArea {
  id: number
  name: string
}

/** Cursors, last-synced times, the device identity and the local invoice counter. */
export interface MetaEntry {
  key: string
  value: unknown
}
