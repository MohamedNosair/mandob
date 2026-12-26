<script setup lang="ts">
defineProps<{ label: string; hint: string }>()
const isActive = defineModel<boolean>({ required: true })
</script>

<template>
  <label class="flex min-h-touch items-center gap-3 rounded-xl bg-canvas px-4 py-3">
    <input v-model="isActive" type="checkbox" class="size-5 shrink-0 accent-pine" />
    <span>
      <span class="block font-semibold">{{ label }}</span>
      <span class="block text-sm text-muted">{{ hint }}</span>
    </span>
  </label>
</template>
