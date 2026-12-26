import type { InvoiceDetails, InvoiceVersion } from '@/services/records'
import { formatDay, formatMoney, formatQuantity, isolated } from '@/shared/format'

export interface Change {
  labelKey?: string
  /** Instead of a label, for a line of the invoice. */
  product?: string | null
  /** Null when it was not there. */
  was: string | null
  now: string | null
}

export interface HistoryEntry {
  key: string
  at: string
  /** Null when the server refused it and the seller corrected it on the phone. */
  admin: string | null
  why: string
  changes: Change[]
}

type Line = InvoiceVersion['items'][number]

const describeLine = (line: Line | undefined): string | null => (line ? `${formatQuantity(line.quantity_milli)} × ${formatMoney(line.unit_price_minor)}` : null)
const money = (minor: number | null): string | null => (minor === null ? null : formatMoney(minor))
const plan = ({ installments }: InvoiceVersion): string | null => installments?.map(({ due_date, amount_minor }) => `${formatMoney(amount_minor)} (${formatDay(due_date)})`).join(' + ') || null

function productChanges(before: Line[], after: Line[]): Change[] {
  const ids = [...new Set([...before, ...after].map(({ product_id }) => product_id))]
  return ids.map((id) => {
    const [was, now] = [before, after].map((lines) => lines.find(({ product_id }) => product_id === id))
    return { product: was?.product_name ?? now?.product_name ?? null, was: describeLine(was), now: describeLine(now) }
  })
}

function changesBetween(before: InvoiceVersion, after: InvoiceVersion, typeName: (type: string) => string): Change[] {
  const isOtherCustomer = before.customer_name !== after.customer_name || (before.customer_id !== null && after.customer_id !== null && before.customer_id !== after.customer_id)
  const name = (version: InvoiceVersion) => version.customer_name && isolated(version.customer_name)
  const type = (version: InvoiceVersion) => version.payment_type && typeName(version.payment_type)
  const isPlanKnown = before.installments && after.installments
  const changes: Change[] = [
    { labelKey: 'invoices.total', was: money(before.total_minor), now: money(after.total_minor) },
    { labelKey: 'invoices.paidAtSale', was: money(before.paid_minor), now: money(after.paid_minor) },
    { labelKey: 'invoices.type', was: type(before), now: type(after) },
    ...(isPlanKnown ? [{ labelKey: 'invoices.installments', was: plan(before), now: plan(after) }] : []),
    ...productChanges(before.items, after.items),
  ]

  return [...(isOtherCustomer ? [{ labelKey: 'invoices.history.customer', was: name(before), now: name(after) }] : []), ...changes.filter(({ was, now }) => was !== now)]
}

/** Every version of an invoice before the present one, oldest first, each with what changed right after it. */
export function historyOf(invoice: InvoiceDetails, typeName: (type: string) => string): HistoryEntry[] {
  const present: InvoiceVersion = { ...invoice, paid_minor: invoice.paid_at_sale_minor }
  const refused = invoice.refused_versions.map((version) => ({ version, at: version.refused_at, admin: null, why: version.errors.join(' ') }))
  const corrected = invoice.corrections.map((version) => ({ version, at: version.corrected_at, admin: version.admin_name, why: version.reason }))

  return [...refused, ...corrected].map(({ version, ...entry }, index, all) => ({ ...entry, key: String(index), changes: changesBetween(version, all[index + 1]?.version ?? present, typeName) }))
}
