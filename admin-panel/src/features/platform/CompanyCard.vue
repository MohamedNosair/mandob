<script setup lang="ts">
import AdminLine from './AdminLine.vue'
import type { Company, CompanyPeople } from '@/services/records'
import AppIcon from '@/shared/components/AppIcon.vue'
import SubscriptionEnd from '@/shared/components/SubscriptionEnd.vue'
import SubscriptionState from '@/shared/components/SubscriptionState.vue'
import { formatDateTime, formatMoney } from '@/shared/format'

defineProps<{ company: Company; people?: CompanyPeople }>()
const emit = defineEmits<{ enter: []; renew: []; addAdmin: []; toggle: []; changed: [] }>()
</script>

<template>
  <article class="overflow-hidden rounded-2xl bg-paper">
    <header class="flex items-center gap-4 px-5 pt-5">
      <span aria-hidden="true" class="grid size-12 shrink-0 place-items-center rounded-xl bg-pine/10 text-xl font-semibold text-pine">{{ [...company.name.trim()][0] }}</span>
      <div class="min-w-0 flex-1">
        <h2 dir="auto" class="typed-name text-lg font-semibold">{{ company.name }}</h2>
        <p class="truncate text-sm text-muted">{{ $t('login.tenantCode') }}: <bdi dir="ltr">{{ company.code }}</bdi></p>
      </div>
      <SubscriptionState :company="company" />
    </header>

    <div class="grid gap-5 px-5 py-5 sm:grid-cols-3">
      <section>
        <h3 class="mb-1 text-sm text-muted">{{ $t('subscription.title') }}</h3>
        <SubscriptionEnd :company="company" />
        <p v-if="company.renewals[0]" class="text-sm text-muted">{{ $t('platform.lastPaid', { amount: formatMoney(company.renewals[0].amount_minor) }) }}</p>
      </section>
      <section class="min-w-0">
        <h3 class="mb-1 text-sm text-muted">{{ $t('platform.admins') }}</h3>
        <AdminLine v-for="admin in people?.admins" :key="admin.id" :company-id="company.id" :admin="admin" @changed="emit('changed')" />
        <p v-if="!people?.admins.length" class="text-wait">{{ $t('platform.noAdmin') }}</p>
      </section>
      <section>
        <h3 class="mb-1 text-sm text-muted">{{ $t('nav.sellers') }}</h3>
        <p class="font-semibold">{{ $t('platform.sellers', people?.sellers_count ?? 0) }}</p>
        <p v-if="people?.last_seen_at" class="text-sm text-muted">{{ $t('platform.lastSeen', { time: formatDateTime(people.last_seen_at) }) }}</p>
      </section>
    </div>

    <footer class="flex flex-wrap items-center gap-x-2 gap-y-2 border-t border-line px-5 py-3">
      <button type="button" class="btn w-full bg-pine text-white hover:bg-pine-deep sm:w-auto" @click="emit('enter')"><AppIcon name="switch" />{{ $t('platform.enter') }}</button>
      <button type="button" class="btn btn-plain w-full sm:w-auto" @click="emit('renew')">{{ $t('platform.renew') }}</button>
      <button type="button" class="text-action" @click="emit('addAdmin')">{{ $t('platform.addAdmin') }}</button>
      <button type="button" class="text-action ms-auto" :class="{ 'text-danger': company.is_active }" @click="emit('toggle')">{{ $t(company.is_active ? 'platform.stop' : 'platform.start') }}</button>
    </footer>
  </article>
</template>
