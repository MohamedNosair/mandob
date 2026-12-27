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
  /** An admin who also sells. Only sellers can be edited or stopped from the panel. */
  is_admin: boolean
  devices: Phone[]
}

/** A customer of the platform, as its super admin sees it. */
export interface Company {
  id: number
  name: string
  code: string
  is_active: boolean
  /** The last paid day. Null: no end. */
  ends_on: string | null
  /** 0 on the last paid day, negative once it ended. */
  days_left: number | null
  renewals: { id: number; amount_minor: number; ends_on: string; recorded_at: string }[]
}

export interface CompanyAdmin {
  id: number
  name: string
  phone: string
  /** Also a seller: logs in to the seller app with the same number and password. */
  may_sell: boolean
}
export interface CompanyPeople {
  company_id: number
  admins: CompanyAdmin[]
  sellers_count: number
  last_seen_at: string | null
}

export interface Product {
  id: number
  sku: string | null
  name: string
  unit_price_minor: number
  is_active: boolean
  /** Buy more once the store holds this much or less. */
  restock_at_milli: number | null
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

/** What a seller took since the last settlement and still has to hand over. */
export interface SellerCash {
  seller_id: number
  seller_name: string
  cash_sales_minor: number
  down_payments_minor: number
  collections_minor: number
  total_minor: number
}

export interface CustodyDay {
  date: string
  today: string
  custodies: Custody[]
  /** Of earlier days. */
  unsettled: Custody[]
}

export type PaymentType = 'cash' | 'installments' | 'deferred'
export type ReviewReason = 'different_price' | 'exceeds_stock' | 'issued_after_deactivation' | 'arrived_after_custody_closed' | 'device_clock_ahead' | 'overpaid' | 'corrected_after_refusal'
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

/** What an invoice said at some point. Null is what could not be read in one the server refused. */
export interface InvoiceVersion {
  customer_id: number | null
  customer_name: string | null
  payment_type: string | null
  total_minor: number | null
  paid_minor: number | null
  items: { product_id: number; product_name: string | null; quantity_milli: number; unit_price_minor: number }[]
  /** Missing in one the server refused. */
  installments?: { due_date: string; amount_minor: number }[]
}

export interface InvoiceDetails extends Invoice {
  collector_name: string
  issued_at: string
  received_at: string
  /** When the seller last corrected it on the phone, by the clock of the phone. */
  corrected_at: string | null
  /** Oldest first. */
  refused_versions: (InvoiceVersion & { refused_at: string; errors: string[] })[]
  /** By admins, oldest first: what it said before each one. */
  corrections: (InvoiceVersion & { corrected_at: string; admin_name: string; reason: string })[]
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
