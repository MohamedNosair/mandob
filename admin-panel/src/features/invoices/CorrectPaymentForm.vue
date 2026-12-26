<script setup lang="ts">
import { reactive } from 'vue'
import { useI18n } from 'vue-i18n'
import { apiSend } from '@/services/apiClient'
import type { Payment } from '@/services/records'
import AppDialog from '@/shared/components/AppDialog.vue'
import FormField from '@/shared/components/FormField.vue'
import SubmitRow from '@/shared/components/SubmitRow.vue'
import { useSubmit } from '@/shared/composables/useSubmit'
import { formatMoney, isolated } from '@/shared/format'
import { MINOR_PER_UNIT, parseScaled } from '@/shared/numbers'

const props = defineProps<{ invoiceUuid: string; payment: Payment }>()
const emit = defineEmits<{ close: []; saved: [] }>()
const { t } = useI18n()
const { fieldErrors, errorKey, isSubmitting, submit } = useSubmit()
const form = reactive({ amount: '', reason: '' })

async function save() {
  const amount_minor = parseScaled(form.amount, MINOR_PER_UNIT)
  if (amount_minor === null) {
    fieldErrors.value = { amount_minor: [t('errors.number')] }
    return
  }
  const body = { was_minor: props.payment.amount_minor, amount_minor, reason: form.reason }
  if (await submit(() => apiSend('POST', `admin/invoices/${props.invoiceUuid}/payments/${props.payment.uuid}/corrections`, body))) emit('saved')
}
</script>

<template>
  <AppDialog :title="$t('invoices.correctPayment')" @close="emit('close')">
    <form class="flex flex-col gap-4" novalidate @submit.prevent="save">
      <p class="flex justify-between gap-4">
        <span>{{ $t('invoices.recordedBy', { name: isolated(payment.collector_name) }) }}</span>
        <span class="text-lg font-semibold tabular-nums">{{ formatMoney(payment.amount_minor) }}</span>
      </p>
      <FormField v-slot="field" :label="$t('invoices.rightAmount')" :hint="$t('invoices.rightAmountHint')" :error="fieldErrors.amount_minor?.[0]">
        <input v-bind="field" v-model="form.amount" inputmode="decimal" dir="ltr" class="field text-lg font-semibold" />
      </FormField>
      <FormField v-slot="field" :label="$t('invoices.correctionReason')" :error="fieldErrors.reason?.[0]">
        <input v-bind="field" v-model="form.reason" dir="auto" maxlength="255" class="field" />
      </FormField>
      <p class="text-sm text-muted">{{ $t('invoices.correctionHint') }}</p>
      <SubmitRow :label="$t('invoices.saveCorrection')" :is-submitting="isSubmitting" :error-key="errorKey" />
    </form>
  </AppDialog>
</template>
