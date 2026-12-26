import type { CachedArea, CachedCustomer, CachedProduct } from '@/db/types'
import { apiGet, apiPost, type ApiReply } from '@/services/apiClient'

export type InvoiceSyncResult =
  | { uuid: string; status: 'created' | 'duplicate'; server_id: number; customer_id: number; invoice_number: string }
  | { uuid: string; status: 'rejected'; errors: Record<string, string[]> }
  | { uuid: string; status: 'retry' }

export interface RouteData {
  products: CachedProduct[]
  customers: CachedCustomer[]
  areas: CachedArea[]
  custody: {
    assignment_id: number
    business_date: string
    lines: { product_id: number; assigned_milli: number; balance_milli: number }[]
  } | null
}

export interface SyncApi {
  sendInvoices(invoices: unknown[]): Promise<InvoiceSyncResult[]>
  fetchRouteData(etag: string | undefined): Promise<ApiReply<RouteData> | null>
}

export function createSyncApi(token: string): SyncApi {
  return {
    sendInvoices: (invoices) => apiPost('sync/invoices', { invoices }, token),
    fetchRouteData: (etag) => apiGet('route-data', { token, etag }),
  }
}
