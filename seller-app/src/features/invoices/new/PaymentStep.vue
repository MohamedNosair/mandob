<script setup lang="ts">
import { useDraftStore } from './draftStore'
import InstallmentPlan from './InstallmentPlan.vue'
import type { PaymentType } from '@/db/types'
import AppIcon from '@/shared/components/AppIcon.vue'

const TYPES: PaymentType[] = ['cash', 'installments', 'deferred']
const store = useDraftStore()
</script>

<template>
  <div class="flex flex-col gap-5">
    <fieldset class="flex flex-col gap-3">
      <legend class="mb-3 text-muted">{{ $t('newInvoice.howPaid') }}</legend>
      <label
        v-for="type in TYPES"
        :key="type"
        class="flex min-h-16 cursor-pointer items-center gap-3 rounded-2xl border-2 bg-paper px-5 py-3 has-focus-visible:outline-3 has-focus-visible:outline-marigold"
        :class="store.draft.payment_type === type ? 'border-pine' : 'border-transparent'"
      >
        <input v-model="store.draft.payment_type" type="radio" name="payment" :value="type" class="sr-only" />
        <span class="flex-1">
          <span class="block text-lg font-semibold">{{ $t(`payment.${type}`) }}</span>
          <span class="text-sm text-muted">{{ $t(`newInvoice.paymentHint.${type}`) }}</span>
        </span>
        <AppIcon v-if="store.draft.payment_type === type" name="check" class="text-pine" />
      </label>
    </fieldset>
    <InstallmentPlan v-if="store.draft.payment_type === 'installments'" />
  </div>
</template>
