<script setup lang="ts">
import type { Company } from '@/services/records'
import { formatDay } from '@/shared/format'

defineProps<{ company: Company }>()
</script>

<template>
  <p class="font-semibold">
    <template v-if="company.ends_on">{{ $t('platform.endsOn', { date: formatDay(company.ends_on) }) }}</template>
    <template v-else>{{ $t('platform.noEnd') }}</template>
    <span v-if="company.days_left !== null && company.days_left >= 0" class="block text-sm font-normal text-muted">{{ $t('platform.daysLeft', company.days_left) }}</span>
  </p>
</template>
