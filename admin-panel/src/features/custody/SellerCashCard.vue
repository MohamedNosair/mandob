<script setup lang="ts">
import { computed } from 'vue'
import { apiGet } from '@/services/apiClient'
import type { SellerCash } from '@/services/records'
import LoadState from '@/shared/components/LoadState.vue'
import { useLoad } from '@/shared/composables/useLoad'
import { formatMoney } from '@/shared/format'

const { data: sellers, errorKey, isLoading, reload } = useLoad(() => apiGet<SellerCash[]>('admin/seller-cash'))
const total = computed(() => sellers.value?.reduce((sum, { total_minor }) => sum + total_minor, 0) ?? 0)
</script>

<template>
  <section class="mb-8" aria-labelledby="seller-cash">
    <div class="mb-1 flex items-baseline justify-between gap-4">
      <h2 id="seller-cash" class="font-semibold">{{ $t('sellerCash.title') }}</h2>
      <span v-if="sellers?.length" class="text-xl font-semibold tabular-nums">{{ formatMoney(total) }}</span>
    </div>
    <p class="mb-3 text-sm text-muted">{{ $t('sellerCash.hint') }}</p>
    <LoadState :is-loading="isLoading" :error-key="errorKey" :is-empty="!sellers?.length" :empty="$t('sellerCash.empty')" @retry="reload" />
    <div v-if="sellers?.length" class="grid gap-4 md:grid-cols-2">
      <article v-for="seller in sellers" :key="seller.seller_id" class="rounded-2xl bg-paper px-5 py-4">
        <div class="flex items-center justify-between gap-4">
          <h3 dir="auto" class="typed-name text-lg font-semibold">{{ seller.seller_name }}</h3>
          <span class="shrink-0 text-lg font-semibold tabular-nums">{{ formatMoney(seller.total_minor) }}</span>
        </div>
        <dl class="mt-3 divide-y divide-line border-t border-line [&>div]:flex [&>div]:justify-between [&>div]:gap-4 [&>div]:py-2 [&_dt]:text-muted">
          <div><dt>{{ $t('sellerCash.cashSales') }}</dt><dd class="tabular-nums">{{ formatMoney(seller.cash_sales_minor) }}</dd></div>
          <div><dt>{{ $t('sellerCash.downPayments') }}</dt><dd class="tabular-nums">{{ formatMoney(seller.down_payments_minor) }}</dd></div>
          <div><dt>{{ $t('sellerCash.collections') }}</dt><dd class="tabular-nums">{{ formatMoney(seller.collections_minor) }}</dd></div>
        </dl>
      </article>
    </div>
  </section>
</template>
