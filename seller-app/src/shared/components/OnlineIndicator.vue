<script setup lang="ts">
import { useOnlineStatus } from '@/shared/composables/useOnlineStatus'

const { isOnline } = useOnlineStatus()
</script>

<template>
  <span role="status" class="flex items-center gap-2 text-sm font-medium">
    <span class="size-3 rounded-full" :class="isOnline ? 'bg-emerald-300' : 'bg-amber-300'" aria-hidden="true" />
    {{ isOnline ? $t('connection.online') : $t('connection.offline') }}
  </span>
</template>
