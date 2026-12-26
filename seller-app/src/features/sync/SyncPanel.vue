<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { useSyncStore } from './syncStore'
import { db } from '@/db'
import { readMeta } from '@/db/meta'
import { useSessionStore } from '@/features/auth/sessionStore'
import AppIcon from '@/shared/components/AppIcon.vue'
import { useLiveQuery } from '@/shared/composables/useLiveQuery'
import { formatDateTime } from '@/shared/format'

const STALE_AFTER_MS = 24 * 60 * 60_000

const store = useSyncStore()
const session = useSessionStore()
const lastSyncedAt = useLiveQuery(async () => (await readMeta(db, 'last_synced_at')) ?? null, undefined)
const isStale = computed(() => !!lastSyncedAt.value && Date.now() - Date.parse(lastSyncedAt.value) > STALE_AFTER_MS)
</script>

<template>
  <section class="rounded-2xl bg-paper px-5 py-4">
    <p v-if="lastSyncedAt" class="text-sm" :class="isStale ? 'font-semibold text-wait' : 'text-muted'">
      {{ $t(isStale ? 'sync.stale' : 'sync.lastTime', { time: formatDateTime(lastSyncedAt) }) }}
    </p>
    <p v-else-if="lastSyncedAt === null" class="text-sm font-semibold text-wait">{{ $t('sync.never') }}</p>
    <p v-if="store.errorKey" role="alert" class="mt-2 text-sm font-semibold text-danger">{{ $t(store.errorKey) }}</p>
    <RouterLink v-if="session.isExpired" :to="{ name: 'login' }" class="mt-3 grid min-h-touch place-items-center rounded-xl bg-marigold font-semibold">{{ $t('login.submit') }}</RouterLink>
    <button v-else type="button" class="mt-3 flex min-h-touch w-full items-center justify-center gap-2 rounded-xl font-semibold text-pine ring-2 ring-pine/25 disabled:opacity-60" :disabled="store.isSyncing" @click="store.sync()">
      <AppIcon name="sync" :class="store.isSyncing ? 'motion-safe:animate-spin' : ''" />
      {{ store.isSyncing ? $t('sync.running') : $t('sync.prepare') }}
    </button>
  </section>
</template>
