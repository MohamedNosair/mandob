<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'
import { refusedItems, sendAgain, type RefusedItem } from './refusedItems'
import SyncPanel from './SyncPanel.vue'
import { useSyncStore } from './syncStore'
import { unsentCounts } from './unsentCounts'
import { db } from '@/db'
import { useDraftStore } from '@/features/invoices/new/draftStore'
import AppIcon from '@/shared/components/AppIcon.vue'
import { useLiveQuery } from '@/shared/composables/useLiveQuery'
import { hasInvoicePhotos } from '@/shared/features'
import { formatDateTime, formatMoney, formatQuantity } from '@/shared/format'

const counts = useLiveQuery(() => unsentCounts(db), null)
const refused = useLiveQuery(() => refusedItems(db), [])
const isEverythingSent = computed(() => counts.value !== null && Object.values(counts.value).every((count) => count === 0))

const router = useRouter()
/** The invoice that cannot be opened because another one is being written. */
const blocked = ref<string | null>(null)

async function correct({ uuid }: RefusedItem) {
  const isOpen = await useDraftStore().startCorrection(uuid)
  blocked.value = isOpen ? null : uuid
  if (isOpen) await router.push({ name: 'newInvoice' })
}

async function tryAgain(item: RefusedItem) {
  await sendAgain(db, item)
  await useSyncStore().sync()
}
</script>

<template>
  <section>
    <h1 class="mb-4 text-2xl font-semibold">{{ $t('nav.sync') }}</h1>
    <p v-if="isEverythingSent" class="flex items-center gap-3 rounded-2xl bg-paper px-5 py-6 font-semibold text-ok">
      <AppIcon name="check" />
      {{ $t('sync.allSaved') }}
    </p>
    <div v-else-if="counts" class="rounded-2xl bg-paper px-5 py-5">
      <p class="font-semibold text-wait">{{ $t('sync.waiting') }}</p>
      <dl class="mt-2 divide-y divide-line">
        <template v-for="(count, kind) in counts" :key="kind">
          <div v-if="kind !== 'photos' || hasInvoicePhotos()" class="flex items-center justify-between py-3">
            <dt>{{ $t(`sync.${kind}`) }}</dt>
            <dd class="text-xl font-semibold tabular-nums">{{ count }}</dd>
          </div>
        </template>
      </dl>
    </div>
    <SyncPanel class="mt-4" />
    <template v-if="refused.length">
      <h2 class="mb-3 mt-6 text-lg font-semibold text-danger">{{ $t('sync.failedTitle') }}</h2>
      <ul class="divide-y divide-line overflow-hidden rounded-2xl bg-paper">
        <li v-for="item in refused" :key="item.uuid" class="px-5 py-4">
          <p class="flex justify-between gap-3 font-semibold"><span dir="auto" class="typed-name">{{ item.customer_name }}</span><bdi class="shrink-0">{{ item.device_number }}</bdi></p>
          <p class="mt-1 text-sm text-danger"><span class="font-semibold">{{ $t(`sync.kind.${item.kind}`) }}</span> · {{ item.reason }}</p>
          <div v-if="item.happened_at" class="mt-3 rounded-xl bg-canvas px-4 py-3 text-sm">
            <p class="text-muted">{{ formatDateTime(item.happened_at) }}<template v-if="item.sale"> · {{ $t(`payment.${item.sale.payment_type}`) }}</template></p>
            <ul v-if="item.sale" class="mt-2 divide-y divide-line">
              <li v-for="line in item.sale.items" :key="line.product_id" class="flex justify-between gap-3 py-1.5">
                <span dir="auto" class="typed-name min-w-0">{{ line.product_name }}</span>
                <bdi dir="ltr" class="shrink-0 tabular-nums">{{ formatQuantity(line.quantity_milli) }} × {{ formatMoney(line.unit_price_minor) }}</bdi>
              </li>
            </ul>
            <p class="mt-2 flex justify-between font-semibold">{{ $t('newInvoice.total') }} <span class="tabular-nums">{{ formatMoney(item.amount_minor ?? 0) }}</span></p>
            <p v-if="item.sale?.payment_type === 'installments'" class="mt-1 flex justify-between">{{ $t('newInvoice.downPayment') }} <span class="tabular-nums">{{ formatMoney(item.sale.paid_minor) }}</span></p>
          </div>
          <div class="mt-2 flex flex-wrap items-center gap-x-6">
            <button v-if="item.kind === 'invoice'" type="button" class="min-h-touch rounded-xl bg-pine px-5 font-semibold text-white" @click="correct(item)">{{ $t('sync.correct') }}</button>
            <button type="button" class="min-h-touch font-semibold text-pine underline underline-offset-4" @click="tryAgain(item)">{{ $t('sync.tryAgain') }}</button>
          </div>
          <p v-if="blocked === item.uuid" role="alert" class="mt-2 text-sm font-semibold text-wait">{{ $t('sync.finishDraftFirst') }}</p>
        </li>
      </ul>
    </template>
  </section>
</template>
