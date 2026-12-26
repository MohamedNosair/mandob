import type { DraftLine } from './draft'
import type { HeldProduct } from '@/features/stock/heldProducts'

/** A new custody may arrive while a draft waits: what the seller no longer holds leaves the draft. */
export function fitToStock(lines: DraftLine[], held: HeldProduct[]): DraftLine[] {
  const available = new Map(held.map((product) => [product.product_id, product.available_milli]))

  return lines
    .map((line) => ({ ...line, quantity_milli: Math.min(line.quantity_milli, available.get(line.product_id) ?? 0) }))
    .filter((line) => line.quantity_milli > 0)
}
