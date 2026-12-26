<script setup lang="ts">
import { apiGet } from '@/services/apiClient'
import type { Area, Seller } from '@/services/records'
import { useLoad } from '@/shared/composables/useLoad'

/** What both the list and the map can be narrowed by. */
const filters = defineModel<Record<'from' | 'to' | 'seller_id' | 'area_id', string>>({ required: true })
const { data } = useLoad(async () => {
  const [sellers, areas] = await Promise.all([apiGet<Seller[]>('admin/sellers'), apiGet<Area[]>('admin/areas')])
  return { sellers, areas }
})
</script>

<template>
  <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    <label class="min-w-0"><span class="mb-1 block text-sm text-muted">{{ $t('invoices.from') }}</span><input v-model="filters.from" type="date" class="field px-3" /></label>
    <label class="min-w-0"><span class="mb-1 block text-sm text-muted">{{ $t('invoices.to') }}</span><input v-model="filters.to" type="date" class="field px-3" /></label>
    <label class="min-w-0">
      <span class="mb-1 block text-sm text-muted">{{ $t('invoices.seller') }}</span>
      <select v-model="filters.seller_id" class="field px-3">
        <option value="">{{ $t('invoices.allSellers') }}</option>
        <option v-for="{ id, name } in data?.sellers" :key="id" :value="String(id)">{{ name }}</option>
      </select>
    </label>
    <label class="min-w-0">
      <span class="mb-1 block text-sm text-muted">{{ $t('customers.area') }}</span>
      <select v-model="filters.area_id" class="field px-3">
        <option value="">{{ $t('customers.allAreas') }}</option>
        <option v-for="{ id, name } in data?.areas" :key="id" :value="String(id)">{{ name }}</option>
      </select>
    </label>
    <slot />
  </div>
</template>
