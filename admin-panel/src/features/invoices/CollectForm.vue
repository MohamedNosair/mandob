<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { apiSend } from '@/services/apiClient'
import type { InvoiceDetails } from '@/services/records'
import AppDialog from '@/shared/components/AppDialog.vue'
import FormField from '@/shared/components/FormField.vue'
import SubmitRow from '@/shared/components/SubmitRow.vue'
import { useSubmit } from '@/shared/composables/useSubmit'
import { formatMoney } from '@/shared/format'
import { formatScaled, MINOR_PER_UNIT, parseScaled } from '@/shared/numbers'

const props = defineProps<{ invoice: InvoiceDetails }>()
const emit = defineEmits<{ close: []; saved: [] }>()
const { t } = useI18n()
const { fieldErrors, errorKey, isSubmitting, submit } = useSubmit()

const amount = ref('')
/** One per form: sending it again after a lost answer does not collect twice. */
const uuid = crypto.randomUUID()

async function save() {
  const amount_minor = parseScaled(amount.value, MINOR_PER_UNIT)
  if (!amount_minor) {
    fieldErrors.value = { amount_minor: [t('errors.number')] }
    return
  }
  if (await submit(() => apiSend('POST', `admin/invoices/${props.invoice.uuid}/payments`, { uuid, amount_minor }))) emit('saved')
}
</script>

<template>
  <AppDialog :title="$t('invoices.collectFrom', { name: invoice.customer_name })" @close="emit('close')">
    <form class="flex flex-col gap-4" novalidate @submit.prevent="save">
      <p class="flex justify-between gap-4 text-lg">{{ $t('invoices.left') }} <span class="font-semibold tabular-nums">{{ formatMoney(invoice.balance_minor) }}</span></p>
      <FormField v-slot="field" :label="$t('invoices.amount')" :error="(fieldErrors.amount_minor ?? fieldErrors.uuid)?.[0]">
        <input v-bind="field" v-model="amount" inputmode="decimal" dir="ltr" class="field text-lg font-semibold" />
      </FormField>
      <button type="button" class="text-action self-start" @click="amount = formatScaled(invoice.balance_minor, MINOR_PER_UNIT)">{{ $t('invoices.wholeAmount') }}</button>
      <p class="text-sm text-muted">{{ $t('invoices.collectHint') }}</p>
      <SubmitRow :label="$t('invoices.collect')" :is-submitting="isSubmitting" :error-key="errorKey" />
    </form>
  </AppDialog>
</template>
