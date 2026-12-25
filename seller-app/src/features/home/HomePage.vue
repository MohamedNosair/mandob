<script setup lang="ts">
import { useOfflineReady } from '@/shared/composables/useOfflineReady'

const { isOfflineReady } = useOfflineReady()
</script>

<template>
  <section>
    <h1 class="mb-2 text-xl font-bold">{{ $t('nav.home') }}</h1>
    <p v-if="isOfflineReady" class="rounded-lg bg-emerald-100 p-3 text-emerald-950">{{ $t('home.offlineReady') }}</p>
  </section>
</template>
