<script setup lang="ts">
import { onMounted, useId, useTemplateRef } from 'vue'
import AppIcon from './AppIcon.vue'

/** Shown for as long as it is rendered. The browser keeps the focus inside and closes it on Escape. */
defineProps<{ title: string }>()
const emit = defineEmits<{ close: [] }>()

const id = useId()
const dialog = useTemplateRef('dialog')
onMounted(() => dialog.value?.showModal())
</script>

<template>
  <dialog
    ref="dialog"
    :aria-labelledby="id"
    class="m-0 mt-auto max-h-[92dvh] w-full max-w-none overflow-y-auto rounded-t-3xl bg-paper p-0 text-ink backdrop:bg-ink/50 sm:m-auto sm:max-w-lg sm:rounded-3xl"
    @close="emit('close')"
  >
    <header class="sticky top-0 z-10 flex items-center justify-between gap-3 bg-paper pb-2 pe-3 ps-6 pt-4">
      <h2 :id="id" dir="auto" class="min-w-0 text-xl font-semibold">{{ title }}</h2>
      <button type="button" class="grid size-touch shrink-0 place-items-center rounded-full text-muted hover:bg-canvas" :aria-label="$t('common.close')" @click="emit('close')">
        <AppIcon name="close" />
      </button>
    </header>
    <div class="px-6 pb-[calc(1.5rem+env(safe-area-inset-bottom))] pt-2">
      <slot />
    </div>
  </dialog>
</template>
