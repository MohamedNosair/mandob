<script setup lang="ts">
import LogOutButton from '@/features/auth/LogOutButton.vue'

/** On every page: nobody should forget whose data is being changed. */
defineProps<{ name: string }>()
</script>

<template>
  <div role="status" class="notice mb-4 flex flex-wrap items-center justify-between gap-x-4 gap-y-2 bg-wait/10 text-wait">
    <p>{{ $t('platform.entered') }} <bdi class="typed-name">{{ name }}</bdi>. <span class="font-normal">{{ $t('platform.enteredHint') }}</span></p>
    <LogOutButton class="flex min-h-touch items-center gap-2 underline" />
  </div>
</template>
