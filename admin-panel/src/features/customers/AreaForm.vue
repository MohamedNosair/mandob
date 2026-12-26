<script setup lang="ts">
import { ref } from 'vue'
import { apiSend } from '@/services/apiClient'
import type { Area } from '@/services/records'
import AppDialog from '@/shared/components/AppDialog.vue'
import FormField from '@/shared/components/FormField.vue'
import SubmitRow from '@/shared/components/SubmitRow.vue'
import { useSubmit } from '@/shared/composables/useSubmit'

const props = defineProps<{ area: Area | null }>()
const emit = defineEmits<{ close: []; saved: [] }>()
const name = ref(props.area?.name ?? '')
const { fieldErrors, errorKey, isSubmitting, submit } = useSubmit()

async function save() {
  const body = { name: name.value }
  const isSaved = await submit(() => (props.area ? apiSend('PUT', `admin/areas/${props.area.id}`, body) : apiSend('POST', 'admin/areas', body)))
  if (isSaved) emit('saved')
}
</script>

<template>
  <AppDialog :title="area ? area.name : $t('areas.add')" @close="emit('close')">
    <form class="flex flex-col gap-4" novalidate @submit.prevent="save">
      <FormField v-slot="field" :label="$t('areas.name')" :error="fieldErrors.name?.[0]">
        <input v-bind="field" v-model="name" dir="auto" maxlength="255" class="field" />
      </FormField>
      <SubmitRow :label="$t('common.save')" :is-submitting="isSubmitting" :error-key="errorKey" />
    </form>
  </AppDialog>
</template>
