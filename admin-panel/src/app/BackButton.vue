<script setup lang="ts">
import { useRoute, useRouter } from 'vue-router'
import { homeOf, sectionRoutes } from './router'
import AppIcon from '@/shared/components/AppIcon.vue'

const route = useRoute()
const router = useRouter()

/** One step back. A page opened straight from a link has nothing behind it, so it leads to its section. */
function goBack() {
  if (router.options.history.state.back) return router.back()
  const section = sectionRoutes.find(({ path }) => path !== '/' && route.path.startsWith(`${path}/`))
  void router.push(section ?? homeOf(false))
}
</script>

<template>
  <button v-if="route.name !== homeOf(false).name" type="button" class="-mt-2 mb-2 flex min-h-touch items-center gap-2 pe-3 font-semibold text-pine" @click="goBack">
    <AppIcon name="back" class="rtl:-scale-x-100" />{{ $t('common.back') }}
  </button>
</template>
