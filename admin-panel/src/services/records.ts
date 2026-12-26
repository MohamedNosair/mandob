/** What the admin API answers. */
export interface PhoneContact {
  invoice_prefix: string
  /** Null when logged out. */
  last_seen_at: string | null
}

export interface Phone extends PhoneContact {
  id: number
  is_revoked: boolean
}

export interface Seller {
  id: number
  name: string
  phone: string
  is_active: boolean
  devices: Phone[]
}

export interface Product {
  id: number
  sku: string
  name: string
  unit_price_minor: number
  is_active: boolean
}

export interface Area {
  id: number
  name: string
}

export interface Customer {
  id: number
  area_id: number
  name: string
  phone: string | null
  address: string | null
  is_active: boolean
  needs_review: boolean
}

export interface CustodyLine {
  product_id: number
  product_name: string
  assigned_milli: number
  sold_milli: number
  returned_milli: number
  short_milli: number
  balance_milli: number
}

export interface Custody {
  id: number
  seller_id: number
  seller_name: string
  date: string
  is_closed: boolean
  notes: string | null
  settlement: { cash_expected_minor: number; cash_received_minor: number; notes: string | null } | null
  lines: CustodyLine[]
}

export interface CustodyDetails extends Custody {
  today: string
  /** Null once settled. */
  cash_due_minor: number | null
  seller_phones: PhoneContact[]
  changes: { product_name: string; delta_milli: number; admin_name: string; changed_at: string }[]
}

export interface CustodyDay {
  date: string
  today: string
  custodies: Custody[]
  /** Of earlier days. */
  unsettled: Custody[]
}

export type PaymentType = 'cash' | 'installments' | 'deferred'
export type ReviewReason = 'different_price' | 'exceeds_stock' | 'issued_after_deactivation' | 'arrived_after_custody_closed' | 'device_clock_ahead' | 'overpaid'
export type LocationStatus = 'captured' | 'low_accuracy' | 'unavailable' | 'permission_denied' | 'timeout'

export interface Invoice {
  uuid: string
  invoice_number: string
  /** Written on the paper. */
  device_number: string
  customer_id: number
  customer_name: string
  seller_name: string
  area_name: string
  business_date: string
  payment_type: PaymentType
  payment_status: 'unpaid' | 'partial' | 'paid'
  total_minor: number
  balance_minor: number
  /** Only what no admin reviewed yet. */
  review_reasons: ReviewReason[]
}

export interface ListedInvoice extends Invoice {
  missing_photos: number
  location_status: LocationStatus
}

export type InvoiceTotals = Partial<Record<PaymentType, { count: number; total_minor: number; balance_minor: number }>>

export interface InvoiceFlag {
  reason: ReviewReason
  details: Record<string, number>[] | null
  reviewed_at: string | null
  reviewer_name: string | null
}

export interface Photo {
  type: 'paper_invoice' | 'place'
  /** Works for a few minutes only. */
  url: string
  captured_at: string
}

export interface Payment {
  uuid: string
  /** After its corrections. */
  amount_minor: number
  excess_minor: number
  collector_name: string
  collected_at: string
  corrections: { change_minor: number; reason: string; admin_name: string; corrected_at: string }[]
}

export interface InvoiceDetails extends Invoice {
  collector_name: string
  issued_at: string
  received_at: string
  paid_at_sale_minor: number
  items: { product_id: number; product_name: string; quantity_milli: number; unit_price_minor: number; line_total_minor: number }[]
  installments: { due_date: string; amount_minor: number; remaining_minor: number }[]
  payments: Payment[]
  flags: InvoiceFlag[]
  transfers: { from_name: string; to_name: string; admin_name: string; moved_at: string }[]
  location: { status: LocationStatus; latitude: number | null; longitude: number | null; accuracy_m: number | null }
  photos: Photo[]
}

export interface Debt {
  customer_id: number
  customer_name: string
  phone: string | null
  area_name: string
  invoice_count: number
  balance_minor: number
  overdue_minor: number
  due_today_minor: number
  overdue_since: string | null
}

export interface MapInvoice extends Invoice {
  latitude: number
  longitude: number
}

export interface InvoiceMap {
  points: MapInvoice[]
  without_location: number
  /** Only the latest invoices are shown. */
  is_cut: boolean
}
