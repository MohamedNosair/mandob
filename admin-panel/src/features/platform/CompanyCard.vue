<script setup lang="ts">
import { computed } from 'vue'
import { stateOf } from './subscription'
import type { Company, CompanyPeople } from '@/services/records'
import { formatDateTime, formatDay } from '@/shared/format'

const props = defineProps<{ company: Company; people?: CompanyPeople }>()
const emit = defineEmits<{ renew: []; addAdmin: []; toggle: [] }>()

const STATE_COLORS = { running: 'bg-ok/10 text-ok', soon: 'bg-wait/10 text-wait', ended: 'bg-danger/10 text-danger', stopped: 'bg-danger/10 text-danger' }
const state = computed(() => stateOf(props.company))
</script>

<template>
  <article class="rounded-2xl bg-paper px-5 py-4">
    <div class="flex items-start justify-between gap-4">
      <div class="min-w-0">
        <h2 dir="auto" class="typed-name text-lg font-semibold">{{ company.name }}</h2>
        <p class="text-muted">{{ $t('login.tenantCode') }}: <bdi dir="ltr">{{ company.code }}</bdi></p>
      </div>
      <span class="shrink-0 rounded-full px-3 py-1 text-sm font-semibold" :class="STATE_COLORS[state]">{{ $t(`platform.state.${state}`) }}</span>
    </div>

    <p class="mt-3 font-semibold">
      <template v-if="company.ends_on">{{ $t('platform.endsOn', { date: formatDay(company.ends_on) }) }}</template>
      <template v-else>{{ $t('platform.noEnd') }}</template>
      <span v-if="company.days_left !== null && company.days_left >= 0" class="block text-sm font-normal text-muted">{{ $t('platform.daysLeft', company.days_left) }}</span>
    </p>

    <ul class="mt-3 border-y border-line py-3 text-sm">
      <li v-for="{ name, phone } in people?.admins" :key="phone">{{ $t('sellers.isAdmin') }}: <bdi>{{ name }}</bdi> <bdi dir="ltr" class="text-muted">{{ phone }}</bdi></li>
      <li v-if="!people?.admins.length" class="text-wait">{{ $t('platform.noAdmin') }}</li>
      <li>{{ $t('platform.sellers', people?.sellers_count ?? 0) }}</li>
      <li v-if="people?.last_seen_at" class="text-muted">{{ $t('platform.lastSeen', { time: formatDateTime(people.last_seen_at) }) }}</li>
    </ul>

    <div class="-mx-2 mt-1 flex flex-wrap gap-x-3">
      <button type="button" class="text-action" @click="emit('renew')">{{ $t('platform.renew') }}</button>
      <button type="button" class="text-action" @click="emit('addAdmin')">{{ $t('platform.addAdmin') }}</button>
      <button type="button" class="text-action" :class="{ 'text-danger': company.is_active }" @click="emit('toggle')">{{ $t(company.is_active ? 'platform.stop' : 'platform.start') }}</button>
    </div>
  </article>
</template>
