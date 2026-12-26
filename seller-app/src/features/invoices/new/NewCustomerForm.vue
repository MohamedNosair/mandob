<script setup lang="ts">
import { computed, reactive } from 'vue'
import type { DraftCustomer } from '../draft'
import { db } from '@/db'
import FormField from '@/shared/components/FormField.vue'
import { useLiveQuery } from '@/shared/composables/useLiveQuery'

const { initialName } = defineProps<{ initialName: string }>()
const emit = defineEmits<{ add: [customer: DraftCustomer]; cancel: [] }>()

const form = reactive({ name: initialName, areaId: null as number | null, phone: '' })
const areas = useLiveQuery(() => db.areas.orderBy('name').toArray(), [])
const isComplete = computed(() => form.name.trim() !== '' && form.areaId !== null)

function submit() {
  if (!isComplete.value || form.areaId === null) return
  const name = form.name.trim()
  emit('add', { kind: 'new', name, details: { uuid: crypto.randomUUID(), name, area_id: form.areaId, phone: form.phone.trim() || null } })
}
</script>

<template>
  <form class="flex flex-col gap-5" @submit.prevent="submit">
    <p class="text-muted">{{ $t('newInvoice.newCustomerHint') }}</p>
    <FormField v-slot="field" :label="$t('newInvoice.customerName')" on-canvas>
      <input v-bind="field" v-model="form.name" dir="auto" maxlength="255" class="w-full bg-transparent px-4 outline-none" />
    </FormField>
    <FormField v-slot="field" :label="$t('newInvoice.area')" on-canvas>
      <select v-bind="field" v-model="form.areaId" class="me-4 w-full bg-transparent ps-4 outline-none">
        <option :value="null" disabled>{{ $t('newInvoice.chooseArea') }}</option>
        <option v-for="area in areas" :key="area.id" :value="area.id">{{ area.name }}</option>
      </select>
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
