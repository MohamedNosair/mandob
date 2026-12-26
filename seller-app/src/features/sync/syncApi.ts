import type { CachedArea, CachedCustomer, CachedProduct, LocalInvoicePhoto } from '@/db/types'
import { apiGet, apiPost, putFile, type ApiReply } from '@/services/apiClient'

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

export type PhotoToSend = Pick<LocalInvoicePhoto, 'uuid' | 'invoice_uuid' | 'type' | 'mime' | 'size_bytes' | 'width' | 'height' | 'sha256' | 'captured_at'>

/** `upload` is null when the server already has the photo. */
export interface PhotoTicket {
  upload: { url: string; headers: Record<string, string> } | null
}

export interface SyncApi {
  sendInvoices(invoices: unknown[]): Promise<InvoiceSyncResult[]>
  fetchRouteData(etag: string | undefined): Promise<ApiReply<RouteData> | null>
  requestPhotoUpload(photo: PhotoToSend): Promise<PhotoTicket>
  sendFile: typeof putFile
  completePhoto(photo: PhotoToSend): Promise<unknown>
}

const photoPath = (photo: PhotoToSend) => `sync/invoices/${photo.invoice_uuid}/photos/${photo.uuid}`

export function createSyncApi(token: string): SyncApi {
  return {
    sendInvoices: (invoices) => apiPost('sync/invoices', { invoices }, token),
    fetchRouteData: (etag) => apiGet('route-data', { token, etag }),
    requestPhotoUpload: (photo) => {
      const { type, mime, size_bytes, width, height, sha256, captured_at } = photo
      return apiPost(`${photoPath(photo)}/upload-url`, { type, mime, size_bytes, width, height, sha256, captured_at }, token)
    },
    sendFile: putFile,
    completePhoto: (photo) => apiPost(`${photoPath(photo)}/complete`, {}, token),
  }
}
