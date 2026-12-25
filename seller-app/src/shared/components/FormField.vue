<script setup lang="ts">
import { useId } from 'vue'

defineProps<{ label: string; error?: string }>()

const id = useId()
</script>

<template>
  <div>
    <label :for="id" class="mb-1.5 block font-semibold">{{ label }}</label>
    <div
      class="flex min-h-14 items-stretch overflow-hidden rounded-2xl border-2 bg-canvas focus-within:border-pine"
      :class="error ? 'border-danger' : 'border-transparent'"
    >
      <slot :id="id" :aria-invalid="Boolean(error)" :aria-describedby="error ? `${id}-error` : undefined" />
    </div>
    <p v-if="error" :id="`${id}-error`" role="alert" class="mt-1.5 text-sm font-semibold text-danger">{{ error }}</p>
  </div>
</template>
