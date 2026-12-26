<script setup lang="ts">
defineProps<{ label: string; isSubmitting: boolean; errorKey: string | null }>()
</script>

<template>
  <div>
    <p v-if="errorKey" role="alert" class="notice mb-4 bg-danger/10 text-danger">{{ $t(errorKey) }}</p>
    <button type="submit" class="btn btn-main w-full" :disabled="isSubmitting">{{ isSubmitting ? $t('common.saving') : label }}</button>
  </div>
</template>
