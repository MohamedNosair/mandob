<script setup lang="ts">
import { reactive, ref } from 'vue'
import { localToday, nextMonth } from './subscription'
import { apiSend } from '@/services/apiClient'
import type { Company } from '@/services/records'
import AppDialog from '@/shared/components/AppDialog.vue'
import FormField from '@/shared/components/FormField.vue'
import SubmitRow from '@/shared/components/SubmitRow.vue'
import { useSubmit } from '@/shared/composables/useSubmit'
import { formatDay, formatMoney } from '@/shared/format'
import { MINOR_PER_UNIT, parseScaled } from '@/shared/numbers'

const props = defineProps<{ company: Company }>()
const emit = defineEmits<{ close: []; saved: [] }>()
const today = localToday()
const form = reactive({ ends_on: nextMonth(props.company.ends_on, today), amount: '' })
const isAmountUnreadable = ref(false)
const { fieldErrors, errorKey, isSubmitting, submit } = useSubmit()

async function save() {
  const amountMinor = parseScaled(form.amount, MINOR_PER_UNIT)
  isAmountUnreadable.value = form.amount.trim() !== '' && amountMinor === null
  if (isAmountUnreadable.value) return
  const isSaved = await submit(() => apiSend('POST', `platform/companies/${props.company.id}/renewals`, { ends_on: form.ends_on, amount_minor: amountMinor }))
  if (isSaved) emit('saved')
}
</script>

<template>
  <AppDialog :title="$t('platform.renewTitle', { name: company.name })" @close="emit('close')">
    <form class="flex flex-col gap-4" novalidate @submit.prevent="save">
      <FormField v-slot="field" :label="$t('platform.lastDay')" :hint="$t('platform.lastDayHint')" :error="fieldErrors.ends_on?.[0]">
        <input v-bind="field" v-model="form.ends_on" type="date" :min="today" class="field" />
      </FormField>
      <FormField v-slot="field" :label="$t('platform.amount')" :hint="$t('platform.amountHint')" :error="isAmountUnreadable ? $t('errors.number') : fieldErrors.amount_minor?.[0]">
        <input v-bind="field" v-model="form.amount" inputmode="decimal" dir="ltr" autocomplete="off" class="field" />
      </FormField>
      <SubmitRow :label="$t('platform.renew')" :is-submitting="isSubmitting" :error-key="errorKey" />
    </form>
    <template v-if="company.renewals.length">
      <h3 class="mt-6 font-semibold">{{ $t('platform.history') }}</h3>
      <ul class="mt-2 divide-y divide-line text-sm">
        <li v-for="renewal in company.renewals" :key="renewal.id" class="flex justify-between gap-4 py-2">
          {{ $t('platform.paidUntil', { date: formatDay(renewal.ends_on) }) }} <span class="tabular-nums">{{ formatMoney(renewal.amount_minor) }}</span>
        </li>
      </ul>
    </template>
  </AppDialog>
</template>
