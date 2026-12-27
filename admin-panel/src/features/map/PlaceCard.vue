<script setup lang="ts">
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import InvoicePhotos from '@/features/invoices/InvoicePhotos.vue'
import InvoiceStatus from '@/features/invoices/InvoiceStatus.vue'
import { apiGet } from '@/services/apiClient'
import type { InvoiceDetails, MapInvoice } from '@/services/records'
import LoadState from '@/shared/components/LoadState.vue'
import { useLoad } from '@/shared/composables/useLoad'
import { hasInvoicePhotos } from '@/shared/features'
import { formatDay, formatMoney } from '@/shared/format'

const props = defineProps<{ invoices: [MapInvoice, ...MapInvoice[]] }>()
const uuid = ref(props.invoices[0].uuid)
const shown = computed(() => props.invoices.find((invoice) => invoice.uuid === uuid.value) ?? props.invoices[0])
const { data, errorKey, isLoading, reload } = useLoad(() => apiGet<InvoiceDetails>(`admin/invoices/${uuid.value}`))
</script>

<template>
  <article class="rounded-2xl bg-paper px-5 py-4">
    <label v-if="invoices.length > 1" class="mb-4 block">
      <span class="mb-1 block text-sm text-muted">{{ $t('map.samePlace', invoices.length) }}</span>
      <select v-model="uuid" class="field" @change="reload">
        <option v-for="invoice in invoices" :key="invoice.uuid" :value="invoice.uuid">{{ invoice.customer_name }} · {{ formatDay(invoice.business_date) }} · {{ formatMoney(invoice.total_minor) }}</option>
      </select>
    </label>
    <div class="flex items-start justify-between gap-4">
      <div class="min-w-0">
        <h2 dir="auto" class="typed-name text-lg font-semibold">{{ shown.customer_name }}</h2>
        <p class="text-sm text-muted"><bdi>{{ shown.seller_name }}</bdi> · {{ formatDay(shown.business_date) }}</p>
      </div>
      <InvoiceStatus :status="shown.payment_status" />
    </div>
    <p class="my-2 text-xl font-semibold tabular-nums">{{ formatMoney(shown.total_minor) }}</p>
    <LoadState v-if="errorKey || data?.uuid !== uuid" :is-loading="isLoading" :error-key="errorKey" is-empty empty="" @retry="reload" />
    <InvoicePhotos v-else-if="hasInvoicePhotos()" :photos="data.photos" :is-optional="data.payment_type === 'cash'" />
    <RouterLink :to="{ name: 'invoiceDetails', params: { uuid } }" class="btn btn-plain mt-4 w-full">{{ $t('map.openInvoice') }}</RouterLink>
  </article>
</template>
