import { buildInstallments, buildInvoice, buildPhotos, buildReceivable, takeFromStock, type InvoiceToCreate } from './createInvoice'
import { DRAFT_KEYS, type DraftCustomer, type DraftPhotos, type InvoiceDraft } from './draft'
import { fitToStock } from './fitToStock'
import type { MandoobDatabase } from '@/db/database'
import type { LocalInvoice, StockLine } from '@/db/types'
import { heldProducts, type HeldProduct } from '@/features/stock/heldProducts'

/** It was sent meanwhile, or it is no longer on this phone. */
export class NotRefusedAnymore extends Error {}

type Custody = 'current' | 'earlier' | 'unknown'

/** Whether the goods came from the custody on the phone, from one before it, or from one the server does not know. */
function custodyOf({ assignment_id, refused_fields }: LocalInvoice, stock: StockLine[]): Custody {
  if (refused_fields?.includes('assignment_id')) return 'unknown'
  return stock.some((line) => line.assignment_id === assignment_id) ? 'current' : 'earlier'
}

async function refusedInvoice(db: MandoobDatabase, uuid: string): Promise<LocalInvoice> {
  const invoice = await db.invoices.get(uuid)
  if (invoice?.sync_status !== 'failed') throw new NotRefusedAnymore()
  return invoice
}

/** What the corrected invoice may contain: its own goods, at their price, and what the seller still holds of the same custody. */
export async function productsToCorrect(db: MandoobDatabase, uuid: string): Promise<HeldProduct[]> {
  const invoice = await db.invoices.get(uuid)
  const held = await heldProducts(db)
  const custody = invoice ? custodyOf(invoice, await db.stock.toArray()) : 'unknown'
  if (!invoice || custody === 'unknown') return held
  if (custody === 'earlier') {
    return invoice.items.map(({ product_id, product_name, unit_price_minor, quantity_milli }) => ({ product_id, product_name, unit_price_minor, available_milli: quantity_milli }))
  }

  const own = new Map(invoice.items.map((item) => [item.product_id, item]))
  return held.map((product) => {
    const item = own.get(product.product_id)
    return item ? { ...product, unit_price_minor: item.unit_price_minor, available_milli: product.available_milli + item.quantity_milli } : product
  })
}

/** The refused invoice as a draft, without a customer or goods that no longer exist. */
export async function draftOfRefused(db: MandoobDatabase, uuid: string): Promise<{ draft: InvoiceDraft; photos: DraftPhotos }> {
  const invoice = await refusedInvoice(db, uuid)
  const installments = await db.invoice_installments.where('invoice_uuid').equals(uuid).sortBy('sequence')
  const lines = invoice.items.map(({ product_id, product_name, unit_price_minor, quantity_milli }) => ({ product_id, product_name, unit_price_minor, quantity_milli }))
  const left = fitToStock(lines, await productsToCorrect(db, uuid))
  const isWhole = JSON.stringify(left) === JSON.stringify(lines)

  const draft: InvoiceDraft = {
    customer: await customerOf(db, invoice),
    lines: left,
    payment_type: invoice.payment_type,
    down_payment_minor: invoice.payment_type === 'installments' ? invoice.paid_minor : 0,
    // The plan was made for another total.
    installments: isWhole ? installments.map(({ due_date, amount_minor }) => ({ due_date, amount_minor })) : [],
    correcting: { uuid, device_number: invoice.device_number },
  }

  return { draft, photos: await photosOf(db, uuid) }
}

async function customerOf(db: MandoobDatabase, { customer_id, new_customer, customer_name }: LocalInvoice): Promise<DraftCustomer | null> {
  if (new_customer) return { kind: 'new', name: new_customer.name, details: { ...new_customer } }
  const isKnown = customer_id !== null && (await db.customers.get(customer_id)) !== undefined
  return isKnown ? { kind: 'known', id: customer_id, name: customer_name } : null
}

async function photosOf(db: MandoobDatabase, invoiceUuid: string): Promise<DraftPhotos> {
  const photos: DraftPhotos = {}
  for (const { type, blob, thumb_blob, mime, size_bytes, width, height, sha256, captured_at } of await db.invoice_photos.where('invoice_uuid').equals(invoiceUuid).toArray()) {
    if (blob) photos[type] = { blob, thumb_blob, mime, size_bytes, width, height, sha256, captured_at }
  }
  return photos
}

/** Replaces the refused invoice in one step. The sale itself stays when and where it was, under the number on the paper. */
export function correctInvoice(db: MandoobDatabase, uuid: string, input: Omit<InvoiceToCreate, 'location'>): Promise<LocalInvoice> {
  const stores = [db.invoices, db.invoice_installments, db.invoice_photos, db.stock, db.meta, db.new_customers, db.receivables, db.payments]

  return db.transaction('rw', stores, async () => {
    const refused = await refusedInvoice(db, uuid)
    const sale = { ...input, location: refused.location }
    const { device_number, business_date, issued_at } = refused
    const invoice: LocalInvoice = { ...buildInvoice(sale, await moveStock(db, refused, input.draft), device_number), uuid, business_date, issued_at, corrected_at: new Date().toISOString() }

    await db.invoices.put(invoice)
    await replaceParts(db, sale, invoice)
    return invoice
  })
}

/** Gives the old goods back before the corrected ones are taken. Returns the custody they come from. */
async function moveStock(db: MandoobDatabase, refused: LocalInvoice, draft: InvoiceDraft): Promise<number> {
  const stock = await db.stock.toArray()
  const custody = custodyOf(refused, stock)
  if (custody === 'earlier') return refused.assignment_id

  if (custody === 'current') {
    const sold = new Map(refused.items.map((item) => [item.product_id, item.quantity_milli]))
    await db.stock.bulkPut(stock.map((line) => ({ ...line, available_milli: line.available_milli + (sold.get(line.product_id) ?? 0) })))
  }
  return takeFromStock(db, draft)
}

async function replaceParts(db: MandoobDatabase, sale: InvoiceToCreate, invoice: LocalInvoice): Promise<void> {
  await db.invoice_installments.where('invoice_uuid').equals(invoice.uuid).delete()
  await db.invoice_installments.bulkAdd(buildInstallments(sale.draft, invoice.uuid))
  await db.invoice_photos.where('invoice_uuid').equals(invoice.uuid).delete()
  await db.invoice_photos.bulkAdd(buildPhotos(sale, invoice.uuid))
  await db.receivables.delete(invoice.uuid)
  if (invoice.paid_minor < invoice.total_minor) await db.receivables.add(buildReceivable(sale.draft, invoice))
  if (invoice.new_customer) await db.new_customers.put(invoice.new_customer)
  // Money collected for it meanwhile was shown under the old name.
  await db.payments.where('invoice_uuid').equals(invoice.uuid).modify({ customer_name: invoice.customer_name })
  await db.meta.bulkDelete(DRAFT_KEYS)
}
