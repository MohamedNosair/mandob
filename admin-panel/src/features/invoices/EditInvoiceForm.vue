<script setup lang="ts">
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useInvoiceEdit } from './useInvoiceEdit'
import CustomerSearch from '@/features/customers/CustomerSearch.vue'
import ProductSearch from '@/features/products/ProductSearch.vue'
import { apiSend } from '@/services/apiClient'
import type { Customer, InvoiceDetails, Product } from '@/services/records'
import AppDialog from '@/shared/components/AppDialog.vue'
import AppIcon from '@/shared/components/AppIcon.vue'
import FormField from '@/shared/components/FormField.vue'
import SubmitRow from '@/shared/components/SubmitRow.vue'
import { useSubmit } from '@/shared/composables/useSubmit'
import { formatMoney } from '@/shared/format'

const props = defineProps<{ invoice: InvoiceDetails; products: Product[]; areaNames: Map<number, string> }>()
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()
const { form, isPlan, total, unplanned, hasUnreadable, addProduct, body } = useInvoiceEdit(props.invoice)
const { fieldErrors, errorKey, isSubmitting, submit } = useSubmit()
const picking = ref<'customer' | 'product' | null>(null)

const TYPES = ['cash', 'installments', 'deferred'] as const
const addable = computed(() => props.products.filter(({ id, is_active }) => is_active && !form.lines.some(({ product_id }) => product_id === id)))
const problems = computed(() => Object.entries(fieldErrors.value).flatMap(([field, messages]) => (field === 'reason' ? [] : messages)))

function pickCustomer({ id, name }: Customer) {
  form.customer = { id, name }
  picking.value = null
}

function pickProduct(product: Product) {
  addProduct(product)
  picking.value = null
}

async function save() {
  if (hasUnreadable.value) {
    fieldErrors.value = { items: [t('invoices.edit.unreadable')] }
    return
  }
  if (await submit(() => apiSend('PUT', `admin/invoices/${props.invoice.uuid}`, body()))) emit('saved')
}
</script>

<template>
  <form class="flex max-w-2xl flex-col gap-4" novalidate @submit.prevent="save">
    <div class="flex items-center justify-between gap-4 rounded-2xl bg-paper px-5 py-3">
      <span class="min-w-0"><span class="block text-sm text-muted">{{ $t('invoices.history.customer') }}</span><bdi class="font-semibold">{{ form.customer.name }}</bdi></span>
      <button type="button" class="text-action shrink-0" @click="picking = 'customer'">{{ $t('invoices.edit.changeCustomer') }}</button>
    </div>

    <section class="rounded-2xl bg-paper px-5 py-4">
      <h2 class="font-semibold">{{ $t('invoices.items') }}</h2>
      <ul class="divide-y divide-line">
        <li v-for="(line, index) in form.lines" :key="line.product_id" class="py-3">
          <div class="flex items-center justify-between gap-3">
            <bdi class="min-w-0 font-semibold">{{ line.product_name }}</bdi>
            <button type="button" class="grid size-touch shrink-0 place-items-center text-muted" :aria-label="$t('invoices.edit.remove', { name: line.product_name })" @click="form.lines.splice(index, 1)"><AppIcon name="close" /></button>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <FormField v-slot="field" :label="$t('invoices.edit.quantity')"><input v-bind="field" v-model="line.quantity" inputmode="decimal" dir="ltr" class="field tabular-nums" /></FormField>
            <FormField v-slot="field" :label="$t('invoices.edit.price')"><input v-bind="field" v-model="line.price" inputmode="decimal" dir="ltr" class="field tabular-nums" /></FormField>
          </div>
        </li>
      </ul>
      <button type="button" class="btn btn-plain mt-2 w-full" @click="picking = 'product'">{{ $t('invoices.edit.addProduct') }}</button>
      <p class="mt-4 flex justify-between gap-4 text-lg font-semibold tabular-nums"><span>{{ $t('invoices.total') }}</span><span>{{ formatMoney(total) }}</span></p>
    </section>

    <section class="flex flex-col gap-4 rounded-2xl bg-paper px-5 py-4">
      <FormField v-slot="field" :label="$t('invoices.type')">
        <select v-bind="field" v-model="form.payment_type" class="field"><option v-for="type in TYPES" :key="type" :value="type">{{ $t(`invoices.types.${type}`) }}</option></select>
      </FormField>
      <template v-if="isPlan">
        <FormField v-slot="field" :label="$t('invoices.edit.downPayment')"><input v-bind="field" v-model="form.down_payment" inputmode="decimal" dir="ltr" class="field tabular-nums" /></FormField>
        <div v-for="(installment, index) in form.installments" :key="index" class="flex items-end gap-3">
          <FormField v-slot="field" class="min-w-0 flex-1" :label="$t('invoices.edit.dueDate')"><input v-bind="field" v-model="installment.due_date" type="date" class="field" /></FormField>
          <FormField v-slot="field" class="min-w-0 flex-1" :label="$t('invoices.edit.installment')"><input v-bind="field" v-model="installment.amount" inputmode="decimal" dir="ltr" class="field tabular-nums" /></FormField>
          <button type="button" class="grid size-touch shrink-0 place-items-center text-muted" :aria-label="$t('invoices.edit.removeInstallment', { number: index + 1 })" @click="form.installments.splice(index, 1)"><AppIcon name="close" /></button>
        </div>
        <button type="button" class="btn btn-plain" @click="form.installments.push({ due_date: '', amount: '' })">{{ $t('invoices.edit.addInstallment') }}</button>
        <p v-if="unplanned" role="status" class="font-semibold text-wait">{{ $t(unplanned > 0 ? 'invoices.edit.unplanned' : 'invoices.edit.overplanned', { amount: formatMoney(Math.abs(unplanned)) }) }}</p>
      </template>
    </section>

    <div class="rounded-2xl bg-paper px-5 py-4">
      <FormField v-slot="field" :label="$t('invoices.edit.reason')" :error="fieldErrors.reason?.[0]"><input v-bind="field" v-model="form.reason" dir="auto" maxlength="255" class="field" /></FormField>
      <p class="my-4 text-sm text-muted">{{ $t('invoices.edit.effect') }}</p>
      <ul v-if="problems.length" role="alert" class="notice mb-4 bg-danger/10 text-danger"><li v-for="problem in problems" :key="problem">{{ problem }}</li></ul>
      <SubmitRow :label="$t('invoices.edit.save')" :is-submitting="isSubmitting" :error-key="errorKey" />
    </div>
  </form>
  <AppDialog v-if="picking === 'customer'" :title="$t('invoices.edit.changeCustomer')" @close="picking = null"><CustomerSearch :except-id="form.customer.id" :area-names="areaNames" @pick="pickCustomer" /></AppDialog>
  <AppDialog v-if="picking === 'product'" :title="$t('invoices.edit.addProduct')" @close="picking = null"><ProductSearch :products="addable" @pick="pickProduct" /></AppDialog>
</template>
