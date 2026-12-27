<script setup lang="ts">
import { ref } from 'vue'
import AdminFields from './AdminFields.vue'
import { apiSend } from '@/services/apiClient'
import type { Company } from '@/services/records'
import AppDialog from '@/shared/components/AppDialog.vue'
import SubmitRow from '@/shared/components/SubmitRow.vue'
import { useSubmit } from '@/shared/composables/useSubmit'

const props = defineProps<{ company: Company }>()
const emit = defineEmits<{ close: []; saved: [] }>()
const form = ref({ name: '', phone: '', password: '', may_sell: null })
const { fieldErrors, errorKey, isSubmitting, submit } = useSubmit()

async function save() {
  if (await submit(() => apiSend('POST', `platform/companies/${props.company.id}/admins`, form.value))) emit('saved')
}
</script>

<template>
  <AppDialog :title="$t('platform.addAdminTitle', { name: company.name })" @close="emit('close')">
    <form class="flex flex-col gap-4" novalidate @submit.prevent="save">
      <AdminFields v-model="form" :errors="fieldErrors" />
      <SubmitRow :label="$t('platform.addAdmin')" :is-submitting="isSubmitting" :error-key="errorKey" />
    </form>
  </AppDialog>
</template>
