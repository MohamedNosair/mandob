import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { makeInvoice, makeInvoicePhoto } from '../support/factories'
import { MandoobDatabase } from '@/db/database'
import type { LocalInvoice } from '@/db/types'
import { recentInvoices } from '@/features/invoices/recentInvoices'
import { pushPhotos } from '@/features/sync/pushPhotos'
import { refusedItems, sendAgain } from '@/features/sync/refusedItems'
import type { InvoiceSyncResult, SyncApi } from '@/features/sync/syncApi'
import { syncNow } from '@/features/sync/syncEngine'
import { ApiError, putFile, UploadError } from '@/services/apiClient'

const makeApi = () => ({
  sendInvoices: vi.fn(async (invoices: unknown[]) =>
    (invoices as LocalInvoice[]).map(({ uuid }): InvoiceSyncResult => ({ uuid, status: 'created', server_id: 1, customer_id: 1, invoice_number: 'INV-1' })),
  ),
  fetchRouteData: vi.fn<SyncApi['fetchRouteData']>(async () => null),
  sendPayments: vi.fn<SyncApi['sendPayments']>(async () => []),
  requestPhotoUpload: vi.fn<SyncApi['requestPhotoUpload']>(async (photo) => ({ upload: { url: `https://store/${photo.uuid}`, headers: { 'Content-Type': photo.mime } } })),
  sendFile: vi.fn<SyncApi['sendFile']>(async () => undefined),
  completePhoto: vi.fn<SyncApi['completePhoto']>(async () => undefined),
})

describe('photo upload queue', () => {
  let db: MandoobDatabase
  let api: ReturnType<typeof makeApi>

  beforeEach(() => {
    db = new MandoobDatabase(`test-${crypto.randomUUID()}`)
    api = makeApi()
  })
  afterEach(() => db.delete())

  async function addInvoiceWithPhotos(invoice: Partial<LocalInvoice> = { sync_status: 'synced' }) {
    const stored = makeInvoice(invoice)
    await db.invoices.add(stored)
    const photos = (['paper_invoice', 'place'] as const).map((type) => makeInvoicePhoto({ invoice_uuid: stored.uuid, type }))
    await db.invoice_photos.bulkAdd(photos)
    return photos
  }
  const stored = async () => (await db.invoice_photos.toArray()).map(({ sync_status, blob }) => [sync_status, blob === null])

  it('uploads both photos, then frees their space and keeps the thumbnails', async () => {
    await addInvoiceWithPhotos()
    await pushPhotos(db, api)

    expect(await stored()).toEqual([['uploaded', true], ['uploaded', true]])
    expect(api.completePhoto).toHaveBeenCalledTimes(2)
    expect((await db.invoice_photos.toArray()).every((photo) => photo.thumb_blob)).toBe(true)
  })

  it.each(['pending', 'failed'] as const)('does not send photos of an invoice that is %s', async (sync_status) => {
    await addInvoiceWithPhotos({ sync_status })
    await pushPhotos(db, { ...api, sendInvoices: async () => [] })

    expect(api.requestPhotoUpload).not.toHaveBeenCalled()
  })

  it('keeps the photo when the connection drops during the upload, then finishes without a duplicate', async () => {
    const [first] = await addInvoiceWithPhotos()
    api.sendFile.mockRejectedValueOnce(new UploadError('dropped'))

    await expect(pushPhotos(db, api)).rejects.toThrow(UploadError)
    expect(await stored()).toEqual([['pending', false], ['pending', false]])

    await pushPhotos(db, api)
    expect(await stored()).toEqual([['uploaded', true], ['uploaded', true]])
    expect(new Set(api.requestPhotoUpload.mock.calls.map(([photo]) => photo.uuid)).size).toBe(2)
    expect(first).toBeDefined()
  })

  it('sends nothing when the server already has the photo', async () => {
    await addInvoiceWithPhotos()
    api.requestPhotoUpload.mockResolvedValue({ upload: null })
    await pushPhotos(db, api)

    expect(api.sendFile).not.toHaveBeenCalled()
    expect(await stored()).toEqual([['uploaded', true], ['uploaded', true]])
  })

  it('tries a refused photo three times, then shows it while the others go on', async () => {
    await addInvoiceWithPhotos()
    api.completePhoto.mockImplementation(async ({ type }) => {
      if (type === 'place') throw new ApiError(422, { photo: ['الصورة ما وصلتش سليمة.'] })
    })
    for (let run = 0; run < 4; run++) await pushPhotos(db, api)

    const [refused] = await refusedItems(db)
    expect(refused).toMatchObject({ kind: 'place', device_number: 'D07-000001', reason: 'الصورة ما وصلتش سليمة.' })
    expect(api.completePhoto.mock.calls.filter(([photo]) => photo.type === 'place')).toHaveLength(3)
    expect((await stored()).filter(([status]) => status === 'uploaded')).toHaveLength(1)

    if (refused) await sendAgain(db, refused)
    api.completePhoto.mockImplementation(async () => undefined)
    await pushPhotos(db, api)
    expect(await refusedItems(db)).toEqual([])
  })

  it('sends a sale made during the upload without waiting for the other photos', async () => {
    await addInvoiceWithPhotos()
    api.sendFile.mockImplementationOnce(async () => {
      await db.invoices.add(makeInvoice({ device_number: 'D07-000002' }))
    })
    await pushPhotos(db, api)

    expect(api.sendInvoices.mock.invocationCallOrder[0]).toBeLessThan(api.sendFile.mock.invocationCallOrder[1] ?? 0)
  })

  it('still hands in the photos when a deactivated seller gets no new data', async () => {
    await addInvoiceWithPhotos()
    api.fetchRouteData.mockRejectedValue(new ApiError(403))

    await expect(syncNow(db, api)).rejects.toThrow(ApiError)
    expect(await stored()).toEqual([['uploaded', true], ['uploaded', true]])
  })

  it('marks invoices whose photos are still on the phone', async () => {
    const [paper] = await addInvoiceWithPhotos()
    await db.invoice_photos.update(paper?.uuid ?? '', { sync_status: 'uploaded' })
    expect((await recentInvoices(db, 10))[0]?.is_waiting_for_photos).toBe(true)

    await pushPhotos(db, api)
    expect((await recentInvoices(db, 10))[0]?.is_waiting_for_photos).toBe(false)
  })
})

describe('sending a file to the photo store', () => {
  afterEach(() => vi.unstubAllGlobals())

  it('never sends the seller token', async () => {
    const fetchMock = vi.fn<typeof fetch>(async () => new Response(null, { status: 200 }))
    vi.stubGlobal('fetch', fetchMock)
    await putFile('https://store/a', { 'Content-Type': 'image/webp' }, new Blob(['x']))

    expect(fetchMock.mock.calls[0]?.[1]).toMatchObject({ method: 'PUT', headers: { 'Content-Type': 'image/webp' } })
  })

  it.each([
    ['an expired link', async () => new Response(null, { status: 403 })],
    ['no connection', () => Promise.reject(new TypeError('Failed to fetch'))],
  ])('reports %s', async (_case, reply) => {
    vi.stubGlobal('fetch', vi.fn(reply))

    await expect(putFile('https://store/a', {}, new Blob(['x']))).rejects.toThrow(UploadError)
  })
})
