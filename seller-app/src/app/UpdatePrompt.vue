<script setup lang="ts">
import { useRegisterSW } from 'virtual:pwa-register/vue'

const { needRefresh, updateServiceWorker } = useRegisterSW({
  onRegisterError: (error: unknown) => console.error('Service worker registration failed', error),
})
</script>

<template>
  <div v-if="needRefresh" role="status" class="flex items-center gap-2 border-t border-line bg-paper px-5 py-2">
    <p class="flex-1 text-sm font-semibold">{{ $t('update.available') }}</p>
    <button type="button" class="min-h-touch px-3 text-sm font-semibold text-muted" @click="needRefresh = false">{{ $t('update.later') }}</button>
    <button type="button" class="min-h-touch rounded-xl bg-pine px-4 text-sm font-semibold text-white" @click="updateServiceWorker()">
      {{ $t('update.apply') }}
    </button>
  </div>
</template>
