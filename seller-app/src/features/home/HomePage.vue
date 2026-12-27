<script setup lang="ts">
import { RouterLink } from 'vue-router'
import { cashInHand } from './cashInHand'
import { summarizeSales } from './salesSummary'
import { db } from '@/db'
import type { PaymentType } from '@/db/types'
import { openDebts } from '@/features/collections/debts'
import { salesOfDay } from '@/features/invoices/accountSales'
import SyncPanel from '@/features/sync/SyncPanel.vue'
import AppIcon from '@/shared/components/AppIcon.vue'
import { useLiveQuery } from '@/shared/composables/useLiveQuery'
import AdminPanelLink from '@/features/account/AdminPanelLink.vue'
import { useOfflineReady } from '@/shared/composables/useOfflineReady'
import { businessDate, formatMoney } from '@/shared/format'

const PAYMENT_TYPES: { type: PaymentType; color: string }[] = [
  { type: 'cash', color: 'bg-pine' },
  { type: 'installments', color: 'bg-marigold' },
  { type: 'deferred', color: 'bg-[#7d9a92]' },
]

const { isOfflineReady } = useOfflineReady()
const summary = useLiveQuery(
  async () => summarizeSales(await salesOfDay(db, businessDate())),
  summarizeSales([]),
)
const cash = useLiveQuery(() => cashInHand(db, businessDate()), 0)
const dueCount = useLiveQuery(async () => {
  const today = businessDate()
  return (await openDebts(db, today)).filter((debt) => debt.next_due !== null && debt.next_due <= today).length
}, 0)
</script>

<template>
  <section class="flex flex-col gap-5">
    <AdminPanelLink />
    <div class="drop-shadow-sm">
      <div class="receipt-edge rounded-t-2xl bg-paper px-5 pt-5">
        <div class="flex items-baseline justify-between gap-3">
          <h1 class="font-semibold">{{ $t('home.today') }}</h1>
          <span class="text-sm text-muted">{{ $t('home.invoiceCount', summary.count) }}</span>
        </div>
        <p class="mt-1 text-4xl font-semibold tabular-nums">{{ formatMoney(summary.total_minor) }}</p>

        <div class="mt-4 flex h-2.5 gap-0.5 overflow-hidden rounded-full bg-canvas" aria-hidden="true">
          <span v-for="{ type, color } in PAYMENT_TYPES" :key="type" :class="color" :style="{ flexGrow: summary.by_type[type] }" />
        </div>
        <dl class="mt-3 divide-y divide-dashed divide-line">
          <div v-for="{ type, color } in PAYMENT_TYPES" :key="type" class="flex items-center gap-2.5 py-2.5">
            <span class="size-3 rounded-full" :class="color" aria-hidden="true" />
            <dt class="flex-1">{{ $t(`payment.${type}`) }}</dt>
            <dd class="font-semibold tabular-nums">{{ formatMoney(summary.by_type[type]) }}</dd>
          </div>
        </dl>
        <p class="flex items-baseline justify-between gap-3 border-t-2 border-ink pt-3 font-semibold">
          <span>{{ $t('home.cashInHand') }}</span>
          <span class="text-xl tabular-nums">{{ formatMoney(cash) }}</span>
        </p>
      </div>
    </div>

    <RouterLink :to="{ name: 'newInvoice' }" class="flex min-h-16 items-center justify-center gap-2 rounded-2xl bg-marigold text-lg font-semibold active:brightness-95">
      <AppIcon name="newInvoice" />
      {{ $t('home.newInvoice') }}
    </RouterLink>

    <RouterLink :to="{ name: 'collections' }" class="flex min-h-14 items-center gap-3 rounded-2xl bg-paper px-5 text-lg font-semibold active:bg-canvas">
      <AppIcon name="collect" class="text-pine" />
      <span class="flex-1">{{ $t('collections.title') }}</span>
      <span v-if="dueCount" class="rounded-full bg-danger/10 px-3 py-1 text-sm text-danger">{{ $t('collections.dueCount', dueCount) }}</span>
      <AppIcon name="back" class="text-muted ltr:-scale-x-100" />
    </RouterLink>

    <RouterLink :to="{ name: 'stock' }" class="flex min-h-14 items-center gap-3 rounded-2xl bg-paper px-5 text-lg font-semibold active:bg-canvas">
      <AppIcon name="stock" class="text-pine" />
      <span class="flex-1">{{ $t('stock.title') }}</span>
      <AppIcon name="back" class="text-muted ltr:-scale-x-100" />
    </RouterLink>

    <SyncPanel />

    <p role="status" class="flex items-center justify-center gap-2 text-center text-sm font-semibold" :class="isOfflineReady ? 'text-ok' : 'text-wait'">
      <AppIcon v-if="isOfflineReady" name="check" class="size-5!" />
      {{ isOfflineReady ? $t('home.offlineReady') : $t('home.preparing') }}
    </p>
  </section>
</template>
