<script setup lang="ts">
import { useLanguage } from '@/shared/composables/useLanguage'

const SHORT_NAMES = { ar: 'ع', fr: 'FR' }

const { otherLanguage, switchLanguage } = useLanguage()
</script>

<template>
  <button
    type="button"
    class="grid size-touch place-items-center rounded-full font-semibold text-white ring-1 ring-white/35 active:bg-white/15"
    :lang="otherLanguage"
    :aria-label="$t('language.switchTo')"
    @click="switchLanguage"
  >
    {{ SHORT_NAMES[otherLanguage] }}
  </button>
</template>
