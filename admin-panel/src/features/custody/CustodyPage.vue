<script setup lang="ts">
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import CustodyCard from './CustodyCard.vue'
import SellerCashCard from './SellerCashCard.vue'
import { apiGet } from '@/services/apiClient'
import type { CustodyDay, Seller } from '@/services/records'
import LoadState from '@/shared/components/LoadState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import { useLoad } from '@/shared/composables/useLoad'
import { formatDate } from '@/shared/format'

/** Empty means today, and the server knows which day that is. */
const date = ref('')
const { data, errorKey, isLoading, reload } = useLoad(async () => {
  const [day, sellers] = await Promise.all([
    apiGet<CustodyDay>(`admin/custodies${date.value ? `?date=${date.value}` : ''}`),
    apiGet<Seller[]>('admin/sellers'),
  ])
  return { day, sellers }
})

const isToday = computed(() => data.value?.day.date === data.value?.day.today)
const waiting = computed(() => {
  if (!data.value || !isToday.value) return []
  const served = new Set(data.value.day.custodies.map(({ seller_id }) => seller_id))
  return data.value.sellers
    .filter(({ id, is_active }) => is_active && !served.has(id))
    .map((seller) => ({ seller, unsettled: data.value?.day.unsettled.find(({ seller_id }) => seller_id === seller.id) }))
})

function show(event: Event) {
  date.value = (event.target as HTMLInputElement).value
  void reload()
}
</script>

<template>
  <section>
    <PageHeader :title="$t('custody.title')" :hint="data ? formatDate(data.day.date) : undefined">
      <label class="flex items-center gap-3">
        <span class="text-muted">{{ $t('custody.day') }}</span>
        <input type="date" class="field w-auto" :value="data?.day.date" :max="data?.day.today" @change="show" />
      </label>
    </PageHeader>
    <!-- What they carry now, so it does not belong to an earlier day. -->
    <SellerCashCard v-if="isToday" />
    <LoadState :is-loading="isLoading" :error-key="errorKey" :is-empty="!waiting.length && !data?.day.custodies.length" :empty="isToday ? $t('custody.noSellers') : $t('custody.emptyDay')" @retry="reload" />

    <template v-if="waiting.length">
      <h2 class="mb-2 font-semibold">{{ $t('custody.waiting') }}</h2>
      <ul class="mb-6 divide-y divide-line overflow-hidden rounded-2xl bg-paper">
        <li v-for="{ seller, unsettled } in waiting" :key="seller.id" class="flex min-h-16 items-center justify-between gap-4 px-5 py-3">
          <div class="min-w-0">
            <span dir="auto" class="typed-name block font-semibold">{{ seller.name }}</span>
            <span v-if="unsettled" class="text-sm text-wait">{{ $t('custody.unsettled', { date: formatDate(unsettled.date) }) }}</span>
          </div>
          <RouterLink v-if="unsettled" :to="{ name: 'settleCustody', params: { id: unsettled.id } }" class="btn btn-plain shrink-0">{{ $t('custody.settle') }}</RouterLink>
          <RouterLink v-else :to="{ name: 'handCustody', params: { sellerId: seller.id } }" class="btn btn-main shrink-0">{{ $t('custody.hand') }}</RouterLink>
        </li>
      </ul>
    </template>

    <template v-if="data?.day.custodies.length">
      <h2 class="mb-2 font-semibold">{{ $t('custody.handed') }}</h2>
      <p class="mb-3 text-sm text-muted">{{ $t('custody.syncedOnly') }}</p>
      <div class="grid items-start gap-4 xl:grid-cols-2">
        <CustodyCard v-for="custody in data.day.custodies" :key="custody.id" :custody="custody" />
      </div>
    </template>
  </section>
</template>
