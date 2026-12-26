import type { MandoobDatabase } from '@/db/database'
import type { LocalInvoice, PhotoType } from '@/db/types'

export interface RefusedItem {
  uuid: string
  kind: 'invoice' | PhotoType
  customer_name: string
  device_number: string
  reason: string | null
}

/** What the server refused and will not be sent again on its own. */
export async function refusedItems(db: MandoobDatabase): Promise<RefusedItem[]> {
  const [invoices, photos] = await Promise.all([
    db.invoices.where({ sync_status: 'failed' }).toArray(),
    db.invoice_photos.where({ sync_status: 'failed' }).toArray(),
  ])
  const owners = await db.invoices.bulkGet(photos.map((photo) => photo.invoice_uuid))
  const describe = (invoice: LocalInvoice | undefined) => ({ customer_name: invoice?.customer_name ?? '', device_number: invoice?.device_number ?? '' })

  return [
    ...invoices.map((invoice): RefusedItem => ({ uuid: invoice.uuid, kind: 'invoice', ...describe(invoice), reason: invoice.last_error })),
    ...photos.map((photo, index): RefusedItem => ({ uuid: photo.uuid, kind: photo.type, ...describe(owners[index]), reason: photo.last_error })),
  ]
}

export async function sendAgain(db: MandoobDatabase, { uuid, kind }: RefusedItem): Promise<void> {
  if (kind === 'invoice') await db.invoices.update(uuid, { sync_status: 'pending' })
  else await db.invoice_photos.update(uuid, { sync_status: 'pending', attempts: 0 })
}
