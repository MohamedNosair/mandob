<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { apiPage, apiSend } from '@/services/apiClient'
import type { Customer } from '@/services/records'
import AppDialog from '@/shared/components/AppDialog.vue'
import LoadState from '@/shared/components/LoadState.vue'
import SubmitRow from '@/shared/components/SubmitRow.vue'
import { useLoad } from '@/shared/composables/useLoad'
import { useSubmit } from '@/shared/composables/useSubmit'
import { isolated } from '@/shared/format'

const props = defineProps<{ duplicate: Customer; areaNames: Map<number, string> }>()
const emit = defineEmits<{ close: []; merged: [] }>()

const TYPING_PAUSE_MS = 300
const search = ref('')
const kept = ref<Customer | null>(null)
const { data, errorKey: loadErrorKey, isLoading, reload } = useLoad(() => apiPage<Customer>(`admin/customers?${new URLSearchParams({ page: '1', search: search.value.trim() })}`))
const others = computed(() => data.value?.data.filter(({ id }) => id !== props.duplicate.id) ?? [])
const { fieldErrors, errorKey, isSubmitting, submit } = useSubmit()

let pause: ReturnType<typeof setTimeout> | undefined
watch(search, () => {
  clearTimeout(pause)
  pause = setTimeout(reload, TYPING_PAUSE_MS)
})

async function merge() {
  if (await submit(() => apiSend('POST', `admin/customers/${props.duplicate.id}/merge`, { into_id: kept.value?.id }))) emit('merged')
}
</script>

<template>
  <AppDialog :title="$t('customers.mergeTitle', { name: isolated(duplicate.name) })" @close="emit('close')">
    <form v-if="kept" class="flex flex-col gap-4" novalidate @submit.prevent="merge">
      <p class="leading-relaxed">{{ $t('customers.mergeConfirm', { duplicate: isolated(duplicate.name), kept: isolated(kept.name) }) }}</p>
      <p v-if="fieldErrors.into_id" role="alert" class="notice bg-danger/10 text-danger">{{ fieldErrors.into_id[0] }}</p>
      <SubmitRow :label="$t('customers.merge')" :is-submitting="isSubmitting" :error-key="errorKey" />
      <button type="button" class="btn btn-plain" :disabled="isSubmitting" @click="kept = null">{{ $t('customers.chooseAnother') }}</button>
    </form>
    <template v-else>
      <p class="mb-3">{{ $t('customers.mergeHint') }}</p>
      <input v-model="search" type="search" :aria-label="$t('customers.search')" :placeholder="$t('customers.search')" class="field" />
      <LoadState class="mt-3" :is-loading="isLoading" :error-key="loadErrorKey" :is-empty="!others.length" :empty="$t('common.noMatch')" @retry="reload" />
      <ul v-if="others.length" class="mt-2 divide-y divide-line">
        <li v-for="customer in others" :key="customer.id">
          <button type="button" class="min-h-touch w-full py-3 text-start hover:bg-canvas/60" @click="kept = customer">
            <span dir="auto" class="typed-name block font-semibold">{{ customer.name }}</span>
            <span class="typed-name block text-sm text-muted">
              <bdi>{{ areaNames.get(customer.area_id) }}</bdi><template v-if="customer.phone"> · <bdi dir="ltr">{{ customer.phone }}</bdi></template><template v-if="customer.address"> · <bdi>{{ customer.address }}</bdi></template>
            </span>
          </button>
        </li>
      </ul>
    </template>
  </AppDialog>
</template>
