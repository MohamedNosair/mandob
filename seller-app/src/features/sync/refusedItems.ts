import type { MandoobDatabase } from '@/db/database'
import type { LocalInvoice, LocalPayment, PhotoType } from '@/db/types'

export interface RefusedItem {
  uuid: string
  kind: 'invoice' | 'payment' | PhotoType
  customer_name: string
  device_number: string
  reason: string | null
  /** When it happened and how much it was, so the seller recognizes it. Empty for a photo without its invoice. */
  happened_at: string | null
  amount_minor: number | null
  /** The sale itself; a payment has none. */
  sale: Pick<LocalInvoice, 'payment_type' | 'paid_minor' | 'items'> | null
}

/** What the server refused and will not be sent again on its own. */
export async function refusedItems(db: MandoobDatabase): Promise<RefusedItem[]> {
  const [invoices, payments, photos] = await Promise.all([
    db.invoices.where({ sync_status: 'failed' }).toArray(),
    db.payments.where({ sync_status: 'failed' }).toArray(),
    db.invoice_photos.where({ sync_status: 'failed' }).toArray(),
  ])
  const owners = await db.invoices.bulkGet(photos.map((photo) => photo.invoice_uuid))

  return [
    ...invoices.map((invoice): RefusedItem => ({ uuid: invoice.uuid, kind: 'invoice', ...describe(invoice), reason: invoice.last_error })),
    ...payments.map(describePayment),
    ...photos.map((photo, index): RefusedItem => ({ uuid: photo.uuid, kind: photo.type, ...describe(owners[index]), reason: photo.last_error })),
  ]
}

const describe = (invoice: LocalInvoice | undefined) => ({
  customer_name: invoice?.customer_name ?? '',
  device_number: invoice?.device_number ?? '',
  happened_at: invoice?.issued_at ?? null,
  amount_minor: invoice?.total_minor ?? null,
  sale: invoice ? { payment_type: invoice.payment_type, paid_minor: invoice.paid_minor, items: invoice.items } : null,
})

const describePayment = ({ uuid, customer_name, device_number, last_error, collected_at, amount_minor }: LocalPayment): RefusedItem => ({
  uuid,
  kind: 'payment',
  customer_name,
  device_number,
  reason: last_error,
  happened_at: collected_at,
  amount_minor,
  sale: null,
})

export async function sendAgain(db: MandoobDatabase, { uuid, kind }: RefusedItem): Promise<void> {
  if (kind === 'invoice') await db.invoices.update(uuid, { sync_status: 'pending' })
  else if (kind === 'payment') await db.payments.update(uuid, { sync_status: 'pending' })
  else await db.invoice_photos.update(uuid, { sync_status: 'pending', attempts: 0 })
}
