<script setup lang="ts">
import type { Page } from '@/services/apiClient'

defineProps<{ meta: Page<unknown>['meta']; isLoading: boolean }>()
const emit = defineEmits<{ go: [page: number] }>()
</script>

<template>
  <nav v-if="meta.last_page > 1" :aria-label="$t('common.pages')" class="mt-4 flex items-center justify-between gap-3">
    <button type="button" class="btn btn-plain" :disabled="isLoading || meta.current_page === 1" @click="emit('go', meta.current_page - 1)">{{ $t('common.previous') }}</button>
    <span class="text-muted">{{ $t('common.pageOf', { page: meta.current_page, count: meta.last_page }) }}</span>
    <button type="button" class="btn btn-plain" :disabled="isLoading || meta.current_page === meta.last_page" @click="emit('go', meta.current_page + 1)">{{ $t('common.next') }}</button>
  </nav>
</template>
