<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import MergeCustomerDialog from './MergeCustomerDialog.vue'
import { apiSend } from '@/services/apiClient'
import type { Area, Customer } from '@/services/records'
import ActiveSwitch from '@/shared/components/ActiveSwitch.vue'
import AppDialog from '@/shared/components/AppDialog.vue'
import FormField from '@/shared/components/FormField.vue'
import SubmitRow from '@/shared/components/SubmitRow.vue'
import { useSubmit } from '@/shared/composables/useSubmit'

const props = defineProps<{ customer: Customer | null; areas: Area[] }>()
const emit = defineEmits<{ close: []; saved: [] }>()

const form = reactive({
  name: props.customer?.name ?? '',
  area_id: props.customer?.area_id ?? null,
  phone: props.customer?.phone ?? '',
  address: props.customer?.address ?? '',
  is_active: props.customer?.is_active ?? true,
})
const isMerging = ref(false)
const areaNames = computed(() => new Map(props.areas.map(({ id, name }) => [id, name])))
const { fieldErrors, errorKey, isSubmitting, submit } = useSubmit()

async function save() {
  const body = { ...form, phone: form.phone || null, address: form.address || null }
  const isSaved = await submit(() => (props.customer ? apiSend('PUT', `admin/customers/${props.customer.id}`, body) : apiSend('POST', 'admin/customers', body)))
  if (isSaved) emit('saved')
}
</script>

<template>
  <MergeCustomerDialog v-if="customer && isMerging" :duplicate="customer" :area-names="areaNames" @close="isMerging = false" @merged="emit('saved')" />
  <AppDialog v-else :title="customer ? customer.name : $t('customers.add')" @close="emit('close')">
    <form class="flex flex-col gap-4" novalidate @submit.prevent="save">
      <p v-if="customer?.needs_review" class="notice bg-wait/10 text-wait">{{ $t('customers.reviewHint') }}</p>
      <FormField v-slot="field" :label="$t('customers.name')" :error="fieldErrors.name?.[0]">
        <input v-bind="field" v-model="form.name" dir="auto" maxlength="255" class="field" />
      </FormField>
      <div class="grid gap-4 sm:grid-cols-2">
        <FormField v-slot="field" :label="$t('customers.area')" :error="fieldErrors.area_id?.[0]">
          <select v-bind="field" v-model="form.area_id" class="field">
            <option :value="null" disabled>{{ $t('customers.chooseArea') }}</option>
            <option v-for="area in areas" :key="area.id" :value="area.id">{{ area.name }}</option>
          </select>
        </FormField>
        <FormField v-slot="field" :label="$t('customers.phone')" :error="fieldErrors.phone?.[0]">
          <input v-bind="field" v-model="form.phone" type="tel" maxlength="30" dir="ltr" class="field" />
        </FormField>
      </div>
      <FormField v-slot="field" :label="$t('customers.address')" :error="fieldErrors.address?.[0]">
        <input v-bind="field" v-model="form.address" dir="auto" maxlength="255" class="field" />
      </FormField>
      <ActiveSwitch v-model="form.is_active" :label="$t('customers.isActive')" :hint="$t('customers.isActiveHint')" />
      <SubmitRow :label="$t('common.save')" :is-submitting="isSubmitting" :error-key="errorKey" />
      <button v-if="customer" type="button" class="text-action self-center" @click="isMerging = true">{{ $t('customers.isDuplicate') }}</button>
    </form>
  </AppDialog>
</template>
