<script setup lang="ts">
import { computed, ref } from 'vue'
import ProductForm from './ProductForm.vue'
import { apiGet } from '@/services/apiClient'
import type { Product } from '@/services/records'
import AppIcon from '@/shared/components/AppIcon.vue'
import LoadState from '@/shared/components/LoadState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import { useLoad } from '@/shared/composables/useLoad'
import { formatMoney } from '@/shared/format'
import { searchable } from '@/shared/search'

const { data: products, errorKey, isLoading, reload } = useLoad(() => apiGet<Product[]>('admin/products'))
const search = ref('')
const found = computed(() => products.value?.filter(({ name, sku }) => searchable(`${name} ${sku}`).includes(searchable(search.value))) ?? [])
/** Null while adding a new one. */
const edited = ref<Product | null>()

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
    <LoadState :is-loading="isLoading" :error-key="errorKey" :is-empty="found.length === 0" :empty="search ? $t('common.noMatch') : $t('products.empty')" @retry="reload" />
    <ul v-if="found.length" class="divide-y divide-line overflow-hidden rounded-2xl bg-paper">
      <li v-for="product in found" :key="product.id">
        <button type="button" class="flex min-h-16 w-full items-center gap-4 px-5 py-3 text-start hover:bg-canvas/60" @click="edited = product">
          <span class="min-w-0 flex-1" :class="{ 'text-muted': !product.is_active }">
            <span dir="auto" class="typed-name block font-semibold">{{ product.name }}</span>
            <span class="text-sm text-muted"><bdi>{{ product.sku }}</bdi></span>
          </span>
          <span v-if="!product.is_active" class="shrink-0 text-sm font-semibold text-wait">{{ $t('products.stopped') }}</span>
          <span class="shrink-0 text-lg font-semibold tabular-nums">{{ formatMoney(product.unit_price_minor) }}</span>
        </button>
      </li>
    </ul>
    <ProductForm v-if="edited !== undefined" :product="edited" @close="edited = undefined" @saved="onSaved" />
  </section>
</template>
