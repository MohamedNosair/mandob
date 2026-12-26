<script setup lang="ts">
import { useId } from 'vue'

/** onCanvas: the page behind the field is grey, so the field itself is white. */
defineProps<{ label: string; error?: string; onCanvas?: boolean }>()

const id = useId()
</script>

<template>
  <div>
    <label :for="id" class="mb-1.5 block font-semibold">{{ label }}</label>
    <div
      class="flex min-h-14 items-stretch overflow-hidden rounded-2xl border-2 focus-within:border-pine"
      :class="[error ? 'border-danger' : 'border-transparent', onCanvas ? 'bg-paper' : 'bg-canvas']"
    >
      <!-- One object: Vue would rename a bound aria-describedby to ariaDescribedby on its way through the slot. -->
      <slot v-bind="{ id, 'aria-invalid': Boolean(error), 'aria-describedby': error ? `${id}-error` : undefined }" />
    </div>
    <p v-if="error" :id="`${id}-error`" role="alert" class="mt-1.5 text-sm font-semibold text-danger">{{ error }}</p>
  </div>
</template>
