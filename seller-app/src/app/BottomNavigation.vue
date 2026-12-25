<script setup lang="ts">
import { RouterLink } from 'vue-router'
import { tabRoutes } from './router'
import AppIcon from '@/shared/components/AppIcon.vue'

const tabs = tabRoutes.map((route) => route.name)
</script>

<template>
  <nav :aria-label="$t('nav.label')" class="grid grid-cols-4 border-t border-line bg-paper pb-[env(safe-area-inset-bottom)]">
    <RouterLink
      v-for="tab in tabs"
      :key="tab"
      :to="{ name: tab }"
      class="group flex min-h-17 flex-col items-center justify-center gap-1 text-xs font-semibold text-muted"
      exact-active-class="is-active text-pine"
    >
      <span class="grid h-8 w-14 place-items-center rounded-full group-[.is-active]:bg-pine group-[.is-active]:text-white">
        <AppIcon :name="tab" />
      </span>
      {{ $t(`nav.${tab}`) }}
    </RouterLink>
  </nav>
</template>
