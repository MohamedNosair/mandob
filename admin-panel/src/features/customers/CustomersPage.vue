<script setup lang="ts">
import { computed, ref } from 'vue'
import CustomerForm from './CustomerForm.vue'
import { useCustomers } from './useCustomers'
import { apiGet } from '@/services/apiClient'
import type { Area, Customer } from '@/services/records'
import AppIcon from '@/shared/components/AppIcon.vue'
import LoadState from '@/shared/components/LoadState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import { useLoad } from '@/shared/composables/useLoad'

const { filters, data, errorKey, isLoading, reload, goTo } = useCustomers()
const { data: areas } = useLoad(() => apiGet<Area[]>('admin/areas'))
const areaNames = computed(() => new Map(areas.value?.map(({ id, name }) => [id, name])))
const isFiltered = computed(() => filters.search !== '' || filters.area_id !== '' || filters.needs_review)
/** Null while adding a new one. */
const edited = ref<Customer | null>()

function onSaved() {
  edited.value = undefined
  void reload()
}
</script>

<template>
  <section>
    <PageHeader :title="$t('customers.title')">
      <button type="button" class="btn btn-main" @click="edited = null"><AppIcon name="add" />{{ $t('customers.add') }}</button>
    </PageHeader>
    <div class="mb-4 grid gap-3 sm:grid-cols-[1fr_14rem]">
      <input v-model="filters.search" type="search" :aria-label="$t('customers.search')" :placeholder="$t('customers.search')" class="field" />
      <select v-model="filters.area_id" :aria-label="$t('customers.area')" class="field">
        <option value="">{{ $t('customers.allAreas') }}</option>
        <option v-for="area in areas" :key="area.id" :value="String(area.id)">{{ area.name }}</option>
      </select>
      <label class="flex min-h-touch items-center gap-3">
        <input v-model="filters.needs_review" type="checkbox" class="size-5 accent-pine" />{{ $t('customers.onlyReview') }}
      </label>
    </div>
    <LoadState :is-loading="isLoading" :error-key="errorKey" :is-empty="!data?.data.length" :empty="isFiltered ? $t('common.noMatch') : $t('customers.empty')" @retry="reload" />
    <template v-if="data?.data.length">
      <ul class="divide-y divide-line overflow-hidden rounded-2xl bg-paper">
        <li v-for="customer in data.data" :key="customer.id">
          <button type="button" class="flex min-h-16 w-full items-center gap-4 px-5 py-3 text-start hover:bg-canvas/60" @click="edited = customer">
            <span class="min-w-0 flex-1" :class="{ 'text-muted': !customer.is_active }">
              <span dir="auto" class="typed-name block font-semibold">{{ customer.name }}</span>
              <span class="typed-name block text-sm text-muted">
                <bdi>{{ areaNames.get(customer.area_id) }}</bdi><template v-if="customer.phone"> · <bdi dir="ltr">{{ customer.phone }}</bdi></template><template v-if="customer.address"> · <bdi>{{ customer.address }}</bdi></template>
              </span>
            </span>
            <span v-if="customer.needs_review" class="shrink-0 rounded-full bg-wait/10 px-3 py-1 text-sm font-semibold text-wait">{{ $t('customers.needsReview') }}</span>
            <span v-else-if="!customer.is_active" class="shrink-0 text-sm font-semibold text-wait">{{ $t('customers.stopped') }}</span>
          </button>
        </li>
      </ul>
      <nav v-if="data.meta.last_page > 1" :aria-label="$t('common.pages')" class="mt-4 flex items-center justify-between gap-3">
        <button type="button" class="btn btn-plain" :disabled="isLoading || data.meta.current_page === 1" @click="goTo(data.meta.current_page - 1)">{{ $t('common.previous') }}</button>
        <span class="text-muted">{{ $t('common.pageOf', { page: data.meta.current_page, count: data.meta.last_page }) }}</span>
        <button type="button" class="btn btn-plain" :disabled="isLoading || data.meta.current_page === data.meta.last_page" @click="goTo(data.meta.current_page + 1)">{{ $t('common.next') }}</button>
      </nav>
    </template>
    <CustomerForm v-if="edited !== undefined" :customer="edited" :areas="areas ?? []" @close="edited = undefined" @saved="onSaved" />
  </section>
</template>
