<script setup lang="ts">
import { RouterLink } from 'vue-router'
import CustodyLines from './CustodyLines.vue'
import type { Custody } from '@/services/records'

defineProps<{ custody: Custody }>()
</script>

<template>
  <article class="rounded-2xl bg-paper px-5 py-4">
    <div class="flex items-center justify-between gap-4">
      <h2 dir="auto" class="typed-name text-lg font-semibold">{{ custody.seller_name }}</h2>
      <span v-if="custody.is_closed" class="shrink-0 rounded-full bg-ok/10 px-3 py-1 text-sm font-semibold text-ok">{{ $t('custody.settled') }}</span>
    </div>
    <p v-if="custody.notes" dir="auto" class="mt-1 text-muted">{{ custody.notes }}</p>
    <CustodyLines :custody="custody" class="mt-3" />
    <RouterLink :to="{ name: 'custodyDetails', params: { id: custody.id } }" class="text-action -mx-2 mt-2">{{ custody.is_closed ? $t('custody.details') : $t('custody.manage') }}</RouterLink>
  </article>
</template>
