<script setup lang="ts">
import { computed, ref } from 'vue'
import type { Product } from '@/services/records'
import { searchable } from '@/shared/search'

const props = defineProps<{ products: Product[]; isUnreadable: (id: number) => boolean }>()
const typed = defineModel<Record<number, string>>({ required: true })
const search = ref('')
const found = computed(() => props.products.filter(({ name, sku }) => searchable(`${name} ${sku}`).includes(searchable(search.value))))
</script>

<template>
  <div>
    <input v-model="search" type="search" :aria-label="$t('products.search')" :placeholder="$t('products.search')" class="field mb-4" />
    <p v-if="!found.length" role="status" class="rounded-2xl bg-paper px-6 py-10 text-center text-muted">{{ $t('common.noMatch') }}</p>
    <ul v-else class="divide-y divide-line overflow-hidden rounded-2xl bg-paper">
      <li v-for="product in found" :key="product.id" class="flex min-h-16 items-center justify-between gap-4 px-5 py-2">
        <label :for="`quantity-${product.id}`" class="min-w-0 flex-1">
          <span dir="auto" class="typed-name block font-semibold">{{ product.name }}</span>
          <span class="text-sm text-muted"><bdi>{{ product.sku }}</bdi></span>
        </label>
        <input
          :id="`quantity-${product.id}`"
          v-model="typed[product.id]"
          inputmode="decimal"
          placeholder="0"
          dir="ltr"
          :aria-invalid="isUnreadable(product.id)"
          class="field max-w-28 text-center text-lg font-semibold tabular-nums"
        />
      </li>
    </ul>
  </div>
</template>
