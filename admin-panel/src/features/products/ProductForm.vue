<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { apiSend } from '@/services/apiClient'
import type { Product } from '@/services/records'
import ActiveSwitch from '@/shared/components/ActiveSwitch.vue'
import AppDialog from '@/shared/components/AppDialog.vue'
import FormField from '@/shared/components/FormField.vue'
import SubmitRow from '@/shared/components/SubmitRow.vue'
import { useSubmit } from '@/shared/composables/useSubmit'
import { formatScaled, MINOR_PER_UNIT, parseScaled } from '@/shared/numbers'

const props = defineProps<{ product: Product | null }>()
const emit = defineEmits<{ close: []; saved: [] }>()

const form = reactive({
  name: props.product?.name ?? '',
  sku: props.product?.sku ?? '',
  price: props.product ? formatScaled(props.product.unit_price_minor, MINOR_PER_UNIT) : '',
  is_active: props.product?.is_active ?? true,
})
const priceMinor = computed(() => parseScaled(form.price, MINOR_PER_UNIT))
const isPriceUnreadable = ref(false)
const { fieldErrors, errorKey, isSubmitting, submit } = useSubmit()

async function save() {
  isPriceUnreadable.value = form.price.trim() !== '' && priceMinor.value === null
  if (isPriceUnreadable.value) return
  const body = { name: form.name, sku: form.sku, unit_price_minor: priceMinor.value, is_active: form.is_active }
  const isSaved = await submit(() => (props.product ? apiSend('PUT', `admin/products/${props.product.id}`, body) : apiSend('POST', 'admin/products', body)))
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
      <p v-if="product" class="text-sm text-muted">{{ $t('products.priceNote') }}</p>
      <ActiveSwitch v-model="form.is_active" :label="$t('products.isActive')" :hint="$t('products.isActiveHint')" />
      <SubmitRow :label="$t('common.save')" :is-submitting="isSubmitting" :error-key="errorKey" />
    </form>
  </AppDialog>
</template>
