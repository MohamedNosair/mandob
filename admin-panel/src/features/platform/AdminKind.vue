<script setup lang="ts">
import { useId } from 'vue'

/** Nothing is chosen beforehand: it decides whether this person gets the seller app at all. */
defineProps<{ error?: string }>()
const maySell = defineModel<boolean | null>({ required: true })
const id = useId()
const KINDS = [
  { value: false, name: 'only' },
  { value: true, name: 'sells' },
] as const
</script>

<template>
  <fieldset :aria-describedby="error ? `${id}-error` : undefined">
    <legend class="mb-1.5 font-semibold">{{ $t('platform.kind.label') }}</legend>
    <div class="grid gap-2 sm:grid-cols-2">
      <label v-for="{ value, name } in KINDS" :key="name" class="flex min-h-touch cursor-pointer items-start gap-3 rounded-xl border border-line px-4 py-3 has-checked:border-pine has-checked:bg-pine/5">
        <input v-model="maySell" type="radio" :name="id" :value="value" class="mt-0.5 size-5 shrink-0 accent-pine" />
        <span>
          <span class="block font-semibold">{{ $t(`platform.kind.${name}`) }}</span>
          <span class="block text-sm text-muted">{{ $t(`platform.kind.${name}Hint`) }}</span>
        </span>
      </label>
    </div>
    <p v-if="error" :id="`${id}-error`" role="alert" class="mt-1.5 text-sm font-semibold text-danger">{{ error }}</p>
  </fieldset>
</template>
