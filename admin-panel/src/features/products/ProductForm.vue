<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { apiSend } from '@/services/apiClient'
import type { Product } from '@/services/records'
import ActiveSwitch from '@/shared/components/ActiveSwitch.vue'
import AppDialog from '@/shared/components/AppDialog.vue'
import FormField from '@/shared/components/FormField.vue'
import SubmitRow from '@/shared/components/SubmitRow.vue'
import { useSubmit } from '@/shared/composables/useSubmit'
import { formatQuantity } from '@/shared/format'
import { formatScaled, MILLI_PER_UNIT, MINOR_PER_UNIT, parseScaled } from '@/shared/numbers'

const props = defineProps<{ product: Product | null; /** In the store now; undefined when it was never counted. */ left?: number }>()
const emit = defineEmits<{ close: []; saved: [] }>()

const form = reactive({
  name: props.product?.name ?? '',
  sku: props.product?.sku ?? '',
  price: props.product ? formatScaled(props.product.unit_price_minor, MINOR_PER_UNIT) : '',
  is_active: props.product?.is_active ?? true,
  counted: props.left === undefined ? '' : formatScaled(props.left, MILLI_PER_UNIT),
  arrived: '',
  restockAt: props.product?.restock_at_milli == null ? '' : formatScaled(props.product.restock_at_milli, MILLI_PER_UNIT),
})
const shown = form.counted
/** Kept, so trying again after the count was refused does not add the product twice. */
const savedId = ref(props.product?.id)

/** Null when empty, NaN when it is not a quantity. */
const readQuantity = (text: string): number | null => (text.trim() === '' ? null : (parseScaled(text, MILLI_PER_UNIT) ?? NaN))
const isUnreadable = (text: string) => Number.isNaN(readQuantity(text))
// More was handed out than was counted, so what is shown is below zero and stays readable until it is changed.
const countedMilli = computed(() => (form.counted === shown ? (props.left ?? null) : readQuantity(form.counted)))
const storeMilli = computed(() => (countedMilli.value === null && form.arrived.trim() === '' ? null : (countedMilli.value ?? 0) + (readQuantity(form.arrived) ?? 0)))
const hasUnreadable = computed(() => Number.isNaN(storeMilli.value) || isUnreadable(form.restockAt))
const priceMinor = computed(() => parseScaled(form.price, MINOR_PER_UNIT))
const isPriceUnreadable = ref(false)
const { fieldErrors, errorKey, isSubmitting, submit } = useSubmit()

async function save() {
  isPriceUnreadable.value = form.price.trim() !== '' && priceMinor.value === null
  if (isPriceUnreadable.value || hasUnreadable.value) return
  const body = { name: form.name, sku: form.sku, unit_price_minor: priceMinor.value, is_active: form.is_active, restock_at_milli: readQuantity(form.restockAt) }
  const isSaved = await submit(async () => {
    const { id } = await (savedId.value ? apiSend<Product>('PUT', `admin/products/${savedId.value}`, body) : apiSend<Product>('POST', 'admin/products', body))
    savedId.value = id
    if (storeMilli.value !== null && storeMilli.value !== props.left) {
      await apiSend('PUT', `admin/store/${id}`, { was_milli: props.left ?? null, quantity_milli: storeMilli.value })
    }
  })
  if (isSaved) emit('saved')
}
</script>

<template>
  <AppDialog :title="product ? product.name : $t('products.add')" @close="emit('close')">
    <form class="flex flex-col gap-4" novalidate @submit.prevent="save">
      <FormField v-slot="field" :label="$t('products.name')" :error="fieldErrors.name?.[0]">
        <input v-bind="field" v-model="form.name" dir="auto" maxlength="255" class="field" />
      </FormField>
      <div class="grid gap-4 sm:grid-cols-2">
        <FormField v-slot="field" :label="$t('products.price')" :error="isPriceUnreadable ? $t('errors.number') : fieldErrors.unit_price_minor?.[0]">
          <input v-bind="field" v-model="form.price" inputmode="decimal" dir="ltr" class="field" />
        </FormField>
        <FormField v-slot="field" :label="$t('products.sku')" :error="fieldErrors.sku?.[0]">
          <input v-bind="field" v-model="form.sku" maxlength="64" dir="ltr" class="field" />
        </FormField>
      </div>
      <div class="grid gap-4 sm:grid-cols-2">
        <FormField v-slot="field" :label="$t('products.counted')" :hint="$t('products.countedHint')" :error="isUnreadable(form.counted) && form.counted !== shown ? $t('errors.number') : fieldErrors.quantity_milli?.[0]">
          <input v-bind="field" v-model="form.counted" inputmode="decimal" dir="ltr" autocomplete="off" class="field" />
        </FormField>
        <FormField v-if="left !== undefined" v-slot="field" :label="$t('products.arrived')" :hint="form.arrived && storeMilli !== null && !isUnreadable(form.arrived) ? $t('products.willBe', { quantity: formatQuantity(storeMilli) }) : $t('products.arrivedHint')" :error="isUnreadable(form.arrived) ? $t('errors.number') : undefined">
          <input v-bind="field" v-model="form.arrived" inputmode="decimal" dir="ltr" autocomplete="off" class="field" />
        </FormField>
        <FormField v-slot="field" :label="$t('products.restockAt')" :hint="$t('products.restockAtHint')" :error="isUnreadable(form.restockAt) ? $t('errors.number') : fieldErrors.restock_at_milli?.[0]">
          <input v-bind="field" v-model="form.restockAt" inputmode="decimal" dir="ltr" autocomplete="off" class="field" />
        </FormField>
      </div>
      <p v-if="product" class="text-sm text-muted">{{ $t('products.priceNote') }}</p>
      <ActiveSwitch v-model="form.is_active" :label="$t('products.isActive')" :hint="$t('products.isActiveHint')" />
      <SubmitRow :label="$t('common.save')" :is-submitting="isSubmitting" :error-key="errorKey" />
    </form>
  </AppDialog>
</template>
