<script setup lang="ts">
defineProps<{ title: string; hint?: string }>()
</script>

<template>
  <header class="mb-5 flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
    <div class="min-w-0">
      <h1 class="text-2xl font-semibold">{{ title }}</h1>
      <p v-if="hint" class="mt-1 max-w-prose text-muted">{{ hint }}</p>
    </div>
    <slot />
  </header>
</template>
