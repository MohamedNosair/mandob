<script setup lang="ts">
import { RouterLink } from 'vue-router'
import { routes } from './router'

const tabs = routes.map((route) => String(route.name))
</script>

<template>
  <nav
    :aria-label="$t('nav.label')"
    class="grid grid-cols-4 border-t border-slate-200 bg-white pb-[env(safe-area-inset-bottom)]"
  >
    <RouterLink
      v-for="tab in tabs"
      :key="tab"
      :to="{ name: tab }"
      class="flex min-h-14 min-w-touch items-center justify-center px-1 text-center text-sm font-medium text-slate-600"
      exact-active-class="border-t-4 border-brand font-bold text-brand-dark"
    >
      {{ $t(`nav.${tab}`) }}
    </RouterLink>
  </nav>
</template>
