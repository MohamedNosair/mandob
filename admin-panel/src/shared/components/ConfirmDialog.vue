<script setup lang="ts">
import AppDialog from './AppDialog.vue'
import { useSubmit } from '@/shared/composables/useSubmit'

const props = defineProps<{ title: string; text: string; confirm: string; isDanger?: boolean; action: () => Promise<unknown> }>()
const emit = defineEmits<{ close: []; done: [] }>()
const { fieldErrors, errorKey, isSubmitting, submit } = useSubmit()

async function run() {
  if (await submit(props.action)) emit('done')
}
</script>

<template>
  <AppDialog :title="title" @close="emit('close')">
    <p class="leading-relaxed">{{ text }}</p>
    <slot />
    <p v-for="[message] in Object.values(fieldErrors)" :key="message" role="alert" class="notice mt-4 bg-danger/10 text-danger">{{ message }}</p>
    <p v-if="errorKey" role="alert" class="notice mt-4 bg-danger/10 text-danger">{{ $t(errorKey) }}</p>
    <div class="mt-6 flex flex-wrap gap-3">
      <button type="button" :class="isDanger ? 'btn btn-danger' : 'btn btn-main'" class="flex-1" :disabled="isSubmitting" @click="run">{{ confirm }}</button>
      <button type="button" class="btn btn-plain flex-1" :disabled="isSubmitting" @click="emit('close')">{{ $t('common.cancel') }}</button>
    </div>
  </AppDialog>
</template>
