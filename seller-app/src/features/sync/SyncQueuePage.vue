<script setup lang="ts">
import { computed } from 'vue'
import { unsentCounts } from './unsentCounts'
import { db } from '@/db'
import AppIcon from '@/shared/components/AppIcon.vue'
import { useLiveQuery } from '@/shared/composables/useLiveQuery'

const counts = useLiveQuery(() => unsentCounts(db), null)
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
  </section>
</template>
