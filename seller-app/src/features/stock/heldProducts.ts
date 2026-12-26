import type { MandoobDatabase } from '@/db/database'

export interface HeldProduct {
  product_id: number
  product_name: string
  unit_price_minor: number
  available_milli: number
}

/** What the seller carries now, by name. */
export async function heldProducts(db: MandoobDatabase): Promise<HeldProduct[]> {
  const stock = await db.stock.toArray()
  const products = await db.products.bulkGet(stock.map((line) => line.product_id))

  return stock
    .flatMap((line, index) => {
      const product = products[index]
      if (!product) return []
      return [{ product_id: product.id, product_name: product.name, unit_price_minor: product.unit_price_minor, available_milli: line.available_milli }]
    })
    .sort((a, b) => a.product_name.localeCompare(b.product_name))
}
