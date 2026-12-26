<script setup lang="ts">
import type { PhoneContact } from '@/services/records'
import { formatDateTime } from '@/shared/format'

/** Each phone on its own: one that synced says nothing about what another still holds. */
defineProps<{ phones: PhoneContact[] }>()
</script>

<template>
  <p v-if="!phones.length" class="font-normal">{{ $t('sellers.noDevice') }}</p>
  <ul v-else class="mt-1 font-normal">
    <li v-for="{ invoice_prefix, last_seen_at } in phones" :key="invoice_prefix">
      {{ $t('sellers.device') }} <bdi class="font-semibold">{{ invoice_prefix }}</bdi>:
      {{ last_seen_at ? $t('sellers.lastSeen', { time: formatDateTime(last_seen_at) }) : $t('sellers.loggedOut') }}
    </li>
  </ul>
</template>
