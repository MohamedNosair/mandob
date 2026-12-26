<script setup lang="ts">
import type { SyncStatus } from '@/db/types'

type BadgeStatus = SyncStatus | 'photos'

defineProps<{ status: BadgeStatus }>()

const TONES: Record<BadgeStatus, string> = {
  pending: 'bg-wait/10 text-wait',
  syncing: 'bg-wait/10 text-wait',
  photos: 'bg-wait/10 text-wait',
  synced: 'bg-ok/10 text-ok',
  failed: 'bg-danger/10 text-danger',
}
</script>

<template>
  <span class="inline-block rounded-full px-2.5 py-1 text-xs font-semibold" :class="TONES[status]">{{ $t(`syncStatus.${status}`) }}</span>
</template>
