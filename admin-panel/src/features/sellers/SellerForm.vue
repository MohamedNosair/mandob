<script setup lang="ts">
import { reactive } from 'vue'
import { apiSend } from '@/services/apiClient'
import type { Seller } from '@/services/records'
import AppDialog from '@/shared/components/AppDialog.vue'
import FormField from '@/shared/components/FormField.vue'
import PasswordField from '@/shared/components/PasswordField.vue'
import SubmitRow from '@/shared/components/SubmitRow.vue'
import { useSubmit } from '@/shared/composables/useSubmit'

const props = defineProps<{ seller: Seller | null }>()
const emit = defineEmits<{ close: []; saved: [] }>()
const form = reactive({ name: props.seller?.name ?? '', phone: props.seller?.phone ?? '', password: '' })
const { fieldErrors, errorKey, isSubmitting, submit } = useSubmit()

async function save() {
  const { name, phone } = form
  const isSaved = await submit(() => (props.seller ? apiSend('PUT', `admin/sellers/${props.seller.id}`, { name, phone }) : apiSend('POST', 'admin/sellers', form)))
  if (isSaved) emit('saved')
}
</script>

<template>
  <AppDialog :title="seller ? $t('sellers.edit') : $t('sellers.add')" @close="emit('close')">
    <form class="flex flex-col gap-4" novalidate @submit.prevent="save">
      <FormField v-slot="field" :label="$t('sellers.name')" :error="fieldErrors.name?.[0]">
        <input v-bind="field" v-model="form.name" dir="auto" maxlength="255" autocomplete="off" class="field" />
      </FormField>
      <FormField v-slot="field" :label="$t('sellers.phone')" :hint="$t('sellers.phoneHint')" :error="fieldErrors.phone?.[0]">
        <input v-bind="field" v-model="form.phone" type="tel" dir="ltr" autocomplete="off" class="field" />
      </FormField>
      <PasswordField v-if="!seller" v-model="form.password" :label="$t('sellers.password')" :hint="$t('sellers.passwordHint')" :error="fieldErrors.password?.[0]" autocomplete="new-password" />
      <SubmitRow :label="$t('common.save')" :is-submitting="isSubmitting" :error-key="errorKey" />
    </form>
  </AppDialog>
</template>
