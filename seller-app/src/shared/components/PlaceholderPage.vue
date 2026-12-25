<script setup lang="ts">
import { useRoute } from 'vue-router'

const route = useRoute()
</script>

<template>
  <section>
    <h1 class="mb-2 text-xl font-bold">{{ $t(`nav.${String(route.name)}`) }}</h1>
    <p>{{ $t('placeholder.comingSoon') }}</p>
  </section>
</template>
