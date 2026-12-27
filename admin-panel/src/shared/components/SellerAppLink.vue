<script setup lang="ts">
import AppIcon from './AppIcon.vue'

/** For an admin who also sells, with the same number and password (ADR 0009). The two apps keep a login each. */
const url = import.meta.env.VITE_SELLER_APP_URL as string | undefined
</script>

<template>
  <a v-if="url" :href="url"><AppIcon name="switch" class="shrink-0" />{{ $t('nav.sellerApp') }}</a>
</template>
