<script setup lang="ts">
import { useRoute } from 'vue-router'

const route = useRoute()
</script>

<template>
  <section>
    <h1 class="mb-3 text-2xl font-semibold">{{ $t(`nav.${String(route.name)}`) }}</h1>
    <p class="text-muted">{{ $t('placeholder.comingSoon') }}</p>
  </section>
</template>
