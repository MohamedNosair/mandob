<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { isPaymentComplete } from '../draft'
import { addMonths, splitInstallments } from '../invoiceMath'
import { useDraftStore } from './draftStore'
import FormField from '@/shared/components/FormField.vue'
import { businessDate, formatMoney } from '@/shared/format'
import { formatScaled, MINOR_PER_UNIT, parseScaled } from '@/shared/numbers'

const COUNTS = [2, 3, 4, 6, 9, 12]
const store = useDraftStore()
const count = ref(store.draft.installments.length || 3)
const downPayment = ref(formatScaled(store.draft.down_payment_minor, MINOR_PER_UNIT))
const downPaymentMinor = computed(() => parseScaled(downPayment.value || '0', MINOR_PER_UNIT))
const isDownPaymentValid = computed(() => downPaymentMinor.value !== null && downPaymentMinor.value < store.total)

function rebuild() {
  if (downPaymentMinor.value === null || !isDownPaymentValid.value) {
    store.draft.installments = []
    return
  }
  store.draft.down_payment_minor = downPaymentMinor.value
  store.draft.installments = splitInstallments(store.total - downPaymentMinor.value, count.value, addMonths(new Date(), 1))
}

onMounted(() => {
  if (!isPaymentComplete(store.draft)) rebuild()
})
</script>

<template>
  <section class="flex flex-col gap-5">
    <FormField v-slot="field" :label="$t('newInvoice.downPayment')" :error="isDownPaymentValid ? undefined : $t('newInvoice.downPaymentTooBig')" on-canvas>
      <input v-bind="field" v-model="downPayment" inputmode="decimal" dir="ltr" class="w-full bg-transparent px-4 text-lg font-semibold tabular-nums outline-none" @input="rebuild" />
    </FormField>
    <div>
      <p id="installment-count" class="mb-1.5 font-semibold">{{ $t('newInvoice.installmentCount') }}</p>
      <div class="grid grid-cols-3 gap-2 min-[360px]:grid-cols-6" role="group" aria-labelledby="installment-count">
        <button
          v-for="option in COUNTS"
          :key="option"
          type="button"
          class="min-h-touch min-w-0 rounded-xl text-lg font-semibold tabular-nums"
          :class="option === count ? 'bg-pine text-white' : 'bg-paper'"
          :aria-pressed="option === count"
          @click="((count = option), rebuild())"
        >
          {{ option }}
        </button>
      </div>
    </div>
    <ol class="divide-y divide-line overflow-hidden rounded-2xl bg-paper">
      <li v-for="(installment, index) in store.draft.installments" :key="index" class="flex items-center gap-3 px-4 py-2">
        <span class="w-6 font-semibold text-muted tabular-nums">{{ index + 1 }}</span>
        <input v-model="installment.due_date" type="date" :min="businessDate()" :aria-label="$t('newInvoice.dueDate', { number: index + 1 })" class="min-h-touch min-w-0 flex-1 rounded-xl bg-canvas px-3" />
        <span class="font-semibold tabular-nums">{{ formatMoney(installment.amount_minor) }}</span>
      </li>
    </ol>
  </section>
</template>
