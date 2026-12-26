<script setup lang="ts">
import { reactive } from 'vue'
import CodeField from './CodeField.vue'
import { apiSend } from '@/services/apiClient'
import AppDialog from '@/shared/components/AppDialog.vue'
import PasswordField from '@/shared/components/PasswordField.vue'
import SubmitRow from '@/shared/components/SubmitRow.vue'
import { useSubmit } from '@/shared/composables/useSubmit'

const emit = defineEmits<{ close: []; changed: [] }>()
const { fieldErrors, errorKey, isSubmitting, submit } = useSubmit()
const form = reactive({ password: '', code: '' })

async function stop() {
  if (!(await submit(() => apiSend('POST', 'admin/second-factor/removal', { current_password: form.password, code: form.code })))) return
  emit('changed')
  emit('close')
}
</script>

<template>
  <AppDialog :title="$t('secondFactor.offTitle')" @close="emit('close')">
    <form class="flex flex-col gap-4" novalidate @submit.prevent="stop">
      <p class="leading-relaxed">{{ $t('secondFactor.offHint') }}</p>
      <PasswordField v-model="form.password" :label="$t('account.currentPassword')" :error="fieldErrors.current_password?.[0]" autocomplete="current-password" />
      <CodeField v-model="form.code" :error="fieldErrors.code?.[0]" />
      <SubmitRow :label="$t('secondFactor.turnOff')" :is-submitting="isSubmitting" :error-key="errorKey" />
    </form>
  </AppDialog>
</template>
