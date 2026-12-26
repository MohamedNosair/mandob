<script setup lang="ts">
import { encode } from 'uqr'
import { computed } from 'vue'

const props = defineProps<{ text: string; label: string }>()

const QUIET_ZONE = 2
const code = computed(() => encode(props.text, { border: QUIET_ZONE }))
const path = computed(() => code.value.data.flatMap((row, y) => row.flatMap((isDark, x) => (isDark ? `M${x} ${y}h1v1h-1z` : []))).join(''))
</script>

<template>
  <svg :viewBox="`0 0 ${code.size} ${code.size}`" role="img" :aria-label="label" shape-rendering="crispEdges" class="bg-white text-black">
    <path :d="path" fill="currentColor" />
  </svg>
</template>
