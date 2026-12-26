import { pushInvoices } from './pushInvoices'
import type { SyncApi } from './syncApi'
import type { MandoobDatabase } from '@/db/database'
import type { LocalInvoicePhoto } from '@/db/types'
import { ApiError } from '@/services/apiClient'

const UNPROCESSABLE = 422
const MAX_REFUSALS = 3

/** Sends photos one at a time, and only those whose invoice is already on the server. */
export async function pushPhotos(db: MandoobDatabase, api: SyncApi): Promise<void> {
  const waiting = await db.invoice_photos.where({ sync_status: 'pending' }).primaryKeys()

  for (const uuid of waiting) {
    const photo = await db.invoice_photos.get(uuid)
    const invoice = photo && (await db.invoices.get(photo.invoice_uuid))
    if (invoice?.sync_status !== 'synced') continue

    await pushPhoto(db, api, photo as LocalInvoicePhoto)
    // A hundred photos can take an hour: a sale made meanwhile must not wait for them.
    await pushInvoices(db, api)
  }
}

async function pushPhoto(db: MandoobDatabase, api: SyncApi, photo: LocalInvoicePhoto): Promise<void> {
  try {
    const { upload } = await api.requestPhotoUpload(photo)

    if (upload && photo.blob) {
      await api.sendFile(upload.url, upload.headers, photo.blob)
      await api.completePhoto(photo)
    }
    await db.invoice_photos.update(photo.uuid, { sync_status: 'uploaded', blob: null, last_error: null })
  } catch (error) {
    if (!(error instanceof ApiError) || error.status !== UNPROCESSABLE) throw error
    await recordRefusal(db, photo, error)
  }
}

/** The server refused this photo only, so the others go on. A file damaged on the way deserves another try. */
async function recordRefusal(db: MandoobDatabase, photo: LocalInvoicePhoto, error: ApiError): Promise<void> {
  const attempts = photo.attempts + 1

  await db.invoice_photos.update(photo.uuid, {
    attempts,
    sync_status: attempts < MAX_REFUSALS ? 'pending' : 'failed',
    last_error: Object.values(error.fieldErrors).flat().join(' '),
  })
}
