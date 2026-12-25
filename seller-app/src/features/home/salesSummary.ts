import type { LocalInvoice, PaymentType } from '@/db/types'

export interface SalesSummary {
  count: number
  total_minor: number
  by_type: Record<PaymentType, number>
}

type SaleAmount = Pick<LocalInvoice, 'payment_type' | 'total_minor'>

export function summarizeSales(invoices: SaleAmount[]): SalesSummary {
  const summary: SalesSummary = { count: invoices.length, total_minor: 0, by_type: { cash: 0, installments: 0, deferred: 0 } }

  for (const invoice of invoices) {
    summary.total_minor += invoice.total_minor
    summary.by_type[invoice.payment_type] += invoice.total_minor
  }

  return summary
}
