<script setup lang="ts">
import { computed } from 'vue'
import type { Company } from '@/services/records'
import { formatMoney } from '@/shared/format'
import { localToday, paidInMonth, stateOf } from '@/shared/subscription'

const props = defineProps<{ companies: Company[] }>()

const figures = computed(() => {
  const states = props.companies.map(stateOf)
  const count = (...wanted: (typeof states)[number][]) => states.filter((state) => wanted.includes(state)).length
  return [
    { name: 'working', value: count('running', 'soon') },
    { name: 'toRenew', value: count('soon', 'ended'), isUrgent: count('soon', 'ended') > 0 },
    { name: 'stopped', value: count('stopped') },
    { name: 'paid', value: formatMoney(paidInMonth(props.companies, localToday())) },
  ]
})
</script>

<template>
  <dl class="mb-6 grid grid-cols-2 gap-px overflow-hidden rounded-2xl bg-line lg:grid-cols-4">
    <div v-for="{ name, value, isUrgent } in figures" :key="name" class="bg-paper px-5 py-4">
      <dt class="text-sm text-muted">{{ $t(`platform.summary.${name}`) }}</dt>
      <dd class="mt-1 text-2xl font-semibold tabular-nums" :class="{ 'text-wait': isUrgent }">{{ value }}</dd>
    </div>
  </dl>
</template>
