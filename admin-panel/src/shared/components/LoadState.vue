<script setup lang="ts">
/** Stands in for a list that is loading, failed or empty. */
defineProps<{ isLoading: boolean; errorKey: string | null; isEmpty: boolean; empty: string }>()
const emit = defineEmits<{ retry: [] }>()
</script>

<template>
  <div v-if="errorKey" role="alert" class="notice mb-4 flex flex-wrap items-center justify-between gap-3 bg-danger/10 text-danger">
    {{ $t(errorKey) }}
    <button type="button" class="btn btn-plain text-ink" @click="emit('retry')">{{ $t('common.retry') }}</button>
  </div>
  <p v-else-if="isEmpty" role="status" class="rounded-2xl bg-paper px-6 py-10 text-center text-muted">{{ isLoading ? $t('common.loading') : empty }}</p>
</template>
