import type { InvoiceToCreate } from '@/features/invoices/createInvoice'
import type { MandoobDatabase } from '@/db/database'
import type { LocalInvoice, LocalInvoicePhoto } from '@/db/types'
import type { CompressedPhoto } from '@/services/photoCompression'

export function makePhoto(): CompressedPhoto {
  const blob = new Blob(['photo'], { type: 'image/webp' })
  return { blob, thumb_blob: blob, mime: 'image/webp', size_bytes: 5, width: 4, height: 3, sha256: 'a'.repeat(64), captured_at: '2026-12-26T08:00:00.000Z' }
}

export function makeInvoice(overrides: Partial<LocalInvoice> = {}): LocalInvoice {
  return {
    uuid: crypto.randomUUID(),
    device_number: 'D07-000001',
    customer_id: 1,
    new_customer: null,
    customer_name: 'سوبر ماركت النور',
    assignment_id: 1,
    business_date: '2026-12-26',
    payment_type: 'cash',
    payment_status: 'paid',
    items: [{ product_id: 10, product_name: 'منتج', quantity_milli: 2000, unit_price_minor: 1050, line_total_minor: 2100 }],
    total_minor: 2100,
    paid_minor: 2100,
    location: { status: 'timeout' },
    issued_at: '2026-12-26T08:00:00Z',
    server_id: null,
    invoice_number: null,
    sync_status: 'pending',
    attempts: 0,
    last_error: null,
    ...overrides,
  }
}

/** Two units of product 10, paid in cash by a known customer. */
export function makeSale(draft: Partial<InvoiceToCreate['draft']> = {}): InvoiceToCreate {
  return {
    draft: {
      customer: { kind: 'known', id: 1, name: 'سوبر ماركت النور' },
      lines: [{ product_id: 10, product_name: 'منتج', unit_price_minor: 1050, quantity_milli: 2000 }],
      payment_type: 'cash',
      down_payment_minor: 0,
      installments: [],
      ...draft,
    },
    photos: { paper_invoice: makePhoto(), place: makePhoto() },
    location: { status: 'timeout' },
    invoicePrefix: 'D07',
  }
}

export async function giveStock(db: MandoobDatabase, available_milli = 5000): Promise<void> {
  await db.stock.put({ assignment_id: 1, product_id: 10, business_date: '2026-12-26', assigned_milli: 5000, available_milli })
}

export const makeInvoicePhoto = (overrides: Partial<LocalInvoicePhoto> = {}): LocalInvoicePhoto => ({
  ...makePhoto(), uuid: crypto.randomUUID(), invoice_uuid: crypto.randomUUID(), type: 'place', sync_status: 'pending', attempts: 0, last_error: null, ...overrides,
})
