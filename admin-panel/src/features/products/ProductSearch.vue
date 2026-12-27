<script setup lang="ts">
import { computed, ref } from 'vue'
import type { Product } from '@/services/records'
import { formatMoney } from '@/shared/format'
import { searchable } from '@/shared/search'

const props = defineProps<{ products: Product[] }>()
const emit = defineEmits<{ pick: [product: Product] }>()
const search = ref('')
const found = computed(() => props.products.filter(({ name, sku }) => searchable(`${name} ${sku ?? ''}`).includes(searchable(search.value))))
</script>

<template>
  <div>
    <input v-model="search" type="search" :aria-label="$t('products.search')" :placeholder="$t('products.search')" class="field" />
    <p v-if="!found.length" role="status" class="py-8 text-center text-muted">{{ $t('common.noMatch') }}</p>
    <ul v-else class="mt-2 divide-y divide-line">
      <li v-for="product in found" :key="product.id">
        <button type="button" class="flex min-h-touch w-full items-center justify-between gap-4 py-3 text-start hover:bg-canvas/60" @click="emit('pick', product)">
          <span dir="auto" class="typed-name min-w-0 font-semibold">{{ product.name }}</span>
          <span class="shrink-0 tabular-nums text-muted">{{ formatMoney(product.unit_price_minor) }}</span>
        </button>
      </li>
    </ul>
  </div>
</template>
