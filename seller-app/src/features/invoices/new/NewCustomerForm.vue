<script setup lang="ts">
import { computed, reactive } from 'vue'
import { areaChoices, type AreaChoice } from '../areaChoices'
import type { DraftCustomer } from '../draft'
import AreaPicker from './AreaPicker.vue'
import { db } from '@/db'
import FormField from '@/shared/components/FormField.vue'
import { useLiveQuery } from '@/shared/composables/useLiveQuery'

const { initialName } = defineProps<{ initialName: string }>()
const emit = defineEmits<{ add: [customer: DraftCustomer]; cancel: [] }>()

const form = reactive({ name: initialName, area: null as AreaChoice | null, address: '', phone: '' })
const areas = useLiveQuery(() => areaChoices(db), [])
const isComplete = computed(() => form.name.trim() !== '' && form.area !== null)

function submit() {
  if (!isComplete.value || form.area === null) return
  const name = form.name.trim()
  const { id, name: areaName } = form.area
  const area = { area_id: id, area_name: id === null ? areaName : null }
  emit('add', { kind: 'new', name, details: { uuid: crypto.randomUUID(), name, ...area, address: form.address.trim() || null, phone: form.phone.trim() || null } })
}
</script>

<template>
  <form class="flex flex-col gap-5" @submit.prevent="submit">
    <p class="text-muted">{{ $t('newInvoice.newCustomerHint') }}</p>
    <FormField v-slot="field" :label="$t('newInvoice.customerName')" on-canvas>
      <input v-bind="field" v-model="form.name" dir="auto" maxlength="255" class="w-full bg-transparent px-4 outline-none" />
    </FormField>
    <AreaPicker v-model="form.area" :areas="areas" />
    <FormField v-slot="field" :label="$t('newInvoice.customerAddress')" on-canvas>
      <textarea v-bind="field" v-model="form.address" dir="auto" rows="2" maxlength="255" :placeholder="$t('newInvoice.addressHint')" class="w-full resize-none bg-transparent px-4 py-3 outline-none" />
    </FormField>
    <FormField v-slot="field" :label="$t('newInvoice.customerPhone')" on-canvas>
      <input v-bind="field" v-model="form.phone" type="tel" dir="ltr" maxlength="30" class="w-full bg-transparent px-4 outline-none" />
    </FormField>
    <div class="flex gap-3">
      <button type="button" class="min-h-14 rounded-2xl px-5 font-semibold text-muted" @click="$emit('cancel')">{{ $t('newInvoice.cancel') }}</button>
      <button type="submit" :disabled="!isComplete" class="min-h-14 flex-1 rounded-2xl bg-pine font-semibold text-white disabled:bg-line disabled:text-muted">{{ $t('newInvoice.useCustomer') }}</button>
    </div>
  </form>
</template>
