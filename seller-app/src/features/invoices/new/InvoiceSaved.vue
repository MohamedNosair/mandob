<script setup lang="ts">
import { RouterLink } from 'vue-router'
import type { LocalInvoice } from '@/db/types'
import AppIcon from '@/shared/components/AppIcon.vue'
import { formatMoney } from '@/shared/format'

const { invoice } = defineProps<{ invoice: LocalInvoice }>()
defineEmits<{ another: [] }>()
</script>

<template>
  <main class="mx-auto flex min-h-dvh max-w-xl flex-col justify-between bg-pine px-6 pb-[calc(1.5rem+env(safe-area-inset-bottom))] pt-[calc(4rem+env(safe-area-inset-top))] text-white">
    <div role="status">
      <span class="grid size-16 place-items-center rounded-full bg-marigold text-ink"><AppIcon name="check" class="size-9!" /></span>
      <h1 class="mt-6 text-3xl font-semibold">{{ $t('newInvoice.saved') }}</h1>
      <p class="mt-2 text-white/85">{{ $t('newInvoice.savedHint') }}</p>
      <dl class="mt-8 divide-y divide-white/20 border-y border-white/20">
        <div class="flex justify-between py-4"><dt>{{ $t('newInvoice.number') }}</dt><dd dir="ltr" class="font-semibold tabular-nums">{{ invoice.device_number }}</dd></div>
        <div class="flex justify-between py-4"><dt>{{ $t('newInvoice.total') }}</dt><dd class="font-semibold tabular-nums">{{ formatMoney(invoice.total_minor) }}</dd></div>
        <div class="flex justify-between gap-4 py-4"><dt class="shrink-0">{{ $t('newInvoice.location') }}</dt><dd class="text-end font-semibold">{{ $t(`locationStatus.${invoice.location.status}`) }}</dd></div>
      </dl>
    </div>
    <div class="mt-8 flex flex-col gap-3">
      <button type="button" class="min-h-14 rounded-2xl bg-marigold text-lg font-semibold text-ink" @click="$emit('another')">{{ $t('home.newInvoice') }}</button>
      <RouterLink :to="{ name: 'home' }" class="grid min-h-14 place-items-center rounded-2xl font-semibold ring-1 ring-white/35">{{ $t('newInvoice.done') }}</RouterLink>
    </div>
  </main>
</template>
