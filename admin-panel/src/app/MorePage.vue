<script setup lang="ts">
import { RouterLink } from 'vue-router'
import { COMPACT_SECTIONS, sectionRoutes } from './router'
import AppIcon from '@/shared/components/AppIcon.vue'
import PageHeader from '@/shared/components/PageHeader.vue'

const names = [...sectionRoutes.slice(COMPACT_SECTIONS).map(({ name }) => name), 'account' as const]
</script>

<template>
  <section>
    <PageHeader :title="$t('nav.more')" />
    <ul class="divide-y divide-line overflow-hidden rounded-2xl bg-paper">
      <li v-for="name in names" :key="name">
        <RouterLink :to="{ name }" class="flex min-h-16 items-center gap-4 px-5 font-semibold hover:bg-canvas/60"><AppIcon :name="name" class="text-pine" />{{ $t(`nav.${name}`) }}</RouterLink>
      </li>
    </ul>
  </section>
</template>
