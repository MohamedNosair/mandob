<script setup lang="ts">
import { ref } from 'vue'
import { apiSend } from '@/services/apiClient'
import type { Seller } from '@/services/records'
import AppDialog from '@/shared/components/AppDialog.vue'
import PasswordField from '@/shared/components/PasswordField.vue'
import SubmitRow from '@/shared/components/SubmitRow.vue'
import { useSubmit } from '@/shared/composables/useSubmit'

const props = defineProps<{ seller: Seller }>()
const emit = defineEmits<{ close: []; saved: [] }>()
const password = ref('')
const { fieldErrors, errorKey, isSubmitting, submit } = useSubmit()

async function save() {
  if (await submit(() => apiSend('PUT', `admin/sellers/${props.seller.id}/password`, { password: password.value }))) emit('saved')
}
</script>

<template>
  <AppDialog :title="$t('sellers.resetTitle', { name: seller.name })" @close="emit('close')">
    <form class="flex flex-col gap-4" novalidate @submit.prevent="save">
      <p class="leading-relaxed">{{ $t('sellers.resetHint') }}</p>
      <PasswordField v-model="password" :label="$t('sellers.newPassword')" :hint="$t('sellers.passwordHint')" :error="fieldErrors.password?.[0]" autocomplete="new-password" />
      <SubmitRow :label="$t('sellers.reset')" :is-submitting="isSubmitting" :error-key="errorKey" />
    </form>
  </AppDialog>
</template>
