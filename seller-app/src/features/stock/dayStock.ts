import type { MandoobDatabase } from '@/db/database'

export interface DayStock {
  business_date: string
  lines: { product_id: number; product_name: string; assigned_milli: number; sold_milli: number; left_milli: number }[]
}

/** The custody on this phone, unsent sales counted. Null when there is none. */
export async function dayStock(db: MandoobDatabase): Promise<DayStock | null> {
  const stock = await db.stock.toArray()
  const [first] = stock
  if (!first) return null

  const products = await db.products.bulkGet(stock.map((line) => line.product_id))
  const lines = stock.map(({ product_id, assigned_milli, available_milli }, index) => ({
    product_id,
    product_name: products[index]?.name ?? '',
    assigned_milli,
    sold_milli: assigned_milli - available_milli,
    left_milli: available_milli,
  }))

  return { business_date: first.business_date, lines: lines.sort((a, b) => a.product_name.localeCompare(b.product_name)) }
}
