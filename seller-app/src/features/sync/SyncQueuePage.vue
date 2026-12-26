<script setup lang="ts">
import { computed } from 'vue'
import SyncPanel from './SyncPanel.vue'
import { unsentCounts } from './unsentCounts'
import { db } from '@/db'
import AppIcon from '@/shared/components/AppIcon.vue'
import { useLiveQuery } from '@/shared/composables/useLiveQuery'

const counts = useLiveQuery(() => unsentCounts(db), null)
const failed = useLiveQuery(() => db.invoices.where({ sync_status: 'failed' }).toArray(), [])
const isEverythingSent = computed(() => counts.value !== null && Object.values(counts.value).every((count) => count === 0))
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
        <div v-for="(count, kind) in counts" :key="kind" class="flex items-center justify-between py-3">
          <dt>{{ $t(`sync.${kind}`) }}</dt>
          <dd class="text-xl font-semibold tabular-nums">{{ count }}</dd>
        </div>
      </dl>
    </div>
    <SyncPanel class="mt-4" />
    <template v-if="failed.length">
      <h2 class="mb-3 mt-6 text-lg font-semibold text-danger">{{ $t('sync.failedTitle') }}</h2>
      <ul class="divide-y divide-line overflow-hidden rounded-2xl bg-paper">
        <li v-for="invoice in failed" :key="invoice.uuid" class="px-5 py-4">
          <p class="flex justify-between gap-3 font-semibold"><span dir="auto" class="typed-name">{{ invoice.customer_name }}</span><bdi class="shrink-0">{{ invoice.device_number }}</bdi></p>
          <p class="mt-1 text-sm text-danger">{{ invoice.last_error }}</p>
          <button type="button" class="mt-2 min-h-touch font-semibold text-pine underline underline-offset-4" @click="db.invoices.update(invoice.uuid, { sync_status: 'pending' })">{{ $t('sync.tryAgain') }}</button>
        </li>
      </ul>
    </template>
  </section>
</template>
