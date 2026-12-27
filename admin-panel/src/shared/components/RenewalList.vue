<script setup lang="ts">
import type { Company } from '@/services/records'
import { formatDateTime, formatDay, formatMoney } from '@/shared/format'

defineProps<{ renewals: Company['renewals']; title: string }>()
</script>

<template>
  <div v-if="renewals.length" class="mt-6">
    <h3 class="font-semibold">{{ title }}</h3>
    <ul class="mt-2 divide-y divide-line text-sm">
      <li v-for="renewal in renewals" :key="renewal.id" class="flex justify-between gap-4 py-2">
        <span>{{ $t('platform.paidUntil', { date: formatDay(renewal.ends_on) }) }} <span class="block text-muted">{{ $t('platform.recordedAt', { time: formatDateTime(renewal.recorded_at) }) }}</span></span>
        <span class="tabular-nums">{{ formatMoney(renewal.amount_minor) }}</span>
      </li>
    </ul>
  </div>
</template>
