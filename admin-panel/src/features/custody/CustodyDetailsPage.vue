<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import CustodyLines from './CustodyLines.vue'
import { apiGet } from '@/services/apiClient'
import type { CustodyDetails } from '@/services/records'
import LoadState from '@/shared/components/LoadState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import { useLoad } from '@/shared/composables/useLoad'
import { formatDate, formatDateTime, formatMoney, formatQuantity } from '@/shared/format'

const props = defineProps<{ id: number }>()
const { data: custody, errorKey, isLoading, reload } = useLoad(() => apiGet<CustodyDetails>(`admin/custodies/${props.id}`))
const cashShort = computed(() => (custody.value?.settlement ? custody.value.settlement.cash_expected_minor - custody.value.settlement.cash_received_minor : 0))
</script>

<template>
  <section class="max-w-2xl">
    <LoadState :is-loading="isLoading" :error-key="errorKey" :is-empty="!custody" empty="" @retry="reload" />
    <template v-if="custody">
      <PageHeader :title="$t('custody.handTo', { name: custody.seller_name })" :hint="formatDate(custody.date)" />
      <div class="rounded-2xl bg-paper px-5 py-4">
        <p v-if="custody.notes" dir="auto" class="mb-3 text-muted">{{ custody.notes }}</p>
        <CustodyLines :custody="custody" />
        <dl class="mt-4 flex flex-col gap-2 border-t border-line pt-4">
          <div v-if="custody.cash_due_minor !== null" class="flex justify-between gap-4">
            <dt>{{ $t('custody.cashDue') }}</dt>
            <dd class="font-semibold tabular-nums">{{ formatMoney(custody.cash_due_minor) }}</dd>
          </div>
          <template v-if="custody.settlement">
            <div class="flex justify-between gap-4">
              <dt>{{ $t('custody.cashExpected') }}</dt>
              <dd class="tabular-nums">{{ formatMoney(custody.settlement.cash_expected_minor) }}</dd>
            </div>
            <div class="flex justify-between gap-4">
              <dt>{{ $t('custody.cashReceived') }}</dt>
              <dd class="tabular-nums">{{ formatMoney(custody.settlement.cash_received_minor) }}</dd>
            </div>
            <div v-if="cashShort !== 0" class="flex justify-between gap-4 font-semibold text-danger">
              <dt>{{ cashShort > 0 ? $t('custody.cashShort') : $t('custody.cashOver') }}</dt>
              <dd class="tabular-nums">{{ formatMoney(Math.abs(cashShort)) }}</dd>
            </div>
          </template>
        </dl>
        <p v-if="custody.settlement?.notes" dir="auto" class="mt-3 text-muted">{{ custody.settlement.notes }}</p>
      </div>

      <div v-if="!custody.is_closed" class="mt-4 flex flex-wrap gap-3">
        <RouterLink :to="{ name: 'settleCustody', params: { id } }" class="btn btn-main flex-1">{{ $t('custody.settle') }}</RouterLink>
        <RouterLink v-if="custody.date === custody.today" :to="{ name: 'correctCustody', params: { id } }" class="btn btn-plain flex-1">{{ $t('custody.correct') }}</RouterLink>
      </div>

      <div class="-mx-2 mt-3 flex flex-wrap gap-x-3">
        <RouterLink :to="{ name: 'invoices', query: { seller_id: custody.seller_id, from: custody.date, to: custody.date } }" class="text-action">{{ $t('custody.dayInvoices') }}</RouterLink>
        <RouterLink :to="{ name: 'sellerCustodies', params: { id: custody.seller_id } }" class="text-action">{{ $t('custody.history') }}</RouterLink>
      </div>

      <template v-if="custody.changes.length">
        <h2 class="mb-2 mt-8 font-semibold">{{ $t('custody.changes') }}</h2>
        <ol class="divide-y divide-line overflow-hidden rounded-2xl bg-paper">
          <li v-for="(change, index) in custody.changes" :key="index" class="flex items-center justify-between gap-4 px-5 py-3">
            <div class="min-w-0">
              <span dir="auto" class="typed-name block">{{ change.product_name }}</span>
              <span class="text-sm text-muted"><bdi>{{ change.admin_name }}</bdi> · {{ formatDateTime(change.changed_at) }}</span>
            </div>
            <bdi class="shrink-0 font-semibold tabular-nums">{{ change.delta_milli > 0 ? '+' : '' }}{{ formatQuantity(change.delta_milli) }}</bdi>
          </li>
        </ol>
      </template>
    </template>
  </section>
</template>
