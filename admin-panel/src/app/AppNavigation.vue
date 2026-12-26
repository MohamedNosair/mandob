<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { COMPACT_SECTIONS, sectionRoutes } from './router'
import AppIcon from '@/shared/components/AppIcon.vue'

const props = defineProps<{ isCompact?: boolean }>()
const names = computed(() => {
  const sections = sectionRoutes.map(({ name }) => name)
  return props.isCompact ? [...sections.slice(0, COMPACT_SECTIONS), 'more' as const] : sections
})
</script>

<template>
  <nav :aria-label="$t('nav.label')">
    <ul class="flex lg:flex-col lg:gap-1 lg:px-3">
      <li v-for="name in names" :key="name" class="min-w-0 flex-1">
        <RouterLink
          :to="{ name }"
          class="flex min-h-16 flex-col items-center justify-center gap-1 px-1 text-xs font-semibold text-muted lg:min-h-touch lg:flex-row lg:justify-start lg:gap-3 lg:rounded-xl lg:px-4 lg:text-base lg:text-white/80 lg:hover:bg-white/10"
          exact-active-class="!text-pine lg:bg-white/15 lg:!text-white"
        >
          <AppIcon :name="name" class="shrink-0" />
          <span class="max-w-full truncate">{{ $t(`nav.${name}`) }}</span>
        </RouterLink>
      </li>
    </ul>
  </nav>
</template>
