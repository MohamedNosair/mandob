<script setup lang="ts">
import { computed, ref } from 'vue'
import { apiGet, apiSend } from '@/services/apiClient'
import type { Seller } from '@/services/records'
import AppDialog from '@/shared/components/AppDialog.vue'
import FormField from '@/shared/components/FormField.vue'
import LoadState from '@/shared/components/LoadState.vue'
import SubmitRow from '@/shared/components/SubmitRow.vue'
import { useLoad } from '@/shared/composables/useLoad'
import { useSubmit } from '@/shared/composables/useSubmit'
import { formatDateTime, formatMoney } from '@/shared/format'

const props = defineProps<{ seller: Seller; sellers: Seller[] }>()
const emit = defineEmits<{ close: []; saved: [] }>()

const { data: open, errorKey: loadErrorKey, isLoading, reload } = useLoad(() =>
  apiGet<{ count: number; balance_minor: number; last_seen_at: string | null }>(`admin/sellers/${props.seller.id}/open-invoices`),
)
const { fieldErrors, errorKey, isSubmitting, submit } = useSubmit()
const target = ref('')
const others = computed(() => props.sellers.filter(({ id, is_active }) => is_active && id !== props.seller.id))

async function move() {
  if (await submit(() => apiSend('POST', 'admin/invoice-transfers', { from_seller_id: props.seller.id, to_seller_id: Number(target.value) || null }))) emit('saved')
}
</script>

<template>
  <AppDialog :title="$t('sellers.moveTitle', { name: seller.name })" @close="emit('close')">
    <LoadState :is-loading="isLoading" :error-key="loadErrorKey" :is-empty="!open?.count" :empty="$t('sellers.nothingToMove')" @retry="reload" />
    <form v-if="open?.count" class="flex flex-col gap-4" novalidate @submit.prevent="move">
      <p class="flex justify-between gap-4 text-lg font-semibold">{{ $t('invoices.count', open.count) }} <span class="tabular-nums">{{ formatMoney(open.balance_minor) }}</span></p>
      <p class="notice bg-wait/10 text-wait">
        {{ $t('sellers.moveSyncFirst') }}
        <span class="block font-normal">{{ open.last_seen_at ? $t('sellers.lastSeen', { time: formatDateTime(open.last_seen_at) }) : $t('custody.neverSeen') }}</span>
      </p>
      <FormField v-slot="field" :label="$t('sellers.moveTo')" :error="(fieldErrors.to_seller_id ?? fieldErrors.from_seller_id)?.[0]">
        <select v-bind="field" v-model="target" class="field">
          <option value="" disabled>{{ $t('sellers.chooseSeller') }}</option>
          <option v-for="{ id, name } in others" :key="id" :value="String(id)">{{ name }}</option>
        </select>
      </FormField>
      <p class="text-sm text-muted">{{ $t('sellers.moveHint') }}</p>
      <SubmitRow :label="$t('sellers.move')" :is-submitting="isSubmitting" :error-key="errorKey" />
    </form>
  </AppDialog>
</template>
