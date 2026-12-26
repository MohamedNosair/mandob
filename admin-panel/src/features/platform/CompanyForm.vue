<script setup lang="ts">
import { reactive } from 'vue'
import { localToday, nextMonth } from './subscription'
import { apiSend } from '@/services/apiClient'
import type { Company } from '@/services/records'
import AppDialog from '@/shared/components/AppDialog.vue'
import FormField from '@/shared/components/FormField.vue'
import SubmitRow from '@/shared/components/SubmitRow.vue'
import { useSubmit } from '@/shared/composables/useSubmit'

const emit = defineEmits<{ close: []; saved: [company: Company] }>()
const today = localToday()
const form = reactive({ name: '', code: '', ends_on: nextMonth(null, today) })
const { fieldErrors, errorKey, isSubmitting, submit } = useSubmit()

const save = () => submit(async () => emit('saved', await apiSend<Company>('POST', 'platform/companies', form)))
</script>

<template>
  <AppDialog :title="$t('platform.add')" @close="emit('close')">
    <form class="flex flex-col gap-4" novalidate @submit.prevent="save">
      <FormField v-slot="field" :label="$t('platform.name')" :error="fieldErrors.name?.[0]">
        <input v-bind="field" v-model="form.name" dir="auto" maxlength="255" autocomplete="off" class="field" />
      </FormField>
      <FormField v-slot="field" :label="$t('login.tenantCode')" :hint="$t('platform.codeHint')" :error="fieldErrors.code?.[0]">
        <input v-bind="field" v-model="form.code" dir="ltr" maxlength="63" autocapitalize="none" autocomplete="off" class="field" />
      </FormField>
      <FormField v-slot="field" :label="$t('platform.lastDay')" :error="fieldErrors.ends_on?.[0]">
        <input v-bind="field" v-model="form.ends_on" type="date" :min="today" class="field" />
      </FormField>
      <SubmitRow :label="$t('common.save')" :is-submitting="isSubmitting" :error-key="errorKey" />
    </form>
  </AppDialog>
</template>
