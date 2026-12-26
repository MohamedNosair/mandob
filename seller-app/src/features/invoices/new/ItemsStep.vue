<script setup lang="ts">
import { watch } from 'vue'
import type { DraftLine } from '../draft'
import { fitToStock } from '../fitToStock'
import { useDraftStore } from './draftStore'
import QuantityStepper from './QuantityStepper.vue'
import { db } from '@/db'
import { heldProducts, type HeldProduct } from '@/features/stock/heldProducts'
import { useLiveQuery } from '@/shared/composables/useLiveQuery'
import { formatMoney, formatQuantity } from '@/shared/format'

const store = useDraftStore()
const products = useLiveQuery(() => heldProducts(db), null)

watch(products, (held) => {
  if (!held) return
  const fitted = fitToStock(store.draft.lines, held)
  if (JSON.stringify(fitted) !== JSON.stringify(store.draft.lines)) changeLines(fitted)
})

const quantityOf = (id: number) => store.draft.lines.find((line) => line.product_id === id)?.quantity_milli ?? 0

function setQuantity({ product_id, product_name, unit_price_minor }: HeldProduct, quantity_milli: number) {
  const lines = store.draft.lines.filter((line) => line.product_id !== product_id)
  changeLines(quantity_milli > 0 ? [...lines, { product_id, product_name, unit_price_minor, quantity_milli }] : lines)
}

function changeLines(lines: DraftLine[]) {
  store.draft.lines = lines
  // The plan was made for another total.
  store.draft.installments = []
}
</script>

<template>
  <ul v-if="products?.length" class="divide-y divide-line overflow-hidden rounded-2xl bg-paper">
    <li v-for="product in products" :key="product.product_id" class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2 px-4 py-4">
      <div class="min-w-28 flex-1">
        <p dir="auto" class="typed-name font-semibold">{{ product.product_name }}</p>
        <p class="mt-0.5 text-sm text-muted">
          <span class="tabular-nums">{{ formatMoney(product.unit_price_minor) }}</span> ·
          {{ $t('newInvoice.available', { quantity: formatQuantity(product.available_milli) }) }}
        </p>
      </div>
      <QuantityStepper :label="product.product_name" :max="product.available_milli" :model-value="quantityOf(product.product_id)" @update:model-value="setQuantity(product, $event)" />
    </li>
  </ul>
  <p v-else-if="products" class="rounded-2xl bg-paper px-5 py-10 text-center text-muted">{{ $t('newInvoice.noStock') }}</p>
</template>
