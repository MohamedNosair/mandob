<script setup lang="ts">
import { reactive } from 'vue'
import { apiSend } from '@/services/apiClient'
import type { Company } from '@/services/records'
import AppDialog from '@/shared/components/AppDialog.vue'
import FormField from '@/shared/components/FormField.vue'
import PasswordField from '@/shared/components/PasswordField.vue'
import SubmitRow from '@/shared/components/SubmitRow.vue'
import { useSubmit } from '@/shared/composables/useSubmit'

const props = defineProps<{ company: Company }>()
const emit = defineEmits<{ close: []; saved: [] }>()
const form = reactive({ name: '', phone: '', password: '' })
const { fieldErrors, errorKey, isSubmitting, submit } = useSubmit()

async function save() {
  if (await submit(() => apiSend('POST', `platform/companies/${props.company.id}/admins`, form))) emit('saved')
}
</script>

<template>
  <AppDialog :title="$t('platform.addAdminTitle', { name: company.name })" @close="emit('close')">
    <form class="flex flex-col gap-4" novalidate @submit.prevent="save">
      <FormField v-slot="field" :label="$t('sellers.name')" :error="fieldErrors.name?.[0]">
        <input v-bind="field" v-model="form.name" dir="auto" maxlength="255" autocomplete="off" class="field" />
      </FormField>
      <FormField v-slot="field" :label="$t('sellers.phone')" :error="fieldErrors.phone?.[0]">
        <input v-bind="field" v-model="form.phone" type="tel" dir="ltr" autocomplete="off" class="field" />
      </FormField>
      <PasswordField v-model="form.password" :label="$t('sellers.password')" :hint="$t('platform.passwordHint')" :error="fieldErrors.password?.[0]" autocomplete="new-password" />
      <SubmitRow :label="$t('platform.addAdmin')" :is-submitting="isSubmitting" :error-key="errorKey" />
    </form>
  </AppDialog>
</template>
