/** What the admin API answers. */
export interface Phone {
  id: number
  invoice_prefix: string
  is_revoked: boolean
  last_seen_at: string | null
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
  seller_last_seen_at: string | null
  changes: { product_name: string; delta_milli: number; admin_name: string; changed_at: string }[]
}

export interface CustodyDay {
  date: string
  today: string
  custodies: Custody[]
  /** Of earlier days. */
  unsettled: Custody[]
}
