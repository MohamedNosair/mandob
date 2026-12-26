import { apiGet } from '@/services/apiClient'
import type { Product } from '@/services/records'

/** What is left in the store by product id, without what sellers carry. A product never counted is not in it. */
export type StoreLevels = Map<number, number>

export async function loadStore(): Promise<StoreLevels> {
  const levels = await apiGet<{ product_id: number; balance_milli: number }[]>('admin/store')
  return new Map(levels.map(({ product_id, balance_milli }) => [product_id, balance_milli]))
}

/** Without a limit of its own, a product is due once nothing is left. */
export function isRunningLow({ id, is_active, restock_at_milli }: Product, store: StoreLevels): boolean {
  const left = store.get(id)
  return is_active && left !== undefined && left <= (restock_at_milli ?? 0)
}
