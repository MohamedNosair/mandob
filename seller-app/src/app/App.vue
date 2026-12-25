<script setup lang="ts">
import { RouterView } from 'vue-router'
import BottomNavigation from './BottomNavigation.vue'
import UpdatePrompt from './UpdatePrompt.vue'
import OnlineIndicator from '@/shared/components/OnlineIndicator.vue'
</script>

<template>
  <div class="flex min-h-dvh flex-col bg-slate-50 text-slate-900">
    <header
      class="sticky top-0 flex items-center justify-between bg-brand px-4 pb-3 pt-[calc(0.75rem+env(safe-area-inset-top))] text-white"
    >
      <span class="text-lg font-bold">{{ $t('app.name') }}</span>
      <OnlineIndicator />
    </header>
    <main class="flex-1 p-4">
      <RouterView />
    </main>
    <div class="sticky bottom-0">
      <UpdatePrompt />
      <BottomNavigation />
    </div>
  </div>
</template>
