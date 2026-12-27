<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { stepsOfSale } from '../draft'
import CustomerStep from './CustomerStep.vue'
import { useDraftStore } from './draftStore'
import InvoiceSaved from './InvoiceSaved.vue'
import ItemsStep from './ItemsStep.vue'
import PaymentStep from './PaymentStep.vue'
import PhotoStep from './PhotoStep.vue'
import ReviewStep from './ReviewStep.vue'
import { useSaveInvoice } from './useSaveInvoice'
import AppIcon from '@/shared/components/AppIcon.vue'
import { formatMoney } from '@/shared/format'

const store = useDraftStore()
const router = useRouter()
const { isSaving, savedInvoice, failure, save, startAnother } = useSaveInvoice()
const isReady = ref(false)
const isSkippingPhoto = computed(() => (store.step === 'paper' && !store.photos.paper_invoice) || (store.step === 'place' && !store.photos.place))
const steps = stepsOfSale()
const position = computed(() => steps.indexOf(store.step) + 1)

onMounted(async () => {
  await store.load()
  isReady.value = true
})

async function stopCorrecting() {
  await store.clear()
  await router.replace({ name: 'sync' })
}

function goBack() {
  if (store.step === 'customer') void router.push({ name: 'home' })
  else store.move(-1)
}
</script>

<template>
  <InvoiceSaved v-if="savedInvoice" :invoice="savedInvoice" @another="startAnother" />

  <div v-else class="mx-auto flex min-h-dvh max-w-xl flex-col">
    <header class="sticky top-0 z-10 bg-pine px-3 pb-3 pt-[calc(0.5rem+env(safe-area-inset-top))] text-white">
      <div class="flex items-center gap-2">
        <button type="button" class="grid size-touch place-items-center" :aria-label="$t('newInvoice.back')" :disabled="isSaving" @click="goBack">
          <AppIcon name="back" class="rtl:-scale-x-100" />
        </button>
        <h1 class="flex-1 text-lg font-semibold">{{ $t(`newInvoice.steps.${store.step}`) }}</h1>
        <span class="px-2 text-sm tabular-nums text-white/85">{{ $t('newInvoice.stepOf', { step: position, count: steps.length }) }}</span>
      </div>
      <div class="mt-2 flex gap-1.5 px-2" aria-hidden="true">
        <span v-for="(name, index) in steps" :key="name" class="h-1.5 flex-1 rounded-full" :class="index < position ? 'bg-marigold' : 'bg-white/25'" />
      </div>
    </header>

    <div v-if="store.draft.correcting" class="flex items-center justify-between gap-3 bg-wait/10 px-5 py-2 text-wait">
      <p class="font-semibold">{{ $t('newInvoice.correcting') }} <bdi dir="ltr">{{ store.draft.correcting.device_number }}</bdi></p>
      <button type="button" class="min-h-touch shrink-0 font-semibold underline underline-offset-4" :disabled="isSaving" @click="stopCorrecting">{{ $t('newInvoice.stopCorrecting') }}</button>
    </div>

    <main v-if="isReady" class="flex-1 px-5 py-5">
      <CustomerStep v-if="store.step === 'customer'" />
      <ItemsStep v-else-if="store.step === 'items'" />
      <PaymentStep v-else-if="store.step === 'payment'" />
      <PhotoStep v-else-if="store.step === 'paper'" key="paper" type="paper_invoice" />
      <PhotoStep v-else-if="store.step === 'place'" key="place" type="place" />
      <ReviewStep v-else />
    </main>

    <footer class="sticky bottom-0 z-10 border-t border-line bg-paper px-5 pb-[calc(0.75rem+env(safe-area-inset-bottom))] pt-3">
      <p v-if="failure" role="alert" class="mb-3 font-semibold text-danger">{{ $t(failure.key, { product: failure.product ?? '' }) }}</p>
      <div class="flex items-center gap-4">
        <div v-if="store.total > 0">
          <p class="text-xs text-muted">{{ $t('newInvoice.total') }}</p>
          <p class="text-xl font-semibold tabular-nums">{{ formatMoney(store.total) }}</p>
        </div>
        <button
          type="button"
          class="min-h-14 flex-1 rounded-2xl bg-marigold px-4 text-lg font-semibold active:brightness-95 disabled:bg-line disabled:text-muted"
          :disabled="!store.isCurrentStepComplete || isSaving"
          @click="store.step === 'review' ? save() : store.move(1)"
        >
          <template v-if="isSaving">{{ $t(store.draft.correcting ? 'newInvoice.saving' : 'newInvoice.locating') }}</template>
          <template v-else-if="isSkippingPhoto && store.isCurrentStepComplete">{{ $t('newInvoice.skipPhoto') }}</template>
          <template v-else>{{ store.step === 'review' ? $t('newInvoice.create') : $t('newInvoice.next') }}</template>
        </button>
      </div>
    </footer>
  </div>
</template>
