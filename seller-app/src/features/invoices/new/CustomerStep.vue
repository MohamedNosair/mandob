<script setup lang="ts">
import { ref, watch } from 'vue'
import type { DraftCustomer } from '../draft'
import { findCustomers } from '../findCustomers'
import { useDraftStore } from './draftStore'
import NewCustomerForm from './NewCustomerForm.vue'
import { db } from '@/db'
import AppIcon from '@/shared/components/AppIcon.vue'

const store = useDraftStore()
const search = ref('')
const isAdding = ref(false)
const customers = ref<DraftCustomer[]>([])

watch(search, async (text) => (customers.value = await findCustomers(db, text)), { immediate: true })

const isChosen = (customer: DraftCustomer) => JSON.stringify(customer) === JSON.stringify(store.draft.customer)
const keyOf = (customer: DraftCustomer) => (customer.kind === 'known' ? customer.id : customer.details.uuid)

function choose(customer: DraftCustomer) {
  store.draft.customer = customer
  isAdding.value = false
  store.move(1)
}
</script>

<template>
  <NewCustomerForm v-if="isAdding" :initial-name="search" @cancel="isAdding = false" @add="choose" />
  <div v-else class="flex flex-col gap-4">
    <label class="flex min-h-14 items-center gap-2 rounded-2xl border-2 border-transparent bg-paper px-4 focus-within:border-pine">
      <AppIcon name="search" class="text-muted" />
      <input v-model="search" type="search" dir="auto" :placeholder="$t('newInvoice.searchCustomer')" :aria-label="$t('newInvoice.searchCustomer')" class="min-w-0 flex-1 bg-transparent outline-none" />
    </label>
    <button type="button" class="flex min-h-14 items-center gap-3 rounded-2xl border-2 border-dashed border-pine/40 px-4 font-semibold text-pine" @click="isAdding = true">
      <AppIcon name="newInvoice" />
      {{ $t('newInvoice.addCustomer') }}
    </button>
    <ul v-if="customers.length" class="divide-y divide-line overflow-hidden rounded-2xl bg-paper">
      <li v-for="customer in customers" :key="keyOf(customer)">
        <button type="button" class="flex min-h-14 w-full items-center gap-3 px-5 py-3 text-start active:bg-canvas" :aria-pressed="isChosen(customer)" @click="choose(customer)">
          <span dir="auto" class="typed-name flex-1 font-semibold">{{ customer.name }}</span>
          <span v-if="customer.kind === 'new'" class="rounded-full bg-wait/10 px-2.5 py-1 text-xs font-semibold text-wait">{{ $t('newInvoice.newCustomerTag') }}</span>
          <AppIcon v-if="isChosen(customer)" name="check" class="text-ok" />
        </button>
      </li>
    </ul>
    <p v-else class="px-2 py-6 text-center text-muted">{{ $t('newInvoice.noCustomers') }}</p>
  </div>
</template>
