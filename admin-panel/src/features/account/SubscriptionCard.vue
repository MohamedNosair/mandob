<script setup lang="ts">
import { apiGet } from '@/services/apiClient'
import type { Company } from '@/services/records'
import LoadState from '@/shared/components/LoadState.vue'
import RenewalList from '@/shared/components/RenewalList.vue'
import SubscriptionEnd from '@/shared/components/SubscriptionEnd.vue'
import SubscriptionState from '@/shared/components/SubscriptionState.vue'
import { useLoad } from '@/shared/composables/useLoad'

const { data: company, errorKey, isLoading, reload } = useLoad(() => apiGet<Company>('admin/subscription'))
</script>

<template>
  <div class="rounded-2xl bg-paper p-6">
    <div class="flex items-start justify-between gap-4">
      <h2 class="text-lg font-semibold">{{ $t('subscription.title') }}</h2>
      <SubscriptionState v-if="company" :company="company" />
    </div>
    <LoadState :is-loading="isLoading" :error-key="errorKey" :is-empty="false" empty="" @retry="reload" />
    <template v-if="company">
      <p dir="auto" class="typed-name text-muted">{{ company.name }}</p>
      <SubscriptionEnd :company="company" class="mt-3" />
      <p v-if="company.ends_on" class="mt-1 text-sm text-muted">{{ $t('subscription.howToRenew') }}</p>
      <RenewalList :renewals="company.renewals" :title="$t('subscription.payments')" />
    </template>
  </div>
</template>
