<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import InvoiceStatus from './InvoiceStatus.vue'
import type { ListedInvoice } from '@/services/records'
import { formatDay, formatMoney } from '@/shared/format'

const props = defineProps<{ invoice: ListedInvoice }>()
const { t } = useI18n()

const LOCATION_WARNINGS: Record<ListedInvoice['location_status'], string | null> = {
  captured: null,
  low_accuracy: 'invoices.weakLocation',
  unavailable: 'invoices.noLocation',
  permission_denied: 'invoices.noLocation',
  timeout: 'invoices.noLocation',
}
const warnings = computed(() => {
  const { review_reasons, missing_photos, location_status } = props.invoice
  const keys = [review_reasons.length ? 'invoices.needsReview' : null, missing_photos ? 'invoices.missingPhotos' : null, LOCATION_WARNINGS[location_status]]
  return keys.filter((key) => key !== null).map((key) => t(key))
})
</script>

<template>
  <RouterLink :to="{ name: 'invoiceDetails', params: { uuid: invoice.uuid } }" class="flex min-h-16 items-center gap-4 px-5 py-3 hover:bg-canvas/60">
    <span class="min-w-0 flex-1">
      <span dir="auto" class="typed-name block font-semibold">{{ invoice.customer_name }}</span>
      <span class="typed-name block text-sm text-muted"><bdi>{{ invoice.device_number }}</bdi> · {{ formatDay(invoice.business_date) }} · <bdi>{{ invoice.seller_name }}</bdi></span>
      <span v-if="warnings.length" class="block text-sm font-semibold text-wait">{{ warnings.join(' · ') }}</span>
    </span>
    <span class="shrink-0 text-end">
      <span class="mb-1 block font-semibold tabular-nums">{{ formatMoney(invoice.total_minor) }}</span>
      <InvoiceStatus :status="invoice.payment_status" />
    </span>
  </RouterLink>
</template>
