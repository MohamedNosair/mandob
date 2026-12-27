<script setup lang="ts">
import { RouterLink } from 'vue-router'
import { COMPACT_SECTIONS, sectionRoutes } from './router'
import LogOutButton from '@/features/auth/LogOutButton.vue'
import { useSessionStore } from '@/features/auth/sessionStore'
import AppIcon from '@/shared/components/AppIcon.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import SellerAppLink from '@/shared/components/SellerAppLink.vue'

const store = useSessionStore()
const names = [...sectionRoutes.slice(COMPACT_SECTIONS).map(({ name }) => name), 'account' as const]
const hasSellerApp = Boolean(import.meta.env.VITE_SELLER_APP_URL)
</script>

<template>
  <section>
    <PageHeader :title="$t('nav.more')" />
    <ul class="divide-y divide-line overflow-hidden rounded-2xl bg-paper">
      <li v-for="name in names" :key="name">
        <RouterLink :to="{ name }" class="flex min-h-16 items-center gap-4 px-5 font-semibold hover:bg-canvas/60"><AppIcon :name="name" class="text-pine" />{{ $t(`nav.${name}`) }}</RouterLink>
      </li>
      <li v-if="hasSellerApp && store.maySell"><SellerAppLink class="flex min-h-16 items-center gap-4 px-5 font-semibold hover:bg-canvas/60" /></li>
      <li><LogOutButton class="flex min-h-16 w-full items-center gap-4 px-5 font-semibold text-danger hover:bg-canvas/60" /></li>
    </ul>
  </section>
</template>
