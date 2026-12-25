<script setup lang="ts">
import { RouterView } from 'vue-router'
import BottomNavigation from './BottomNavigation.vue'
import UpdatePrompt from './UpdatePrompt.vue'
import { useSessionStore } from '@/features/auth/sessionStore'
import LanguageSwitch from '@/shared/components/LanguageSwitch.vue'
import OnlineIndicator from '@/shared/components/OnlineIndicator.vue'

const store = useSessionStore()
</script>

<template>
  <div v-if="store.session" class="mx-auto flex min-h-dvh max-w-xl flex-col">
    <header class="sticky top-0 z-10 flex items-center justify-between gap-3 bg-pine px-5 pb-3 pt-[calc(0.75rem+env(safe-area-inset-top))] text-white">
      <span dir="auto" class="typed-name flex-1 text-lg font-semibold">{{ store.session.user.name }}</span>
      <OnlineIndicator class="shrink-0" />
      <LanguageSwitch class="shrink-0" />
    </header>
    <main class="flex-1 px-5 py-5">
      <RouterView />
    </main>
    <div class="sticky bottom-0 z-10">
      <UpdatePrompt />
      <BottomNavigation />
    </div>
  </div>
  <RouterView v-else />
</template>
