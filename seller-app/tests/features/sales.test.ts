import { describe, expect, it } from 'vitest'
import { i18n } from '@/app/i18n'
import { summarizeSales } from '@/features/home/salesSummary'
import { businessDate, formatMoney } from '@/shared/format'

describe('sales summary', () => {
  it('splits the total by payment type', () => {
    const summary = summarizeSales([
      { payment_type: 'cash', total_minor: 1010 },
      { payment_type: 'cash', total_minor: 2020 },
      { payment_type: 'deferred', total_minor: 500 },
    ])

    expect(summary).toEqual({ count: 3, total_minor: 3530, by_type: { cash: 3030, installments: 0, deferred: 500 } })
  })

  it('counts invoices the Arabic way', () => {
    const words = [0, 1, 2, 3, 11, 103].map((count) => i18n.global.t('home.invoiceCount', count))

    expect(words).toEqual(['مفيش فواتير', 'فاتورة واحدة', 'فاتورتين', '3 فواتير', '11 فاتورة', '103 فواتير'])
  })

  it('formats money and uses the local calendar day', () => {
    expect(formatMoney(123450)).toMatch(/1.234.50/)
    expect(businessDate(new Date(2026, 0, 5, 0, 30))).toBe('2026-01-05')
  })
})
