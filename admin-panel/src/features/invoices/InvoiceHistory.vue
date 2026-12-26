<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { historyOf } from './invoiceHistory'
import type { InvoiceDetails } from '@/services/records'
import { formatDateTime, isolated } from '@/shared/format'

const props = defineProps<{ invoice: InvoiceDetails }>()
const { t, te } = useI18n()

// What was refused may hold a type that does not exist.
const typeName = (type: string) => (te(`invoices.types.${type}`) ? t(`invoices.types.${type}`) : type)
const entries = computed(() => historyOf(props.invoice, typeName))
</script>

<template>
  <section v-if="entries.length" class="mb-4 rounded-2xl bg-paper px-5 py-4">
    <h2 class="font-semibold">{{ $t('invoices.history.title') }}</h2>
    <p v-if="invoice.corrected_at" class="text-sm text-muted">{{ $t('invoices.history.correctedAt', { time: formatDateTime(invoice.corrected_at) }) }}</p>
    <ol class="mt-3 flex flex-col gap-4">
      <li v-for="entry in entries" :key="entry.key">
        <p>
          {{ entry.admin === null ? $t('invoices.history.refused', { time: formatDateTime(entry.at) }) : $t('invoices.history.edited', { admin: isolated(entry.admin), time: formatDateTime(entry.at) }) }}
          <bdi class="font-semibold">{{ entry.why }}</bdi>
        </p>
        <dl v-if="entry.changes.length" class="mt-2 flex flex-col gap-1 text-sm">
          <div v-for="(change, index) in entry.changes" :key="index" class="flex flex-wrap gap-x-2">
            <dt class="text-muted"><bdi>{{ change.labelKey ? $t(change.labelKey) : (change.product ?? $t('invoices.history.unknownProduct')) }}</bdi></dt>
            <dd>
              {{ $t('invoices.history.was') }} <bdi class="font-semibold text-wait">{{ change.was ?? $t('invoices.history.nothing') }}</bdi>
              {{ $t('invoices.history.now') }} <bdi class="font-semibold">{{ change.now ?? $t('invoices.history.nothing') }}</bdi>
            </dd>
          </div>
        </dl>
        <p v-else class="mt-1 text-sm text-muted">{{ $t('invoices.history.same') }}</p>
      </li>
    </ol>
  </section>
</template>
