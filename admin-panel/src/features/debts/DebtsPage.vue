<script setup lang="ts">
import { RouterLink } from 'vue-router'
import { apiGet, apiPage, type Page } from '@/services/apiClient'
import type { Debt, Seller } from '@/services/records'
import LoadState from '@/shared/components/LoadState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import PageTurner from '@/shared/components/PageTurner.vue'
import { useLoad } from '@/shared/composables/useLoad'
import { useUrlFilters } from '@/shared/composables/useUrlFilters'
import { formatDay, formatMoney } from '@/shared/format'

type DebtPage = Page<Debt> & { totals: Record<'balance_minor' | 'overdue_minor' | 'due_today_minor', number> }

const { filters, chosen, goTo, query } = useUrlFilters(['search', 'seller_id', 'only_overdue'] as const, () => reload())
const { data, errorKey, isLoading, reload } = useLoad(() => apiPage<Debt>(`admin/debts?${query()}`) as Promise<DebtPage>)
const { data: sellers } = useLoad(() => apiGet<Seller[]>('admin/sellers'))
</script>

<template>
  <section>
    <PageHeader :title="$t('debts.title')" />
    <dl v-if="data" class="mb-4 grid gap-px overflow-hidden rounded-2xl bg-line sm:grid-cols-3 [&>div]:flex [&>div]:items-center [&>div]:justify-between [&>div]:gap-4 [&>div]:bg-paper [&>div]:px-5 [&>div]:py-3 sm:[&>div]:block">
      <div><dt class="text-muted">{{ $t('debts.balance') }}</dt><dd class="text-xl font-semibold tabular-nums">{{ formatMoney(data.totals.balance_minor) }}</dd></div>
      <div><dt class="text-muted">{{ $t('debts.overdue') }}</dt><dd class="text-xl font-semibold tabular-nums" :class="{ 'text-danger': data.totals.overdue_minor }">{{ formatMoney(data.totals.overdue_minor) }}</dd></div>
      <div><dt class="text-muted">{{ $t('debts.dueToday') }}</dt><dd class="text-xl font-semibold tabular-nums">{{ formatMoney(data.totals.due_today_minor) }}</dd></div>
    </dl>
    <div class="mb-4 grid gap-3 sm:grid-cols-[1fr_14rem]">
      <input v-model="filters.search" type="search" :aria-label="$t('debts.search')" :placeholder="$t('debts.search')" class="field" />
      <select v-model="filters.seller_id" :aria-label="$t('invoices.collector')" class="field">
        <option value="">{{ $t('invoices.allSellers') }}</option>
        <option v-for="{ id, name } in sellers" :key="id" :value="String(id)">{{ name }}</option>
      </select>
      <label class="flex min-h-touch items-center gap-3"><input v-model="filters.only_overdue" type="checkbox" true-value="1" false-value="" class="size-5 accent-pine" />{{ $t('debts.onlyOverdue') }}</label>
    </div>

    <LoadState :is-loading="isLoading" :error-key="errorKey" :is-empty="!data?.data.length" :empty="Object.keys(chosen()).length ? $t('common.noMatch') : $t('debts.empty')" @retry="reload" />
    <template v-if="data?.data.length">
      <ul class="divide-y divide-line overflow-hidden rounded-2xl bg-paper">
        <li v-for="debt in data.data" :key="debt.customer_id">
          <RouterLink :to="{ name: 'invoices', query: { customer_id: debt.customer_id, status: 'open' } }" class="flex min-h-16 items-center gap-4 px-5 py-3 hover:bg-canvas/60">
            <span class="min-w-0 flex-1">
              <span dir="auto" class="typed-name block font-semibold">{{ debt.customer_name }}</span>
              <span class="typed-name block text-sm text-muted"><bdi>{{ debt.area_name }}</bdi><template v-if="debt.phone"> · <bdi dir="ltr">{{ debt.phone }}</bdi></template> · {{ $t('invoices.count', debt.invoice_count) }}</span>
              <span v-if="debt.overdue_since" class="block text-sm font-semibold text-danger">{{ $t('debts.overdueSince', { amount: formatMoney(debt.overdue_minor), date: formatDay(debt.overdue_since) }) }}</span>
              <span v-if="debt.due_today_minor" class="block text-sm font-semibold text-wait">{{ $t('debts.dueTodayAmount', { amount: formatMoney(debt.due_today_minor) }) }}</span>
            </span>
            <span class="shrink-0 text-lg font-semibold tabular-nums">{{ formatMoney(debt.balance_minor) }}</span>
          </RouterLink>
        </li>
      </ul>
      <PageTurner :meta="data.meta" :is-loading="isLoading" @go="goTo" />
    </template>
  </section>
</template>
