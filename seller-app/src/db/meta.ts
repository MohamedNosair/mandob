import type { MandoobDatabase } from './database'

import type { InvoiceDraft } from '@/features/invoices/draft'
import type { CompressedPhoto } from '@/services/photoCompression'

/** Everything kept in the meta store, by key. */
export interface MetaValues {
  route_data_etag: string
  last_synced_at: string
  /** One counter per invoice prefix: a seller who returns to a shared phone must not reuse his numbers. */
  [counter: `invoice_counter:${string}`]: number
  invoice_draft: InvoiceDraft
  invoice_draft_paper_invoice: CompressedPhoto
  invoice_draft_place: CompressedPhoto
}

export async function readMeta<K extends keyof MetaValues>(db: MandoobDatabase, key: K): Promise<MetaValues[K] | undefined> {
  return (await db.meta.get(key))?.value as MetaValues[K] | undefined
}

export async function writeMeta<K extends keyof MetaValues>(db: MandoobDatabase, key: K, value: MetaValues[K]): Promise<void> {
  await db.meta.put({ key, value })
}
