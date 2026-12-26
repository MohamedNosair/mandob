<script setup lang="ts">
import { RouterLink, RouterView, useRoute } from 'vue-router'
import BackButton from './BackButton.vue'
import BottomNavigation from './BottomNavigation.vue'
import UpdatePrompt from './UpdatePrompt.vue'
import { useSessionStore } from '@/features/auth/sessionStore'
import { useAutoSync } from '@/features/sync/useAutoSync'
import AppIcon from '@/shared/components/AppIcon.vue'
import LanguageSwitch from '@/shared/components/LanguageSwitch.vue'
import OnlineIndicator from '@/shared/components/OnlineIndicator.vue'

const store = useSessionStore()
const route = useRoute()
useAutoSync()
</script>

<template>
  <RouterView v-if="!store.session || store.isExpired && route.name === 'login' || route.meta.isFullScreen" />
  <div v-else class="mx-auto flex min-h-dvh max-w-xl flex-col">
    <header class="sticky top-0 z-10 flex items-center justify-between gap-3 bg-pine px-5 pb-3 pt-[calc(0.75rem+env(safe-area-inset-top))] text-white">
      <RouterLink :to="{ name: 'account' }" :aria-label="$t('account.open', { name: store.session.user.name })" class="-my-1 flex min-h-touch min-w-0 flex-1 items-center gap-2">
        <AppIcon name="account" class="shrink-0" />
        <span dir="auto" class="typed-name text-lg font-semibold">{{ store.session.user.name }}</span>
      </RouterLink>
      <OnlineIndicator class="shrink-0" />
      <LanguageSwitch class="shrink-0" />
    </header>
    <main class="flex-1 px-5 py-5">
      <BackButton />
      <RouterView />
    </main>
    <div class="sticky bottom-0 z-10">
      <UpdatePrompt />
      <BottomNavigation />
    </div>
  </div>
</template>
