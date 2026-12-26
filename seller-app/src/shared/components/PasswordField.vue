<script setup lang="ts">
import { ref } from 'vue'
import AppIcon from './AppIcon.vue'
import FormField from './FormField.vue'

defineProps<{ label: string; autocomplete: 'current-password' | 'new-password'; error?: string; onCanvas?: boolean }>()
const password = defineModel<string>({ required: true })
const isVisible = ref(false)
</script>

<template>
  <FormField v-slot="field" :label="label" :error="error" :on-canvas="onCanvas">
    <input v-bind="field" v-model="password" :type="isVisible ? 'text' : 'password'" :autocomplete="autocomplete" dir="ltr" class="min-w-0 flex-1 bg-transparent px-4 outline-none" />
    <button
      type="button"
      class="grid w-14 place-items-center text-muted"
      :aria-label="isVisible ? $t('login.hidePassword') : $t('login.showPassword')"
      :aria-pressed="isVisible"
      @click="isVisible = !isVisible"
    >
      <AppIcon :name="isVisible ? 'eyeOff' : 'eye'" />
    </button>
  </FormField>
</template>
