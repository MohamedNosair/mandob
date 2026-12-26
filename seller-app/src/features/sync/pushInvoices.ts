import type { InvoiceSyncResult, SyncApi } from './syncApi'
import type { MandoobDatabase } from '@/db/database'
import type { LocalInstallment, LocalInvoice } from '@/db/types'

/** Small enough to get through a weak connection before it drops. */
const BATCH_SIZE = 10

/** Sends what the server has not confirmed, oldest first, until the queue is empty or the server asks to wait. */
export async function pushInvoices(db: MandoobDatabase, api: SyncApi): Promise<void> {
  for (;;) {
    const pending = await db.invoices.where({ sync_status: 'pending' }).sortBy('issued_at')
    const batch = pending.slice(0, BATCH_SIZE)
    if (batch.length === 0) return

    const results = await api.sendInvoices(await Promise.all(batch.map((invoice) => toPayload(db, invoice))))
    await applyResults(db, results)
    if (!isAllSettled(batch, results)) return
  }
}

const isAllSettled = (batch: LocalInvoice[], results: InvoiceSyncResult[]): boolean =>
  batch.every((invoice) => results.some((result) => result.uuid === invoice.uuid && result.status !== 'retry'))

async function toPayload(db: MandoobDatabase, invoice: LocalInvoice) {
  const installments = await db.invoice_installments.where('invoice_uuid').equals(invoice.uuid).sortBy('sequence')

  return {
    uuid: invoice.uuid,
    device_number: invoice.device_number,
    ...(invoice.new_customer ? { new_customer: invoice.new_customer } : { customer_id: invoice.customer_id }),
    assignment_id: invoice.assignment_id,
    business_date: invoice.business_date,
    issued_at: invoice.issued_at,
    payment_type: invoice.payment_type,
    total_minor: invoice.total_minor,
    paid_minor: invoice.paid_minor,
    items: invoice.items.map(({ product_id, quantity_milli, unit_price_minor, line_total_minor }) => ({ product_id, quantity_milli, unit_price_minor, line_total_minor })),
    installments: installments.map(toInstallmentPayload),
    location: invoice.location,
  }
}

const toInstallmentPayload = ({ uuid, sequence, due_date, amount_minor }: LocalInstallment) => ({ uuid, sequence, due_date, amount_minor })

function applyResults(db: MandoobDatabase, results: InvoiceSyncResult[]): Promise<void> {
  return db.transaction('rw', db.invoices, db.new_customers, async () => {
    for (const result of results) await applyResult(db, result)
  })
}

async function applyResult(db: MandoobDatabase, result: InvoiceSyncResult): Promise<void> {
  const invoice = await db.invoices.get(result.uuid)
  if (!invoice) return
  const attempts = invoice.attempts + 1

  if (result.status === 'retry') {
    await db.invoices.update(invoice.uuid, { attempts })
  } else if (result.status === 'rejected') {
    await db.invoices.update(invoice.uuid, { attempts, sync_status: 'failed', last_error: Object.values(result.errors).flat().join(' ') })
  } else {
    const { server_id, customer_id, invoice_number } = result
    await db.invoices.update(invoice.uuid, { attempts, server_id, customer_id, invoice_number, sync_status: 'synced', last_error: null })
    // From now on the customer comes with the downloaded list.
    if (invoice.new_customer) await db.new_customers.delete(invoice.new_customer.uuid)
  }
}
