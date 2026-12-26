import { DRAFT_KEYS, needsPhotos, type DraftPhotos, type InvoiceDraft } from './draft'
import { invoiceTotal, lineTotal } from './invoiceMath'
import type { MandoobDatabase } from '@/db/database'
import { readMeta, writeMeta } from '@/db/meta'
import type { InvoiceLocation, LocalInstallment, LocalInvoice, LocalInvoicePhoto, PaymentStatus, PhotoType, Receivable, StockLine } from '@/db/types'
import { businessDate } from '@/shared/format'

export class NotEnoughStock extends Error {
  readonly productName: string

  constructor(productName: string) {
    super(`Not enough stock of ${productName}`)
    this.productName = productName
  }
}

export interface InvoiceToCreate {
  draft: InvoiceDraft
  photos: DraftPhotos
  location: InvoiceLocation
  invoicePrefix: string
}

const DEVICE_NUMBER_DIGITS = 6

/** The number the seller writes on the paper invoice. It is taken only when the invoice is saved. */
export async function nextDeviceNumber(db: MandoobDatabase, prefix: string): Promise<string> {
  return formatNumber(prefix, await nextSequence(db, prefix))
}

const nextSequence = async (db: MandoobDatabase, prefix: string) => ((await readMeta(db, `invoice_counter:${prefix}`)) ?? 0) + 1

const formatNumber = (prefix: string, sequence: number) => `${prefix}-${String(sequence).padStart(DEVICE_NUMBER_DIGITS, '0')}`

/** Saves the sale, its photos and the stock it used together: either all of it is on the phone or none of it. */
export function createInvoice(db: MandoobDatabase, input: InvoiceToCreate): Promise<LocalInvoice> {
  const stores = [db.invoices, db.invoice_installments, db.invoice_photos, db.stock, db.meta, db.new_customers, db.receivables]

  return db.transaction('rw', stores, async () => {
    const assignmentId = await takeFromStock(db, input.draft)
    const sequence = await nextSequence(db, input.invoicePrefix)
    const invoice = buildInvoice(input, assignmentId, formatNumber(input.invoicePrefix, sequence))

    await db.invoices.add(invoice)
    await db.invoice_installments.bulkAdd(buildInstallments(input.draft, invoice.uuid))
    await db.invoice_photos.bulkAdd(buildPhotos(input, invoice.uuid))
    if (invoice.paid_minor < invoice.total_minor) await db.receivables.add(buildReceivable(input.draft, invoice))
    if (invoice.new_customer) await db.new_customers.put(invoice.new_customer)
    await writeMeta(db, `invoice_counter:${input.invoicePrefix}`, sequence)
    // Removed together with the sale: a draft that survives a crash here would be sold twice.
    await db.meta.bulkDelete(DRAFT_KEYS)

    return invoice
  })
}

/** Returns the custody the goods came from. */
export async function takeFromStock(db: MandoobDatabase, draft: InvoiceDraft): Promise<number> {
  let assignmentId = 0

  for (const line of draft.lines) {
    const held: StockLine | undefined = await db.stock.where({ product_id: line.product_id }).first()
    if (!held || held.available_milli < line.quantity_milli) throw new NotEnoughStock(line.product_name)

    assignmentId = held.assignment_id
    await db.stock.put({ ...held, available_milli: held.available_milli - line.quantity_milli })
  }

  return assignmentId
}

// eslint-disable-next-line max-lines-per-function -- one flat record; splitting it would only hide fields
export function buildInvoice({ draft, location }: InvoiceToCreate, assignmentId: number, deviceNumber: string): LocalInvoice {
  if (!draft.customer) throw new Error('An invoice needs a customer')
  const total = invoiceTotal(draft.lines)
  const paid = paidNow(draft, total)
  const now = new Date()

  return {
    uuid: crypto.randomUUID(),
    device_number: deviceNumber,
    customer_id: draft.customer.kind === 'known' ? draft.customer.id : null,
    new_customer: draft.customer.kind === 'new' ? { ...draft.customer.details } : null,
    customer_name: draft.customer.name,
    assignment_id: assignmentId,
    business_date: businessDate(now),
    issued_at: now.toISOString(),
    payment_type: draft.payment_type,
    payment_status: paymentStatus(total, paid),
    items: draft.lines.map((line) => ({ ...line, line_total_minor: lineTotal(line.quantity_milli, line.unit_price_minor) })),
    total_minor: total,
    paid_minor: paid,
    location,
    server_id: null,
    invoice_number: null,
    sync_status: 'pending',
    attempts: 0,
    last_error: null,
  }
}

export function buildReceivable(draft: InvoiceDraft, { uuid, device_number, customer_name, business_date, total_minor, paid_minor }: LocalInvoice): Receivable {
  const installments = draft.payment_type === 'installments' ? draft.installments.map(({ due_date, amount_minor }) => ({ due_date, amount_minor })) : []
  return { uuid, device_number, customer_name, business_date, total_minor, paid_minor, installments }
}

function paidNow(draft: InvoiceDraft, total: number): number {
  if (draft.payment_type === 'cash') return total
  return draft.payment_type === 'installments' ? draft.down_payment_minor : 0
}

function paymentStatus(total: number, paid: number): PaymentStatus {
  if (paid >= total) return 'paid'
  return paid > 0 ? 'partial' : 'unpaid'
}

export function buildInstallments(draft: InvoiceDraft, invoiceUuid: string): LocalInstallment[] {
  if (draft.payment_type !== 'installments') return []

  return draft.installments.map((entry, index) => ({
    uuid: crypto.randomUUID(),
    invoice_uuid: invoiceUuid,
    sequence: index + 1,
    due_date: entry.due_date,
    amount_minor: entry.amount_minor,
  }))
}

export function buildPhotos({ draft, photos }: InvoiceToCreate, invoiceUuid: string): LocalInvoicePhoto[] {
  const types: PhotoType[] = ['paper_invoice', 'place']

  return types.flatMap((type) => {
    const photo = photos[type]
    if (!photo && needsPhotos(draft)) throw new Error(`The ${type} photo is missing`)
    return !photo ? [] : { ...photo, uuid: crypto.randomUUID(), invoice_uuid: invoiceUuid, type, sync_status: 'pending', attempts: 0, last_error: null }
  })
}
