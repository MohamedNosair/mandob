<script setup lang="ts">
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import PlaceCard from './PlaceCard.vue'
import { groupByPlace, toPlaces } from './places'
import PlacesMap from './PlacesMap.vue'
import InvoiceFilters from '@/features/invoices/InvoiceFilters.vue'
import { apiGet } from '@/services/apiClient'
import type { InvoiceMap, MapInvoice } from '@/services/records'
import LoadState from '@/shared/components/LoadState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import { useLoad } from '@/shared/composables/useLoad'
import { useUrlFilters } from '@/shared/composables/useUrlFilters'

const { filters, chosen, query } = useUrlFilters(['from', 'to', 'seller_id', 'area_id'] as const, () => {
  selectedKey.value = undefined
  void reload()
})
const { data, errorKey, isLoading, reload } = useLoad(() => apiGet<InvoiceMap>(`admin/map?${query()}`))

const selectedKey = ref<string>()
const groups = computed(() => groupByPlace(data.value?.points ?? []))
const places = computed(() => toPlaces(groups.value))
const selected = computed(() => groups.value.get(selectedKey.value ?? '') as [MapInvoice, ...MapInvoice[]] | undefined)
</script>

<template>
  <section>
    <PageHeader :title="$t('map.title')" :hint="$t('map.hint')">
      <RouterLink :to="{ name: 'invoices', query: chosen() }" class="btn btn-plain">{{ $t('map.asList') }}</RouterLink>
    </PageHeader>
    <InvoiceFilters v-model="filters" class="mb-4" />
    <p v-if="data?.is_cut" role="status" class="notice mb-3 bg-wait/10 text-wait">{{ $t('map.isCut') }}</p>
    <p v-if="data?.without_location" class="mb-3 text-sm font-semibold text-wait">{{ $t('map.withoutLocation', data.without_location) }}</p>
    <LoadState :is-loading="isLoading" :error-key="errorKey" :is-empty="!places.length" :empty="$t('map.empty')" @retry="reload" />
    <div v-if="places.length" class="grid items-start gap-4 lg:grid-cols-[1fr_20rem]">
      <PlacesMap :places="places" :selected-key="selectedKey" class="h-[55dvh] rounded-2xl lg:h-[70dvh]" @select="selectedKey = $event" />
      <PlaceCard v-if="selected" :key="selectedKey" :invoices="selected" />
    </div>
  </section>
</template>
