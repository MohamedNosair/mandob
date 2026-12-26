<script setup lang="ts">
import { RouterLink } from 'vue-router'
import type { Phone, Seller } from '@/services/records'
import { formatDateTime } from '@/shared/format'

defineProps<{ seller: Seller }>()
const emit = defineEmits<{ edit: []; reset: []; toggle: []; move: []; revoke: [phone: Phone] }>()
</script>

<template>
  <article class="rounded-2xl bg-paper px-5 py-4">
    <div class="flex items-start justify-between gap-4">
      <div class="min-w-0" :class="{ 'text-muted': !seller.is_active }">
        <h2 dir="auto" class="typed-name text-lg font-semibold">{{ seller.name }}</h2>
        <p class="text-muted"><bdi dir="ltr">{{ seller.phone }}</bdi></p>
      </div>
      <span v-if="seller.is_admin" class="shrink-0 rounded-full bg-ok/10 px-3 py-1 text-sm font-semibold text-ok">{{ $t('sellers.isAdmin') }}</span>
      <span v-if="!seller.is_active" class="shrink-0 rounded-full bg-wait/10 px-3 py-1 text-sm font-semibold text-wait">{{ $t('sellers.stopped') }}</span>
    </div>

    <ul v-if="seller.devices.length" class="mt-3 divide-y divide-line border-y border-line">
      <li v-for="phone in seller.devices" :key="phone.id" class="flex min-h-touch items-center justify-between gap-3">
        <span :class="{ 'text-muted': phone.is_revoked }">
          {{ $t('sellers.device') }} <bdi class="font-semibold">{{ phone.invoice_prefix }}</bdi>
          <span v-if="phone.last_seen_at" class="block text-sm text-muted">{{ $t('sellers.lastSeen', { time: formatDateTime(phone.last_seen_at) }) }}</span>
        </span>
        <span v-if="phone.is_revoked" class="text-sm text-muted">{{ $t('sellers.revoked') }}</span>
        <button v-else type="button" class="text-action text-danger" @click="emit('revoke', phone)">{{ $t('sellers.revoke') }}</button>
      </li>
    </ul>
    <p v-else class="mt-2 text-sm text-muted">{{ $t('sellers.noDevice') }}</p>

    <div class="-mx-2 mt-1 flex flex-wrap gap-x-3">
      <button v-if="!seller.is_admin" type="button" class="text-action" @click="emit('edit')">{{ $t('sellers.edit') }}</button>
      <button v-if="seller.is_active && !seller.is_admin" type="button" class="text-action" @click="emit('reset')">{{ $t('sellers.reset') }}</button>
      <RouterLink :to="{ name: 'sellerCustodies', params: { id: seller.id } }" class="text-action">{{ $t('custody.history') }}</RouterLink>
      <button type="button" class="text-action" @click="emit('move')">{{ $t('sellers.move') }}</button>
      <button v-if="!seller.is_admin" type="button" class="text-action" :class="{ 'text-danger': seller.is_active }" @click="emit('toggle')">{{ seller.is_active ? $t('sellers.stop') : $t('sellers.start') }}</button>
    </div>
  </article>
</template>
