import { businessDate } from '@/shared/format'
import { MILLI_PER_UNIT } from '@/shared/numbers'

export interface InstallmentPlanEntry {
  due_date: string
  amount_minor: number
}

/** Rounds half up. The server computes it the same way and refuses a line that differs. */
export function lineTotal(quantityMilli: number, unitPriceMinor: number): number {
  return Math.floor((quantityMilli * unitPriceMinor + MILLI_PER_UNIT / 2) / MILLI_PER_UNIT)
}

export function invoiceTotal(lines: { quantity_milli: number; unit_price_minor: number }[]): number {
  return lines.reduce((sum, line) => sum + lineTotal(line.quantity_milli, line.unit_price_minor), 0)
}

/** Equal monthly installments. The last one takes the rounding difference. */
export function splitInstallments(amountMinor: number, count: number, firstDue: Date): InstallmentPlanEntry[] {
  const share = Math.floor(amountMinor / count)

  return Array.from({ length: count }, (_, index) => ({
    due_date: businessDate(addMonths(firstDue, index)),
    amount_minor: index === count - 1 ? amountMinor - share * (count - 1) : share,
  }))
}

/** The same day in a later month, or that month's last day when it is shorter. */
export function addMonths(date: Date, months: number): Date {
  const lastDay = new Date(date.getFullYear(), date.getMonth() + months + 1, 0).getDate()
  return new Date(date.getFullYear(), date.getMonth() + months, Math.min(date.getDate(), lastDay))
}
