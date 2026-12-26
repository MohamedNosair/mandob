<script setup lang="ts">
import { recentInvoices } from './recentInvoices'
import { db } from '@/db'
import SyncStatusBadge from '@/shared/components/SyncStatusBadge.vue'
import { useLiveQuery } from '@/shared/composables/useLiveQuery'
import { formatMoney, formatTime } from '@/shared/format'

const MAX_ROWS = 100

const invoices = useLiveQuery(() => recentInvoices(db, MAX_ROWS), null)
</script>

<template>
  <section>
    <h1 class="mb-4 text-2xl font-semibold">{{ $t('nav.invoices') }}</h1>
    <p v-if="invoices?.length === 0" class="rounded-2xl bg-paper px-5 py-10 text-center text-muted">{{ $t('invoices.empty') }}</p>
    <ul v-else class="divide-y divide-line overflow-hidden rounded-2xl bg-paper">
      <li v-for="invoice in invoices" :key="invoice.uuid" class="flex items-start justify-between gap-3 px-5 py-4">
        <div class="min-w-0">
          <p dir="auto" class="typed-name font-semibold">{{ invoice.customer_name }}</p>
          <p class="mt-1 text-sm text-muted">
            <bdi class="whitespace-nowrap">{{ invoice.device_number }}</bdi> · {{ formatTime(invoice.issued_at) }} · {{ $t(`payment.${invoice.payment_type}`) }}
          </p>
        </div>
        <div class="flex shrink-0 flex-col items-end gap-1.5">
          <span class="text-lg font-semibold tabular-nums">{{ formatMoney(invoice.total_minor) }}</span>
          <SyncStatusBadge :status="invoice.sync_status === 'synced' && invoice.is_waiting_for_photos ? 'photos' : invoice.sync_status" />
        </div>
      </li>
    </ul>
  </section>
</template>
