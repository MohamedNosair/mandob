<script setup lang="ts">
import { computed } from 'vue'
import { businessDate, formatDate } from '@/shared/format'

const { date } = defineProps<{ date: string | null }>()

const state = computed(() => {
  const today = businessDate()
  if (date === null) return 'noDate'
  if (date < today) return 'overdue'
  return date === today ? 'today' : 'later'
})
const TONES = { noDate: 'text-muted', overdue: 'font-semibold text-danger', today: 'font-semibold text-wait', later: 'text-muted' }
</script>

<template>
  <span :class="TONES[state]">{{ $t(`collections.due.${state}`, { date: date ? formatDate(date) : '' }) }}</span>
</template>
