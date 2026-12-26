<script setup lang="ts">
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { openDebts } from './debts'
import DueLabel from './DueLabel.vue'
import { db } from '@/db'
import AppIcon from '@/shared/components/AppIcon.vue'
import { useLiveQuery } from '@/shared/composables/useLiveQuery'
import { businessDate, formatMoney } from '@/shared/format'
import { searchable } from '@/shared/search'

const search = ref('')
const debts = useLiveQuery(() => openDebts(db, businessDate()), null)
const total = computed(() => (debts.value ?? []).reduce((sum, debt) => sum + debt.left_minor, 0))
const shown = computed(() => {
  const wanted = searchable(search.value)
  return (debts.value ?? []).filter((debt) => searchable(`${debt.customer_name} ${debt.device_number}`).includes(wanted))
})
</script>

<template>
  <section class="flex flex-col gap-4">
    <h1 class="text-2xl font-semibold">{{ $t('collections.title') }}</h1>
    <p v-if="debts?.length === 0" class="rounded-2xl bg-paper px-5 py-10 text-center text-muted">{{ $t('collections.empty') }}</p>
    <template v-else-if="debts">
      <div class="rounded-2xl bg-paper px-5 py-4">
        <p class="text-muted">{{ $t('collections.total') }}</p>
        <p class="text-3xl font-semibold tabular-nums">{{ formatMoney(total) }}</p>
      </div>
      <label class="flex min-h-14 items-center gap-2 rounded-2xl border-2 border-transparent bg-paper px-4 focus-within:border-pine">
        <AppIcon name="search" class="text-muted" />
        <input v-model="search" type="search" dir="auto" :placeholder="$t('collections.search')" :aria-label="$t('collections.search')" class="min-w-0 flex-1 bg-transparent outline-none" />
      </label>
      <ul v-if="shown.length" class="divide-y divide-line overflow-hidden rounded-2xl bg-paper">
        <li v-for="debt in shown" :key="debt.uuid">
          <RouterLink :to="{ name: 'collect', params: { uuid: debt.uuid } }" class="flex items-start justify-between gap-3 px-5 py-4 active:bg-canvas">
            <span class="min-w-0">
              <span dir="auto" class="typed-name block font-semibold">{{ debt.customer_name }}</span>
              <span class="mt-1 block text-sm"><DueLabel :date="debt.next_due" /></span>
            </span>
            <span class="shrink-0 text-end">
              <span class="block text-lg font-semibold tabular-nums">{{ formatMoney(debt.left_minor) }}</span>
              <bdi class="text-sm text-muted">{{ debt.device_number }}</bdi>
            </span>
          </RouterLink>
        </li>
      </ul>
      <p v-else class="px-2 py-6 text-center text-muted">{{ $t('collections.noMatch') }}</p>
    </template>
  </section>
</template>
