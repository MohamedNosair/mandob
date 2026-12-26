<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { apiSend } from '@/services/apiClient'
import type { InvoiceDetails, InvoiceFlag } from '@/services/records'
import { useSubmit } from '@/shared/composables/useSubmit'
import { formatDateTime, formatMoney, formatQuantity, isolated } from '@/shared/format'

const props = defineProps<{ invoice: InvoiceDetails }>()
const emit = defineEmits<{ reviewed: [] }>()
const { t } = useI18n()
const { errorKey, isSubmitting, submit } = useSubmit()

const open = computed(() => props.invoice.flags.filter(({ reviewed_at }) => !reviewed_at))
const done = computed(() => props.invoice.flags.filter(({ reviewed_at }) => reviewed_at))

const productName = (id: number | undefined) => props.invoice.items.find(({ product_id }) => product_id === id)?.product_name ?? ''
const EXPLAIN: Partial<Record<InvoiceFlag['reason'], (figures: Record<string, number>) => string>> = {
  different_price: ({ product_id, sold_minor = 0, catalog_minor = 0 }) => t('invoices.soldAt', { name: isolated(productName(product_id)), sold: formatMoney(sold_minor), price: formatMoney(catalog_minor) }),
  exceeds_stock: ({ product_id, missing_milli = 0 }) => t('invoices.soldBeyond', { name: isolated(productName(product_id)), quantity: formatQuantity(missing_milli) }),
  overpaid: ({ excess_minor = 0 }) => t('invoices.excess', { amount: formatMoney(excess_minor) }),
}
const explain = ({ reason, details }: InvoiceFlag): string[] => (details ?? []).flatMap((figures) => EXPLAIN[reason]?.(figures) ?? [])

async function markReviewed() {
  const reasons = open.value.map(({ reason }) => reason)
  if (await submit(() => apiSend('PUT', `admin/invoices/${props.invoice.uuid}/review`, { reasons }))) emit('reviewed')
}
</script>

<template>
  <div>
    <section v-if="open.length" class="mb-4 rounded-2xl bg-wait/10 px-5 py-4">
      <h2 class="font-semibold text-wait">{{ $t('invoices.needsReview') }}</h2>
      <ul class="mt-2 flex flex-col gap-2">
        <li v-for="flag in open" :key="flag.reason">
          {{ $t(`invoices.reasons.${flag.reason}`) }}
          <span v-for="line in explain(flag)" :key="line" class="block text-sm font-semibold">{{ line }}</span>
        </li>
      </ul>
      <p v-if="errorKey" role="alert" class="mt-3 font-semibold text-danger">{{ $t(errorKey) }}</p>
      <button type="button" class="btn btn-plain mt-4" :disabled="isSubmitting" @click="markReviewed">{{ $t('invoices.markReviewed') }}</button>
    </section>
    <ul v-if="done.length" class="mb-4 text-sm text-muted">
      <li v-for="flag in done" :key="flag.reason">
        {{ $t(`invoices.reasons.${flag.reason}`) }} {{ $t('invoices.reviewedBy', { name: isolated(flag.reviewer_name ?? ''), time: formatDateTime(flag.reviewed_at ?? '') }) }}
      </li>
    </ul>
  </div>
</template>
