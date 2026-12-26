<script setup lang="ts">
import { useId } from 'vue'

defineProps<{ label: string; hint?: string; error?: string }>()

const id = useId()
</script>

<template>
  <div>
    <label :for="id" class="mb-1.5 block font-semibold">{{ label }}</label>
    <!-- One object: Vue would rename a bound aria-describedby to ariaDescribedby on its way through the slot. -->
    <slot v-bind="{ id, 'aria-invalid': Boolean(error), 'aria-describedby': error || hint ? `${id}-note` : undefined }" />
    <p v-if="error" :id="`${id}-note`" role="alert" class="mt-1.5 text-sm font-semibold text-danger">{{ error }}</p>
    <p v-else-if="hint" :id="`${id}-note`" class="mt-1.5 text-sm text-muted">{{ hint }}</p>
  </div>
</template>
