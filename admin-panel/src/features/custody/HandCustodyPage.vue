<script setup lang="ts">
import { computed, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { useCustodyDraft } from './useCustodyDraft'
import { apiGet, apiSend } from '@/services/apiClient'
import type { Product, Seller } from '@/services/records'
import ConfirmDialog from '@/shared/components/ConfirmDialog.vue'
import FormField from '@/shared/components/FormField.vue'
import LoadState from '@/shared/components/LoadState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import { useLoad } from '@/shared/composables/useLoad'
import { formatQuantity } from '@/shared/format'
import { searchable } from '@/shared/search'

const props = defineProps<{ sellerId: number }>()
const router = useRouter()

const { data, errorKey, isLoading, reload } = useLoad(async () => {
  const [sellers, products] = await Promise.all([apiGet<Seller[]>('admin/sellers'), apiGet<Product[]>('admin/products')])
  return { seller: sellers.find(({ id, is_active }) => id === props.sellerId && is_active), products: products.filter(({ is_active }) => is_active) }
})
const { typed, lines, hasUnreadable, isUnreadable } = useCustodyDraft(() => data.value?.products ?? [])
const search = ref('')
const found = computed(() => data.value?.products.filter(({ name, sku }) => searchable(`${name} ${sku}`).includes(searchable(search.value))) ?? [])
const notes = ref('')
const isConfirming = ref(false)

const send = () =>
  apiSend('POST', 'admin/custodies', {
    seller_id: props.sellerId,
    notes: notes.value || null,
    items: lines.value.map(({ product, quantity_milli }) => ({ product_id: product.id, quantity_milli })),
  })
</script>

<template>
  <section>
    <LoadState :is-loading="isLoading" :error-key="errorKey" :is-empty="!data?.seller || !data.products.length" :empty="data?.seller ? $t('custody.noProducts') : $t('sellers.gone')" @retry="reload" />
    <template v-if="data?.seller && data.products.length">
      <PageHeader :title="$t('custody.handTo', { name: data.seller.name })" :hint="$t('custody.handHint')" />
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
      <FormField v-slot="field" :label="$t('custody.notes')" class="mt-5">
        <textarea v-bind="field" v-model="notes" dir="auto" rows="2" maxlength="1000" class="field py-3" />
      </FormField>

      <div class="sticky bottom-20 mt-5 rounded-2xl bg-paper p-4 shadow-lg ring-1 ring-line lg:bottom-6">
        <p v-if="hasUnreadable" role="alert" class="mb-3 font-semibold text-danger">{{ $t('errors.number') }}</p>
        <div class="flex items-center gap-3">
          <p class="flex-1 font-semibold">{{ $t('custody.chosen', lines.length) }}</p>
          <RouterLink :to="{ name: 'custody' }" class="btn btn-plain max-sm:hidden">{{ $t('common.cancel') }}</RouterLink>
          <button type="button" class="btn btn-main" :disabled="!lines.length || hasUnreadable" @click="isConfirming = true">{{ $t('custody.review') }}</button>
        </div>
      </div>

      <ConfirmDialog
        v-if="isConfirming"
        :title="$t('custody.handTo', { name: data.seller.name })"
        :text="$t('custody.confirmHint')"
        :confirm="$t('custody.confirm')"
        :action="send"
        @close="isConfirming = false"
        @done="router.push({ name: 'custody' })"
      >
        <ul class="mt-4 divide-y divide-line border-y border-line">
          <li v-for="{ product, quantity_milli } in lines" :key="product.id" class="flex justify-between gap-4 py-2">
            <bdi>{{ product.name }}</bdi>
            <span class="font-semibold tabular-nums">{{ formatQuantity(quantity_milli) }}</span>
          </li>
        </ul>
      </ConfirmDialog>
    </template>
  </section>
</template>
