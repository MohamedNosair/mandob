<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import InvoiceFilters from './InvoiceFilters.vue'
import InvoiceRow from './InvoiceRow.vue'
import InvoiceTotalsCard from './InvoiceTotalsCard.vue'
import { apiPage, type Page } from '@/services/apiClient'
import type { InvoiceTotals, ListedInvoice, PaymentType } from '@/services/records'
import AppIcon from '@/shared/components/AppIcon.vue'
import LoadState from '@/shared/components/LoadState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import PageTurner from '@/shared/components/PageTurner.vue'
import { useLoad } from '@/shared/composables/useLoad'
import { useUrlFilters } from '@/shared/composables/useUrlFilters'

const TYPES: PaymentType[] = ['cash', 'installments', 'deferred']
const FILTERS = ['search', 'payment_type', 'from', 'to', 'seller_id', 'area_id', 'customer_id', 'status', 'needs_review'] as const
const { filters, chosen, goTo, query } = useUrlFilters(FILTERS, () => reload())
const { data, errorKey, isLoading, reload } = useLoad(() => apiPage<ListedInvoice>(`admin/invoices?${query()}`) as Promise<Page<ListedInvoice> & { totals: InvoiceTotals }>)

/** The search box and the type are always in sight, so they do not count. */
const hiddenCount = computed(() => FILTERS.filter((name) => name !== 'search' && name !== 'payment_type' && filters[name]).length)
const mapQuery = computed(() => {
  const { from, to, seller_id, area_id } = filters
  return Object.fromEntries(Object.entries({ from, to, seller_id, area_id }).filter(([, value]) => value))
})
</script>

<template>
  <section>
    <PageHeader :title="$t('invoices.title')">
      <RouterLink :to="{ name: 'map', query: mapQuery }" class="btn btn-plain"><AppIcon name="map" />{{ $t('invoices.onMap') }}</RouterLink>
    </PageHeader>
    <div class="mb-3 grid gap-3 sm:grid-cols-[1fr_14rem]">
      <input v-model="filters.search" type="search" :aria-label="$t('invoices.search')" :placeholder="$t('invoices.search')" class="field" />
      <select v-model="filters.payment_type" :aria-label="$t('invoices.type')" class="field">
        <option value="">{{ $t('invoices.allTypes') }}</option>
        <option v-for="type in TYPES" :key="type" :value="type">{{ $t(`invoices.types.${type}`) }}</option>
      </select>
    </div>
    <details class="mb-4" :open="hiddenCount > 0">
      <summary class="text-action cursor-pointer">{{ $t('invoices.filter') }}<template v-if="hiddenCount"> ({{ hiddenCount }})</template></summary>
      <InvoiceFilters v-model="filters" class="mt-2">
        <label class="min-w-0">
          <span class="mb-1 block text-sm text-muted">{{ $t('invoices.payment') }}</span>
          <select v-model="filters.status" class="field px-3">
            <option value="">{{ $t('invoices.any') }}</option>
            <option value="open">{{ $t('invoices.open') }}</option>
            <option value="paid">{{ $t('invoices.statuses.paid') }}</option>
          </select>
        </label>
        <label class="flex min-h-touch items-center gap-3 self-end">
          <input v-model="filters.needs_review" type="checkbox" true-value="1" false-value="" class="size-5 shrink-0 accent-pine" />{{ $t('invoices.needsReview') }}
        </label>
      </InvoiceFilters>
    </details>
    <p v-if="filters.customer_id" class="mb-4 flex items-center justify-between gap-3 rounded-2xl bg-paper px-5 py-2">
      <span class="min-w-0">{{ $t('invoices.ofCustomer') }} <bdi class="font-semibold">{{ data?.data[0]?.customer_name }}</bdi></span>
      <button type="button" class="text-action shrink-0" @click="filters.customer_id = ''">{{ $t('invoices.allCustomers') }}</button>
    </p>

    <LoadState :is-loading="isLoading" :error-key="errorKey" :is-empty="!data?.data.length" :empty="Object.keys(chosen()).length ? $t('invoices.noMatch') : $t('invoices.empty')" @retry="reload" />
    <template v-if="data?.data.length">
      <InvoiceTotalsCard :totals="data.totals" />
      <ul class="divide-y divide-line overflow-hidden rounded-2xl bg-paper">
        <li v-for="invoice in data.data" :key="invoice.uuid"><InvoiceRow :invoice="invoice" /></li>
      </ul>
      <PageTurner :meta="data.meta" :is-loading="isLoading" @go="goTo" />
    </template>
  </section>
</template>
