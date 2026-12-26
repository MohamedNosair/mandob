<script setup lang="ts">
import { computed, onUnmounted, ref, watch } from 'vue'
import { nextDeviceNumber } from '../createInvoice'
import { needsPhotos } from '../draft'
import { useDraftStore } from './draftStore'
import { db } from '@/db'
import type { PhotoType } from '@/db/types'
import { useSessionStore } from '@/features/auth/sessionStore'
import { compressInWorker } from '@/services/photoWorker'
import AppIcon from '@/shared/components/AppIcon.vue'
import { useLiveQuery } from '@/shared/composables/useLiveQuery'

const { type } = defineProps<{ type: PhotoType }>()

const store = useDraftStore()
const session = useSessionStore()
const isWorking = ref(false)
const hasFailed = ref(false)
const previewUrl = ref<string | null>(null)
const photo = computed(() => store.photos[type])
const number = useLiveQuery(async () => store.draft.correcting?.device_number ?? (await nextDeviceNumber(db, session.session?.invoice_prefix ?? '')), '')

const releasePreview = () => previewUrl.value && URL.revokeObjectURL(previewUrl.value)
watch(
  photo,
  (current) => {
    releasePreview()
    previewUrl.value = current ? URL.createObjectURL(current.blob) : null
  },
  { immediate: true },
)
onUnmounted(releasePreview)

async function take(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file) return
  isWorking.value = true
  hasFailed.value = false

  try {
    await store.setPhoto(type, await compressInWorker(file))
  } catch (error) {
    console.error('The photo could not be prepared', error)
    hasFailed.value = true
  } finally {
    isWorking.value = false
    input.value = ''
  }
}
</script>

<template>
  <div class="flex flex-col gap-5">
    <div v-if="type === 'paper_invoice'" class="rounded-2xl border-2 border-dashed border-pine/40 bg-paper px-5 py-4 text-center">
      <p class="text-muted">{{ $t('newInvoice.writeNumber') }}</p>
      <p dir="ltr" class="mt-1 text-3xl font-semibold tracking-wide tabular-nums">{{ number }}</p>
    </div>
    <p v-else class="text-muted">{{ $t('newInvoice.placeHint') }}</p>

    <p v-if="!needsPhotos(store.draft)" class="text-muted">{{ $t('newInvoice.photoOptional') }}</p>

    <img v-if="previewUrl" :src="previewUrl" :alt="$t(`newInvoice.photoAlt.${type}`)" class="max-h-[45dvh] w-full rounded-2xl bg-paper object-contain" />

    <label
      class="flex cursor-pointer items-center justify-center gap-3 rounded-2xl px-5 text-lg font-semibold has-focus-visible:outline-3 has-focus-visible:outline-marigold"
      :class="photo ? 'min-h-14 bg-paper text-pine' : 'min-h-40 flex-col bg-pine text-white'"
    >
      <AppIcon name="camera" :class="photo ? '' : 'size-10!'" />
      <template v-if="isWorking">{{ $t('newInvoice.preparingPhoto') }}</template>
      <template v-else>{{ photo ? $t('newInvoice.retakePhoto') : $t('newInvoice.takePhoto') }}</template>
      <input type="file" accept="image/*" capture="environment" class="sr-only" :disabled="isWorking" @change="take" />
    </label>
    <p v-if="hasFailed" role="alert" class="font-semibold text-danger">{{ $t('newInvoice.photoFailed') }}</p>
  </div>
</template>
