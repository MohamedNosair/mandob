<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { apiPage } from '@/services/apiClient'
import type { Customer } from '@/services/records'
import LoadState from '@/shared/components/LoadState.vue'
import { useLoad } from '@/shared/composables/useLoad'

const props = defineProps<{ exceptId: number; areaNames: Map<number, string> }>()
const emit = defineEmits<{ pick: [customer: Customer] }>()

const TYPING_PAUSE_MS = 300
const search = ref('')
const { data, errorKey, isLoading, reload } = useLoad(() => apiPage<Customer>(`admin/customers?${new URLSearchParams({ page: '1', search: search.value.trim() })}`))
const others = computed(() => data.value?.data.filter(({ id }) => id !== props.exceptId) ?? [])

let pause: ReturnType<typeof setTimeout> | undefined
watch(search, () => {
  clearTimeout(pause)
  pause = setTimeout(reload, TYPING_PAUSE_MS)
})
</script>

<template>
  <div>
    <input v-model="search" type="search" :aria-label="$t('customers.search')" :placeholder="$t('customers.search')" class="field" />
    <LoadState class="mt-3" :is-loading="isLoading" :error-key="errorKey" :is-empty="!others.length" :empty="$t('common.noMatch')" @retry="reload" />
    <ul v-if="others.length" class="mt-2 divide-y divide-line">
      <li v-for="customer in others" :key="customer.id">
        <button type="button" class="min-h-touch w-full py-3 text-start hover:bg-canvas/60" @click="emit('pick', customer)">
          <span dir="auto" class="typed-name block font-semibold">{{ customer.name }}</span>
          <span class="typed-name block text-sm text-muted">
            <bdi>{{ areaNames.get(customer.area_id) }}</bdi><template v-if="customer.phone"> · <bdi dir="ltr">{{ customer.phone }}</bdi></template><template v-if="customer.address"> · <bdi>{{ customer.address }}</bdi></template>
          </span>
        </button>
      </li>
    </ul>
  </div>
</template>
