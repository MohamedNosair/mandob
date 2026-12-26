<script setup lang="ts">
import type { Invoice } from '@/services/records'

defineProps<{ status: Invoice['payment_status'] }>()
const TONES = { paid: 'bg-ok/10 text-ok', partial: 'bg-wait/10 text-wait', unpaid: 'bg-danger/10 text-danger' }
</script>

<template>
  <span class="inline-block shrink-0 rounded-full px-3 py-1 text-sm font-semibold" :class="TONES[status]">{{ $t(`invoices.statuses.${status}`) }}</span>
</template>
