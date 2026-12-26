<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { lineTotal } from '../invoiceMath'
import { useDraftStore } from './draftStore'
import { isStorageLow } from '@/services/storageSpace'
import { formatMoney, formatQuantity } from '@/shared/format'

const store = useDraftStore()
const isSpaceLow = ref(false)
onMounted(async () => (isSpaceLow.value = await isStorageLow()))
</script>

<template>
  <div class="flex flex-col gap-4">
    <p v-if="isSpaceLow" role="alert" class="rounded-2xl bg-wait/10 px-5 py-4 font-semibold text-wait">{{ $t('newInvoice.lowSpace') }}</p>
    <div class="drop-shadow-sm">
      <div class="receipt-edge rounded-t-2xl bg-paper px-5 pt-5">
        <p dir="auto" class="typed-name text-xl font-semibold">{{ store.draft.customer?.name }}</p>
        <ul class="mt-3 divide-y divide-dashed divide-line">
          <li v-for="line in store.draft.lines" :key="line.product_id" class="flex justify-between gap-3 py-3">
            <div class="min-w-0">
              <p dir="auto" class="typed-name">{{ line.product_name }}</p>
              <p class="text-sm text-muted tabular-nums" dir="ltr">{{ formatQuantity(line.quantity_milli) }} × {{ formatMoney(line.unit_price_minor) }}</p>
            </div>
            <span class="font-semibold tabular-nums">{{ formatMoney(lineTotal(line.quantity_milli, line.unit_price_minor)) }}</span>
          </li>
        </ul>
        <dl class="border-t-2 border-ink pt-3">
          <div class="flex justify-between text-xl font-semibold"><dt>{{ $t('newInvoice.total') }}</dt><dd class="tabular-nums">{{ formatMoney(store.total) }}</dd></div>
          <div class="mt-2 flex justify-between"><dt class="text-muted">{{ $t('newInvoice.payment') }}</dt><dd class="font-semibold">{{ $t(`payment.${store.draft.payment_type}`) }}</dd></div>
          <template v-if="store.draft.payment_type === 'installments'">
            <div class="mt-1 flex justify-between"><dt class="text-muted">{{ $t('newInvoice.downPayment') }}</dt><dd class="font-semibold tabular-nums">{{ formatMoney(store.draft.down_payment_minor) }}</dd></div>
            <div class="mt-1 flex justify-between"><dt class="text-muted">{{ $t('newInvoice.installmentCount') }}</dt><dd class="font-semibold tabular-nums">{{ store.draft.installments.length }}</dd></div>
          </template>
        </dl>
      </div>
    </div>
    <p v-if="!store.draft.correcting" class="px-2 text-sm text-muted">{{ $t('newInvoice.locationNote') }}</p>
  </div>
</template>
