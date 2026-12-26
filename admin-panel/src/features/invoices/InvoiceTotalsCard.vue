<script setup lang="ts">
import { computed } from 'vue'
import type { InvoiceTotals, PaymentType } from '@/services/records'
import { formatMoney } from '@/shared/format'

const props = defineProps<{ totals: InvoiceTotals }>()
const TYPES: PaymentType[] = ['cash', 'installments', 'deferred']

const rows = computed(() => TYPES.flatMap((type) => (props.totals[type] ? [{ type, ...props.totals[type] }] : [])))
const sum = (key: 'count' | 'total_minor' | 'balance_minor') => rows.value.reduce((total, row) => total + row[key], 0)
</script>

<template>
  <section v-if="rows.length" :aria-label="$t('invoices.totals')" class="mb-4 rounded-2xl bg-paper px-5 py-4">
    <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-2">
      <p><span class="block text-sm text-muted">{{ $t('invoices.count', sum('count')) }}</span><span class="text-2xl font-semibold tabular-nums">{{ formatMoney(sum('total_minor')) }}</span></p>
      <p><span class="block text-sm text-muted">{{ $t('invoices.leftToCollect') }}</span><span class="text-lg font-semibold tabular-nums">{{ formatMoney(sum('balance_minor')) }}</span></p>
    </div>
    <dl class="mt-3 flex flex-wrap gap-x-8 gap-y-2 border-t border-line pt-3">
      <div v-for="{ type, total_minor } in rows" :key="type">
        <dt class="text-sm text-muted">{{ $t(`invoices.types.${type}`) }}</dt>
        <dd class="font-semibold tabular-nums">{{ formatMoney(total_minor) }}</dd>
      </div>
    </dl>
  </section>
</template>
