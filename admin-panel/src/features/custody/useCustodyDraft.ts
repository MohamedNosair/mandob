import { computed, reactive } from 'vue'
import type { Product } from '@/services/records'
import { MILLI_PER_UNIT, parseScaled } from '@/shared/numbers'

export interface DraftLine {
  product: Product
  quantity_milli: number
}

/** The quantities as they are typed. An empty box or a zero means the seller does not take the product. */
export function useCustodyDraft(products: () => Product[]) {
  const typed = reactive<Record<number, string>>({})
  const read = (id: number): number | null => (typed[id]?.trim() ? parseScaled(typed[id], MILLI_PER_UNIT) : 0)

  const lines = computed<DraftLine[]>(() => products().map((product) => ({ product, quantity_milli: read(product.id) ?? 0 })).filter(({ quantity_milli }) => quantity_milli > 0))
  const hasUnreadable = computed(() => products().some(({ id }) => read(id) === null))

  return { typed, lines, hasUnreadable, isUnreadable: (id: number) => read(id) === null }
}
