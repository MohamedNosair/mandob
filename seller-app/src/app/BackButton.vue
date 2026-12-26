<script setup lang="ts">
import { useRoute, useRouter } from 'vue-router'
import AppIcon from '@/shared/components/AppIcon.vue'

const route = useRoute()
const router = useRouter()

/** One step back, or home when the app was opened on this very page. */
function goBack() {
  if (router.options.history.state.back) router.back()
  else void router.push({ name: 'home' })
}
</script>

<template>
  <button v-if="route.name !== 'home'" type="button" class="-mt-2 mb-2 flex min-h-touch items-center gap-2 pe-3 font-semibold text-pine" @click="goBack">
    <AppIcon name="back" class="rtl:-scale-x-100" />{{ $t('newInvoice.back') }}
  </button>
</template>
