<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'
import ActionBar from './ActionBar.vue'
import QuantityList from './QuantityList.vue'
import { useCustodyDraft } from './useCustodyDraft'
import { apiGet, apiSend } from '@/services/apiClient'
import type { CustodyDetails, Product } from '@/services/records'
import ConfirmDialog from '@/shared/components/ConfirmDialog.vue'
import LoadState from '@/shared/components/LoadState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import { useLoad } from '@/shared/composables/useLoad'
import { formatQuantity } from '@/shared/format'
import { formatScaled, MILLI_PER_UNIT } from '@/shared/numbers'
import { returnTo } from '@/shared/returnTo'

const props = defineProps<{ id: number }>()
const router = useRouter()
const isConfirming = ref(false)

const { data, errorKey, isLoading, reload } = useLoad(async () => {
  const [custody, products] = await Promise.all([apiGet<CustodyDetails>(`admin/custodies/${props.id}`), apiGet<Product[]>('admin/products')])
  const held = new Map(custody.lines.map(({ product_id, assigned_milli }) => [product_id, assigned_milli]))
  typed.value = Object.fromEntries([...held].map(([id, milli]) => [id, formatScaled(milli, MILLI_PER_UNIT)]))
  return { custody, held, products: products.filter(({ id, is_active }) => is_active || held.has(id)) }
})
const { typed, all, hasUnreadable, isUnreadable } = useCustodyDraft(() => data.value?.products ?? [])

const changes = computed(() =>
  all.value.map((line) => ({ ...line, was_milli: data.value?.held.get(line.product.id) ?? 0 })).filter(({ quantity_milli, was_milli }) => quantity_milli !== was_milli),
)
const send = () =>
  apiSend('PUT', `admin/custodies/${props.id}/items`, {
    items: changes.value.map(({ product, was_milli, quantity_milli }) => ({ product_id: product.id, was_milli, quantity_milli })),
  })
</script>

<template>
  <section>
    <LoadState :is-loading="isLoading" :error-key="errorKey" :is-empty="!data" empty="" @retry="reload" />
    <template v-if="data">
      <PageHeader :title="$t('custody.correctFor', { name: data.custody.seller_name })" :hint="$t('custody.correctHint')" />
      <QuantityList v-model="typed" :products="data.products" :is-unreadable="isUnreadable" />
      <ActionBar
        :summary="$t('custody.changed', changes.length)"
        :action="$t('custody.review')"
        :is-disabled="!changes.length"
        :has-unreadable="hasUnreadable"
        :cancel="{ name: 'custodyDetails', params: { id } }"
        @go="isConfirming = true"
      />
      <ConfirmDialog
        v-if="isConfirming"
        :title="$t('custody.correctFor', { name: data.custody.seller_name })"
        :text="$t('custody.correctConfirm')"
        :confirm="$t('custody.saveChanges')"
        :action="send"
        @close="isConfirming = false"
        @done="returnTo(router, { name: 'custodyDetails', params: { id } })"
      >
        <ul class="mt-4 divide-y divide-line border-y border-line">
          <li v-for="{ product, was_milli, quantity_milli } in changes" :key="product.id" class="flex justify-between gap-4 py-2">
            <bdi>{{ product.name }}</bdi>
            <span class="font-semibold tabular-nums">{{ $t('custody.fromTo', { from: formatQuantity(was_milli), to: formatQuantity(quantity_milli) }) }}</span>
          </li>
        </ul>
      </ConfirmDialog>
    </template>
  </section>
</template>
