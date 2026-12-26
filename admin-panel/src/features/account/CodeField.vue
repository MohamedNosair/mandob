<script setup lang="ts">
import FormField from '@/shared/components/FormField.vue'

/** The browser may offer the code by itself. A recovery code has letters, so the keyboard is not limited to digits. */
defineProps<{ error?: string }>()
const code = defineModel<string>({ required: true })
</script>

<template>
  <FormField v-slot="field" :label="$t('secondFactor.code')" :hint="$t('secondFactor.codeHint')" :error="error">
    <input v-bind="field" v-model="code" autocomplete="one-time-code" autocapitalize="characters" spellcheck="false" maxlength="20" dir="ltr" class="field text-lg font-semibold tracking-widest" />
  </FormField>
</template>
