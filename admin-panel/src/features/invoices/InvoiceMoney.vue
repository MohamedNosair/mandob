<script setup lang="ts">
import { computed } from 'vue'
import type { InvoiceDetails, Payment } from '@/services/records'
import { formatDateTime, formatDay, formatMoney, formatQuantity, isolated } from '@/shared/format'

const props = defineProps<{ invoice: InvoiceDetails }>()
const emit = defineEmits<{ correct: [payment: Payment] }>()
const hasLaterMoney = computed(() => props.invoice.payments.length > 0)
</script>

<template>
  <div class="rounded-2xl bg-paper px-5 py-4">
    <h2 class="font-semibold">{{ $t('invoices.items') }}</h2>
    <ul class="mt-1 divide-y divide-line">
      <li v-for="item in invoice.items" :key="item.product_id" class="flex items-center justify-between gap-4 py-2">
        <span class="min-w-0">
          <bdi class="block">{{ item.product_name }}</bdi>
          <bdi dir="ltr" class="text-sm tabular-nums text-muted">{{ formatQuantity(item.quantity_milli) }} × {{ formatMoney(item.unit_price_minor) }}</bdi>
        </span>
        <span class="shrink-0 tabular-nums">{{ formatMoney(item.line_total_minor) }}</span>
      </li>
    </ul>
    <dl class="mt-1 flex flex-col gap-2 border-t border-line pt-3 tabular-nums">
      <div class="flex justify-between gap-4 text-lg font-semibold"><dt>{{ $t('invoices.total') }}</dt><dd>{{ formatMoney(invoice.total_minor) }}</dd></div>
      <div class="flex justify-between gap-4"><dt>{{ $t('invoices.paidAtSale') }}</dt><dd>{{ formatMoney(invoice.paid_at_sale_minor) }}</dd></div>
      <div v-if="invoice.balance_minor" class="flex justify-between gap-4 font-semibold text-danger"><dt>{{ $t('invoices.left') }}</dt><dd>{{ formatMoney(invoice.balance_minor) }}</dd></div>
    </dl>

    <template v-if="invoice.installments.length">
      <h2 class="mt-5 font-semibold">{{ $t('invoices.installments') }}</h2>
      <ul class="mt-1 divide-y divide-line tabular-nums">
        <li v-for="installment in invoice.installments" :key="installment.due_date" class="flex justify-between gap-4 py-2">
          <span>{{ formatDay(installment.due_date) }}</span>
          <span class="text-end">
            {{ formatMoney(installment.amount_minor) }}
            <span v-if="installment.remaining_minor === 0" class="block text-sm font-semibold text-ok">{{ $t('invoices.statuses.paid') }}</span>
            <span v-else-if="installment.remaining_minor < installment.amount_minor" class="block text-sm text-wait">{{ $t('invoices.leftOf', { amount: formatMoney(installment.remaining_minor) }) }}</span>
          </span>
        </li>
      </ul>
    </template>

    <template v-if="hasLaterMoney">
      <h2 class="mt-5 font-semibold">{{ $t('invoices.payments') }}</h2>
      <ul class="mt-1 divide-y divide-line tabular-nums">
        <li v-for="payment in invoice.payments" :key="payment.uuid" class="py-2">
          <div class="flex justify-between gap-4">
            <span class="min-w-0"><bdi>{{ payment.collector_name }}</bdi><span class="block text-sm text-muted">{{ formatDateTime(payment.collected_at) }}</span></span>
            <span class="shrink-0 text-end">
              {{ formatMoney(payment.amount_minor) }}
              <span v-if="payment.excess_minor" class="block text-sm font-semibold text-danger">{{ $t('invoices.excess', { amount: formatMoney(payment.excess_minor) }) }}</span>
            </span>
          </div>
          <p v-for="correction in payment.corrections" :key="correction.corrected_at" class="mt-1 text-sm text-wait">
            {{ $t(correction.change_minor > 0 ? 'invoices.raised' : 'invoices.lowered', { amount: formatMoney(Math.abs(correction.change_minor)), admin: isolated(correction.admin_name), time: formatDateTime(correction.corrected_at) }) }}
            <span class="block text-muted"><bdi>{{ correction.reason }}</bdi></span>
          </p>
          <button type="button" class="text-action -ms-2 text-sm" @click="emit('correct', payment)">{{ $t('invoices.correctPayment') }}</button>
        </li>
      </ul>
    </template>
  </div>
</template>
