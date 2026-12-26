<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import ActionBar from './ActionBar.vue'
import QuantityList from './QuantityList.vue'
import { useCustodyDraft } from './useCustodyDraft'
import { loadStore } from '@/features/products/store'
import { apiGet, apiSend } from '@/services/apiClient'
import type { Product, Seller } from '@/services/records'
import ConfirmDialog from '@/shared/components/ConfirmDialog.vue'
import FormField from '@/shared/components/FormField.vue'
import LoadState from '@/shared/components/LoadState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import { useLoad } from '@/shared/composables/useLoad'
import { formatQuantity } from '@/shared/format'
import { returnTo } from '@/shared/returnTo'

const props = defineProps<{ sellerId: number }>()
const router = useRouter()

const { data, errorKey, isLoading, reload } = useLoad(async () => {
  const [sellers, products, store] = await Promise.all([apiGet<Seller[]>('admin/sellers'), apiGet<Product[]>('admin/products'), loadStore()])
  return { seller: sellers.find(({ id, is_active }) => id === props.sellerId && is_active), products: products.filter(({ is_active }) => is_active), store }
})
const { typed, lines, hasUnreadable, isUnreadable } = useCustodyDraft(() => data.value?.products ?? [])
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
      <QuantityList v-model="typed" :products="data.products" :is-unreadable="isUnreadable" :store="data.store" />
      <FormField v-slot="field" :label="$t('custody.notes')" class="mt-5">
        <textarea v-bind="field" v-model="notes" dir="auto" rows="2" maxlength="1000" class="field py-3" />
      </FormField>

      <ActionBar
        :summary="$t('custody.chosen', lines.length)"
        :action="$t('custody.review')"
        :is-disabled="!lines.length"
        :has-unreadable="hasUnreadable"
        :cancel="{ name: 'custody' }"
        @go="isConfirming = true"
      />

      <ConfirmDialog
        v-if="isConfirming"
        :title="$t('custody.handTo', { name: data.seller.name })"
        :text="$t('custody.confirmHint')"
        :confirm="$t('custody.confirm')"
        :action="send"
        @close="isConfirming = false"
        @done="returnTo(router, { name: 'custody' })"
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
