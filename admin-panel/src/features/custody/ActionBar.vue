<script setup lang="ts">
import { RouterLink, type RouteLocationRaw } from 'vue-router'

defineProps<{ summary: string; action: string; isDisabled: boolean; hasUnreadable: boolean; cancel: RouteLocationRaw }>()
const emit = defineEmits<{ go: [] }>()
</script>

<template>
  <div class="sticky bottom-20 mt-5 rounded-2xl bg-paper p-4 shadow-lg ring-1 ring-line lg:bottom-6">
    <p v-if="hasUnreadable" role="alert" class="mb-3 font-semibold text-danger">{{ $t('errors.number') }}</p>
    <div class="flex items-center gap-3">
      <p class="flex-1 font-semibold">{{ summary }}</p>
      <RouterLink :to="cancel" class="btn btn-plain max-sm:hidden">{{ $t('common.cancel') }}</RouterLink>
      <button type="button" class="btn btn-main" :disabled="isDisabled || hasUnreadable" @click="emit('go')">{{ action }}</button>
    </div>
  </div>
</template>
