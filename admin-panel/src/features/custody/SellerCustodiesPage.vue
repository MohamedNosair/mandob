<script setup lang="ts">
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import { apiPage, type Page } from '@/services/apiClient'
import type { Custody } from '@/services/records'
import LoadState from '@/shared/components/LoadState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import PageTurner from '@/shared/components/PageTurner.vue'
import { useLoad } from '@/shared/composables/useLoad'
import { formatDate, formatMoney } from '@/shared/format'

const props = defineProps<{ id: number }>()
const page = ref(1)
const { data, errorKey, isLoading, reload } = useLoad(() => apiPage<Custody>(`admin/sellers/${props.id}/custodies?page=${page.value}`) as Promise<Page<Custody> & { seller_name: string }>)

const cashShort = ({ settlement }: Custody) => (settlement ? settlement.cash_expected_minor - settlement.cash_received_minor : 0)
const goodsShort = ({ lines }: Custody) => lines.filter(({ short_milli }) => short_milli > 0).length

function goTo(number: number) {
  page.value = number
  void reload()
}
</script>

<template>
  <section class="max-w-2xl">
    <PageHeader v-if="data" :title="$t('custody.historyOf', { name: data.seller_name })" />
    <LoadState :is-loading="isLoading" :error-key="errorKey" :is-empty="!data?.data.length" :empty="$t('custody.noHistory')" @retry="reload" />
    <template v-if="data?.data.length">
      <ul class="divide-y divide-line overflow-hidden rounded-2xl bg-paper">
        <li v-for="custody in data.data" :key="custody.id">
          <RouterLink :to="{ name: 'custodyDetails', params: { id: custody.id } }" class="flex min-h-16 items-center justify-between gap-4 px-5 py-3 hover:bg-canvas/60">
            <span class="font-semibold">{{ formatDate(custody.date) }}</span>
            <span class="text-end text-sm">
              <span v-if="!custody.is_closed" class="font-semibold text-wait">{{ $t('custody.notSettled') }}</span>
              <span v-else-if="cashShort(custody) <= 0 && !goodsShort(custody)" class="text-ok">{{ $t('custody.noShortage') }}</span>
              <template v-else>
                <span v-if="cashShort(custody) > 0" class="block font-semibold text-danger">{{ $t('custody.cashShort') }} {{ formatMoney(cashShort(custody)) }}</span>
                <span v-if="goodsShort(custody)" class="block font-semibold text-danger">{{ $t('custody.goodsShort', goodsShort(custody)) }}</span>
              </template>
            </span>
          </RouterLink>
        </li>
      </ul>
      <PageTurner :meta="data.meta" :is-loading="isLoading" @go="goTo" />
    </template>
  </section>
</template>
