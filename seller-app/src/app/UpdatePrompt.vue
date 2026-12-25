<script setup lang="ts">
import { useRegisterSW } from 'virtual:pwa-register/vue'

const { needRefresh, updateServiceWorker } = useRegisterSW({
  onRegisterError: (error: unknown) => console.error('Service worker registration failed', error),
})
</script>

<template>
  <div v-if="needRefresh" role="status" class="flex items-center gap-2 bg-amber-100 p-3 text-amber-950">
    <p class="flex-1">{{ $t('update.available') }}</p>
    <button type="button" class="min-h-touch px-3" @click="needRefresh = false">{{ $t('update.later') }}</button>
    <button type="button" class="min-h-touch rounded-lg bg-brand px-4 font-bold text-white" @click="updateServiceWorker()">
      {{ $t('update.apply') }}
    </button>
  </div>
</template>
