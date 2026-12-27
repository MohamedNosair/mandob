<script setup lang="ts">
import { computed, defineAsyncComponent, ref } from 'vue'
import { RouterLink } from 'vue-router'
import CollectForm from './CollectForm.vue'
import CorrectPaymentForm from './CorrectPaymentForm.vue'
import InvoiceHistory from './InvoiceHistory.vue'
import InvoiceMoney from './InvoiceMoney.vue'
import InvoicePhotos from './InvoicePhotos.vue'
import InvoiceStatus from './InvoiceStatus.vue'
import ReviewNotice from './ReviewNotice.vue'
import { apiGet } from '@/services/apiClient'
import type { InvoiceDetails, Payment } from '@/services/records'
import LoadState from '@/shared/components/LoadState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import { useLoad } from '@/shared/composables/useLoad'
import { hasInvoicePhotos } from '@/shared/features'
import { formatDate, formatDateTime, formatQuantity, isolated } from '@/shared/format'
import { MILLI_PER_UNIT } from '@/shared/numbers'

// Brings the map library along, which nothing else on this page needs.
const PlacesMap = defineAsyncComponent(() => import('@/features/map/PlacesMap.vue'))

const props = defineProps<{ uuid: string }>()
const { data: invoice, errorKey, isLoading, reload } = useLoad(() => apiGet<InvoiceDetails>(`admin/invoices/${props.uuid}`))
const isCollecting = ref(false)
const corrected = ref<Payment | null>(null)

const places = computed(() => {
  const { latitude, longitude } = invoice.value?.location ?? {}
  return latitude != null && longitude != null ? [{ key: 'sale', latitude, longitude, label: invoice.value?.customer_name ?? '', count: 1 }] : []
})

const directionsUrl = computed(() => {
  const [place] = places.value
  return place && `https://www.google.com/maps/dir/?api=1&destination=${place.latitude},${place.longitude}`
})

function onMoneyChanged() {
  isCollecting.value = false
  corrected.value = null
  void reload()
}
</script>

<template>
  <section>
    <LoadState :is-loading="isLoading" :error-key="errorKey" :is-empty="!invoice" empty="" @retry="reload" />
    <template v-if="invoice">
      <PageHeader :title="invoice.customer_name" :hint="`${invoice.area_name} · ${formatDate(invoice.business_date)}`">
        <div class="flex items-center gap-3">
          <InvoiceStatus :status="invoice.payment_status" />
          <RouterLink :to="{ name: 'editInvoice', params: { uuid } }" class="btn btn-plain">{{ $t('invoices.edit.open') }}</RouterLink>
        </div>
      </PageHeader>
      <ReviewNotice :invoice="invoice" @reviewed="reload" />
      <InvoiceHistory :invoice="invoice" />
      <div class="grid items-start gap-4 lg:grid-cols-2">
        <div>
          <InvoiceMoney :invoice="invoice" @correct="corrected = $event" />
          <button v-if="invoice.balance_minor" type="button" class="btn btn-main mt-4 w-full" @click="isCollecting = true">{{ $t('invoices.collect') }}</button>
        </div>
        <div class="flex flex-col gap-4">
          <div v-if="hasInvoicePhotos()" class="rounded-2xl bg-paper px-5 py-4"><InvoicePhotos :photos="invoice.photos" :is-optional="invoice.payment_type === 'cash'" /></div>
          <div class="overflow-hidden rounded-2xl bg-paper">
            <PlacesMap v-if="places.length" :places="places" class="h-56" />
            <p class="px-5 py-3 text-sm" :class="invoice.location.status === 'captured' ? 'text-muted' : 'font-semibold text-wait'">
              {{ $t(`invoices.locations.${invoice.location.status}`, { metres: formatQuantity((invoice.location.accuracy_m ?? 0) * MILLI_PER_UNIT) }) }}
            </p>
            <a v-if="directionsUrl" :href="directionsUrl" target="_blank" rel="noopener noreferrer" class="btn btn-plain mx-5 mb-4">{{ $t('invoices.directions') }}</a>
          </div>
          <dl class="grid grid-cols-[1fr_auto] gap-x-6 gap-y-2 rounded-2xl bg-paper px-5 py-4 [&_dd]:text-end [&_dt]:text-muted">
            <dt>{{ $t('invoices.paperNumber') }}</dt><dd><bdi>{{ invoice.device_number }}</bdi></dd>
            <dt>{{ $t('invoices.officialNumber') }}</dt><dd><bdi>{{ invoice.invoice_number }}</bdi></dd>
            <dt>{{ $t('invoices.type') }}</dt><dd>{{ $t(`invoices.types.${invoice.payment_type}`) }}</dd>
            <dt>{{ $t('invoices.soldBy') }}</dt><dd><bdi>{{ invoice.seller_name }}</bdi></dd>
            <template v-if="invoice.balance_minor"><dt>{{ $t('invoices.collector') }}</dt><dd><bdi>{{ invoice.collector_name }}</bdi></dd></template>
            <dt>{{ $t('invoices.issuedAt') }}</dt><dd>{{ formatDateTime(invoice.issued_at) }}</dd>
            <dt>{{ $t('invoices.receivedAt') }}</dt><dd>{{ formatDateTime(invoice.received_at) }}</dd>
          </dl>
          <ul v-if="invoice.transfers.length" class="px-5 text-sm text-muted">
            <li v-for="move in invoice.transfers" :key="move.moved_at">{{ $t('invoices.moved', { from: isolated(move.from_name), to: isolated(move.to_name), admin: isolated(move.admin_name), time: formatDateTime(move.moved_at) }) }}</li>
          </ul>
        </div>
      </div>
      <CollectForm v-if="isCollecting" :invoice="invoice" @close="isCollecting = false" @saved="onMoneyChanged" />
      <CorrectPaymentForm v-if="corrected" :invoice-uuid="invoice.uuid" :payment="corrected" @close="corrected = null" @saved="onMoneyChanged" />
    </template>
  </section>
</template>
