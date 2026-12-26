<script setup lang="ts">
import { ref } from 'vue'
import AppIcon from './AppIcon.vue'
import FormField from './FormField.vue'

defineProps<{ label: string; autocomplete: 'current-password' | 'new-password'; hint?: string; error?: string }>()
const password = defineModel<string>({ required: true })
const isVisible = ref(false)
</script>

<template>
  <FormField v-slot="field" :label="label" :hint="hint" :error="error">
    <div class="relative" dir="ltr">
      <input v-bind="field" v-model="password" :type="isVisible ? 'text' : 'password'" :autocomplete="autocomplete" class="field pe-14" />
      <button
        type="button"
        class="absolute inset-y-0 end-0 grid w-touch place-items-center text-muted"
        :aria-label="isVisible ? $t('password.hide') : $t('password.show')"
        :aria-pressed="isVisible"
        @click="isVisible = !isVisible"
      >
        <AppIcon :name="isVisible ? 'eyeOff' : 'eye'" />
      </button>
    </div>
  </FormField>
</template>
