<script setup lang="ts">
import { useOnlineStatus } from '@/shared/composables/useOnlineStatus'

const { isOnline } = useOnlineStatus()
</script>

<template>
  <span role="status" class="flex items-center gap-2 rounded-full bg-white/12 px-3 py-1.5 text-sm font-semibold">
    <span class="size-2.5 rounded-full" :class="isOnline ? 'bg-emerald-300' : 'bg-marigold'" aria-hidden="true" />
    {{ isOnline ? $t('connection.online') : $t('connection.offline') }}
  </span>
</template>
