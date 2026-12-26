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
  balance_milli: number
}

export interface Custody {
  id: number
  seller_id: number
  seller_name: string
  status: 'open' | 'reconciling' | 'closed'
  notes: string | null
  lines: CustodyLine[]
}

export interface CustodyDay {
  date: string
  today: string
  custodies: Custody[]
}
