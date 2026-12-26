import { computed, ref } from 'vue'
import type { Product } from '@/services/records'
import { MILLI_PER_UNIT, parseScaled } from '@/shared/numbers'

export interface DraftLine {
  product: Product
  quantity_milli: number
}

/** The quantities as they are typed. An empty box or a zero means the seller does not take the product. */
export function useCustodyDraft(products: () => Product[]) {
  const typed = ref<Record<number, string>>({})

  function read(id: number): number | null {
    const text = typed.value[id]?.trim()
    return text ? parseScaled(text, MILLI_PER_UNIT) : 0
  }

  const all = computed<DraftLine[]>(() => products().map((product) => ({ product, quantity_milli: read(product.id) ?? 0 })))
  const lines = computed(() => all.value.filter(({ quantity_milli }) => quantity_milli > 0))
  const isUnreadable = (id: number): boolean => read(id) === null
  const hasUnreadable = computed(() => products().some(({ id }) => isUnreadable(id)))

  return { typed, all, lines, hasUnreadable, isUnreadable }
}
