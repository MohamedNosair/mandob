<script setup lang="ts">
import { watch } from 'vue'
import { RouterLink, RouterView, useRoute, useRouter } from 'vue-router'
import AppNavigation from './AppNavigation.vue'
import BackButton from './BackButton.vue'
import { homeOf, loginOf } from './router'
import LogOutButton from '@/features/auth/LogOutButton.vue'
import { useSessionStore } from '@/features/auth/sessionStore'
import SubscriptionNotice from '@/features/account/SubscriptionNotice.vue'
import EnteredBanner from '@/features/platform/EnteredBanner.vue'
import AppIcon from '@/shared/components/AppIcon.vue'
import LanguageSwitch from '@/shared/components/LanguageSwitch.vue'
import SellerAppLink from '@/shared/components/SellerAppLink.vue'

const store = useSessionStore()
const router = useRouter()
const route = useRoute()

// Covers logging in, logging out, entering and leaving a client's panel, and a session the server ended in the middle of the work.
watch(
  [() => store.isLoggedIn, () => store.isPlatform],
  ([isLoggedIn]) => router.replace(isLoggedIn ? homeOf(store.isPlatform) : loginOf(route.meta.isPlatform === true)),
)
</script>

<template>
  <!-- By route, not by session: otherwise the page just left is built once more while logging out. -->
  <RouterView v-if="route.meta.isStandalone" />
  <!-- No name yet: the first page is still loading, and it may be the platform's. -->
  <div v-else-if="store.session && route.name" class="flex min-h-dvh flex-col lg:flex-row">
    <div class="sticky top-0 z-20 flex flex-col bg-pine text-white lg:h-dvh lg:w-64 lg:shrink-0">
      <div class="flex items-center gap-3 px-5 pb-3 pt-[calc(0.75rem+env(safe-area-inset-top))] lg:pb-6 lg:pt-6">
        <img src="/icon.svg" alt="" class="hidden size-10 rounded-xl ring-1 ring-white/25 lg:block" />
        <RouterLink :to="{ name: 'account' }" :aria-label="$t('account.open', { name: store.session.user.name })" class="flex min-h-touch min-w-0 flex-1 items-center gap-2">
          <AppIcon name="account" class="shrink-0 lg:hidden" />
          <span dir="auto" class="typed-name text-lg font-semibold">{{ store.session.user.name }}</span>
        </RouterLink>
        <LanguageSwitch class="shrink-0" />
      </div>
      <AppNavigation class="hidden lg:block" />
      <div class="mx-3 mb-4 mt-auto hidden border-t border-white/15 pt-3 lg:block">
        <RouterLink :to="{ name: 'account' }" class="flex min-h-touch w-full items-center gap-3 rounded-xl px-4 font-semibold text-white/80 hover:bg-white/10" exact-active-class="bg-white/15 !text-white"><AppIcon name="account" class="shrink-0" />{{ $t('nav.account') }}</RouterLink>
        <SellerAppLink v-if="store.maySell" class="flex min-h-touch w-full items-center gap-3 rounded-xl px-4 font-semibold text-white/80 hover:bg-white/10" />
        <LogOutButton class="flex min-h-touch w-full items-center gap-3 rounded-xl px-4 font-semibold text-white/80 hover:bg-white/10" />
      </div>
    </div>
    <main class="mx-auto w-full max-w-5xl flex-1 px-4 py-6 sm:px-6 lg:px-10 lg:py-10">
      <EnteredBanner v-if="store.entered" :name="store.entered.name" />
      <SubscriptionNotice v-else />
      <BackButton />
      <RouterView />
    </main>
    <AppNavigation is-compact class="sticky bottom-0 z-10 border-t border-line bg-paper pb-[env(safe-area-inset-bottom)] lg:hidden" />
  </div>
</template>
