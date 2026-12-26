<script setup lang="ts">
import { ref } from 'vue'
import CustomerSearch from './CustomerSearch.vue'
import { apiSend } from '@/services/apiClient'
import type { Customer } from '@/services/records'
import AppDialog from '@/shared/components/AppDialog.vue'
import SubmitRow from '@/shared/components/SubmitRow.vue'
import { useSubmit } from '@/shared/composables/useSubmit'
import { isolated } from '@/shared/format'

const props = defineProps<{ duplicate: Customer; areaNames: Map<number, string> }>()
const emit = defineEmits<{ close: []; merged: [] }>()

const kept = ref<Customer | null>(null)
const { fieldErrors, errorKey, isSubmitting, submit } = useSubmit()

async function merge() {
  if (await submit(() => apiSend('POST', `admin/customers/${props.duplicate.id}/merge`, { into_id: kept.value?.id }))) emit('merged')
}
</script>

<template>
  <AppDialog :title="$t('customers.mergeTitle', { name: isolated(duplicate.name) })" @close="emit('close')">
    <form v-if="kept" class="flex flex-col gap-4" novalidate @submit.prevent="merge">
      <p class="leading-relaxed">{{ $t('customers.mergeConfirm', { duplicate: isolated(duplicate.name), kept: isolated(kept.name) }) }}</p>
      <p v-if="fieldErrors.into_id" role="alert" class="notice bg-danger/10 text-danger">{{ fieldErrors.into_id[0] }}</p>
      <SubmitRow :label="$t('customers.merge')" :is-submitting="isSubmitting" :error-key="errorKey" />
      <button type="button" class="btn btn-plain" :disabled="isSubmitting" @click="kept = null">{{ $t('customers.chooseAnother') }}</button>
    </form>
    <template v-else>
      <p class="mb-3">{{ $t('customers.mergeHint') }}</p>
      <CustomerSearch :except-id="duplicate.id" :area-names="areaNames" @pick="kept = $event" />
    </template>
  </AppDialog>
</template>
