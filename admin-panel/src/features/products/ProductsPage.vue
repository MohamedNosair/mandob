<script setup lang="ts">
import { computed, ref } from 'vue'
import ProductForm from './ProductForm.vue'
import { isRunningLow, loadStore } from './store'
import { apiGet } from '@/services/apiClient'
import type { Product } from '@/services/records'
import AppIcon from '@/shared/components/AppIcon.vue'
import LoadState from '@/shared/components/LoadState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import { useLoad } from '@/shared/composables/useLoad'
import { formatMoney, formatQuantity } from '@/shared/format'
import { searchable } from '@/shared/search'

const { data, errorKey, isLoading, reload } = useLoad(async () => {
  const [products, store] = await Promise.all([apiGet<Product[]>('admin/products'), loadStore()])
  return { products: products.map((product) => ({ product, left: store.get(product.id), isLow: isRunningLow(product, store) })) }
})
const onlyLow = ref(false)
const lowCount = computed(() => data.value?.products.filter(({ isLow }) => isLow).length ?? 0)
const search = ref('')
const found = computed(
  () =>
    data.value?.products.filter(({ product: { name, sku }, isLow }) => (isLow || !onlyLow.value) && searchable(`${name} ${sku ?? ''}`).includes(searchable(search.value))) ?? [],
)
/** Null while adding a new one. */
const edited = ref<{ product: Product; left?: number } | null>()

function onSaved() {
  edited.value = undefined
  void reload()
}
</script>

<template>
  <section>
    <PageHeader :title="$t('products.title')">
      <button type="button" class="btn btn-main" @click="edited = null"><AppIcon name="add" />{{ $t('products.add') }}</button>
    </PageHeader>
    <input v-model="search" type="search" :aria-label="$t('products.search')" :placeholder="$t('products.search')" class="field mb-4" />
    <label v-if="lowCount || onlyLow" class="mb-4 flex min-h-touch items-center gap-3 font-semibold">
      <input v-model="onlyLow" type="checkbox" class="size-5 accent-pine" />{{ $t('products.onlyLow', { count: lowCount }) }}
    </label>
    <LoadState :is-loading="isLoading" :error-key="errorKey" :is-empty="found.length === 0" :empty="search || onlyLow ? $t('common.noMatch') : $t('products.empty')" @retry="reload" />
    <ul v-if="found.length" class="divide-y divide-line overflow-hidden rounded-2xl bg-paper">
      <li v-for="{ product, left, isLow } in found" :key="product.id">
        <button type="button" class="flex min-h-16 w-full items-center gap-4 px-5 py-3 text-start hover:bg-canvas/60" @click="edited = { product, left }">
          <span class="min-w-0 flex-1" :class="{ 'text-muted': !product.is_active }">
            <span dir="auto" class="typed-name block font-semibold">{{ product.name }}</span>
            <span v-if="product.sku" class="text-sm text-muted"><bdi>{{ product.sku }}</bdi></span>
            <span class="block text-sm" :class="isLow ? 'font-semibold text-danger' : 'text-muted'">
              {{ left === undefined ? $t('products.notCounted') : $t('products.inStore', { quantity: formatQuantity(left) }) }}
              <template v-if="isLow"> · {{ $t('products.isLow') }}</template>
            </span>
          </span>
          <span v-if="!product.is_active" class="shrink-0 text-sm font-semibold text-wait">{{ $t('products.stopped') }}</span>
          <span class="shrink-0 text-lg font-semibold tabular-nums">{{ formatMoney(product.unit_price_minor) }}</span>
        </button>
      </li>
    </ul>
    <ProductForm v-if="edited !== undefined" :product="edited?.product ?? null" :left="edited?.left" @close="edited = undefined" @saved="onSaved" />
  </section>
</template>
