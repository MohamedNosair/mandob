<script setup lang="ts">
import { computed } from 'vue'
import type { Company } from '@/services/records'
import { stateOf } from '@/shared/subscription'

const props = defineProps<{ company: Company }>()

const STATE_COLORS = { running: 'bg-ok/10 text-ok', soon: 'bg-wait/10 text-wait', ended: 'bg-danger/10 text-danger', stopped: 'bg-danger/10 text-danger' }
const state = computed(() => stateOf(props.company))
</script>

<template>
  <span class="shrink-0 rounded-full px-3 py-1 text-sm font-semibold" :class="STATE_COLORS[state]">{{ $t(`platform.state.${state}`) }}</span>
</template>
