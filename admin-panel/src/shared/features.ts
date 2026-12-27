/** Invoice photos are off (ADR 0016). `VITE_INVOICE_PHOTOS=on` brings them back, together with MEDIA_ENABLED on the server. */
export const hasInvoicePhotos = (): boolean => import.meta.env.VITE_INVOICE_PHOTOS === 'on'
