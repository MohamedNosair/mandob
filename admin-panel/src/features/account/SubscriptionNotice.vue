<script setup lang="ts">
import { computed } from 'vue'
import { apiGet } from '@/services/apiClient'
import type { Company } from '@/services/records'
import { useLoad } from '@/shared/composables/useLoad'
import { stateOf } from '@/shared/subscription'

/** Only the last days are worth a word on every page. When it fails to load, the account page is the one to say so. */
const { data: company } = useLoad(() => apiGet<Company>('admin/subscription'))
const daysLeft = computed(() => (company.value && stateOf(company.value) === 'soon' ? company.value.days_left : null))
</script>

<template>
  <p v-if="daysLeft !== null" role="status" class="notice mb-4 bg-wait/10 text-wait">{{ $t('subscription.endsSoon') }} {{ $t('platform.daysLeft', daysLeft) }} <span class="font-normal">{{ $t('subscription.howToRenew') }}</span></p>
</template>
