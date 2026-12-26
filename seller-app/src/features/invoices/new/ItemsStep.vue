<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import type { DraftLine } from '../draft'
import { productsToCorrect } from '../correctInvoice'
import { fitToStock } from '../fitToStock'
import { useDraftStore } from './draftStore'
import QuantityStepper from './QuantityStepper.vue'
import { db } from '@/db'
import { heldProducts, type HeldProduct } from '@/features/stock/heldProducts'
import AppIcon from '@/shared/components/AppIcon.vue'
import { useLiveQuery } from '@/shared/composables/useLiveQuery'
import { formatMoney, formatQuantity } from '@/shared/format'
import { searchable } from '@/shared/search'

const store = useDraftStore()
const products = useLiveQuery(() => (store.draft.correcting ? productsToCorrect(db, store.draft.correcting.uuid) : heldProducts(db)), null)
const search = ref('')
const found = computed(() => products.value?.filter(({ product_name }) => searchable(product_name).includes(searchable(search.value))) ?? [])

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
  <div v-if="products?.length" class="flex flex-col gap-4">
    <label class="flex min-h-14 items-center gap-2 rounded-2xl border-2 border-transparent bg-paper px-4 focus-within:border-pine">
      <AppIcon name="search" class="text-muted" />
      <input v-model="search" type="search" dir="auto" :placeholder="$t('newInvoice.searchProduct')" :aria-label="$t('newInvoice.searchProduct')" class="min-w-0 flex-1 bg-transparent outline-none" />
    </label>
    <ul v-if="found.length" class="divide-y divide-line overflow-hidden rounded-2xl bg-paper">
      <li v-for="product in found" :key="product.product_id" class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2 px-4 py-4">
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
    <p v-else class="px-2 py-6 text-center text-muted">{{ $t('newInvoice.noProducts') }}</p>
  </div>
  <p v-else-if="products" class="rounded-2xl bg-paper px-5 py-10 text-center text-muted">{{ $t('newInvoice.noStock') }}</p>
</template>
