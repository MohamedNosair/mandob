<script setup lang="ts">
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AdminFields from './AdminFields.vue'
import { apiSend } from '@/services/apiClient'
import AppDialog from '@/shared/components/AppDialog.vue'
import FormField from '@/shared/components/FormField.vue'
import SubmitRow from '@/shared/components/SubmitRow.vue'
import { useSubmit } from '@/shared/composables/useSubmit'
import { localToday, nextMonth } from '@/shared/subscription'

/** Two steps, one save: a company is of no use without an admin, so neither is stored alone. */
const emit = defineEmits<{ close: []; saved: [] }>()
const { t } = useI18n()
const today = localToday()
const step = ref<1 | 2>(1)
const company = ref({ name: '', code: '', ends_on: nextMonth(null, today) })
const admin = ref({ name: '', phone: '', password: '', may_sell: null })
const missing = ref<Record<string, string[]>>({})
const { fieldErrors, errorKey, isSubmitting, submit } = useSubmit()
const errors = computed(() => ({ ...fieldErrors.value, ...missing.value }))

const COMPANY_FIELDS = ['name', 'code', 'ends_on'] as const

function goToAdmin() {
  const empty = COMPANY_FIELDS.filter((field) => !company.value[field].trim())
  missing.value = Object.fromEntries(empty.map((field) => [field, [t('errors.required')]]))
  if (!empty.length) step.value = 2
}

async function save() {
  if (await submit(() => apiSend('POST', 'platform/companies', { ...company.value, admin: admin.value }))) return emit('saved')
  if (COMPANY_FIELDS.some((field) => field in fieldErrors.value)) step.value = 1
}
</script>

<template>
  <AppDialog :title="$t('platform.add')" @close="emit('close')">
    <ol class="mb-5 grid grid-cols-2 gap-3">
      <li v-for="(name, index) in ['stepCompany', 'stepAdmin']" :key="name" :aria-current="step === index + 1 ? 'step' : undefined" class="border-t-4 pt-2 text-sm font-semibold" :class="step > index ? 'border-pine text-pine' : 'border-line text-muted'">
        {{ index + 1 }}. {{ $t(`platform.${name}`) }}
      </li>
    </ol>

    <form v-if="step === 1" class="flex flex-col gap-4" novalidate @submit.prevent="goToAdmin">
      <FormField v-slot="field" :label="$t('platform.name')" :error="errors.name?.[0]">
        <input v-bind="field" v-model="company.name" dir="auto" maxlength="255" autocomplete="off" class="field" />
      </FormField>
      <FormField v-slot="field" :label="$t('login.tenantCode')" :hint="$t('platform.codeHint')" :error="errors.code?.[0]">
        <input v-bind="field" v-model="company.code" dir="ltr" maxlength="63" autocapitalize="none" autocomplete="off" class="field" />
      </FormField>
      <FormField v-slot="field" :label="$t('platform.lastDay')" :error="errors.ends_on?.[0]">
        <input v-bind="field" v-model="company.ends_on" type="date" :min="today" class="field" />
      </FormField>
      <button type="submit" class="btn btn-main w-full">{{ $t('platform.toAdmin') }}</button>
    </form>

    <form v-else class="flex flex-col gap-4" novalidate @submit.prevent="save">
      <p class="leading-relaxed text-muted">{{ $t('platform.adminStepHint') }}</p>
      <AdminFields v-model="admin" :errors="fieldErrors" prefix="admin." />
      <SubmitRow :label="$t('platform.saveClient')" :is-submitting="isSubmitting" :error-key="errorKey" />
      <button type="button" class="btn btn-plain w-full" :disabled="isSubmitting" @click="step = 1">{{ $t('common.back') }}</button>
    </form>
  </AppDialog>
</template>
