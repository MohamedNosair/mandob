<script setup lang="ts">
import { dayStock } from './dayStock'
import { db } from '@/db'
import { useLiveQuery } from '@/shared/composables/useLiveQuery'
import { formatDate, formatQuantity } from '@/shared/format'

/** Undefined while reading. */
const stock = useLiveQuery(() => dayStock(db), undefined)
</script>

<template>
  <section>
    <h1 class="text-2xl font-semibold">{{ $t('stock.title') }}</h1>
    <p v-if="stock" class="mt-1 text-muted">{{ $t('stock.of', { date: formatDate(stock.business_date) }) }}</p>
    <p v-if="stock === null" class="mt-4 rounded-2xl bg-paper px-5 py-10 text-center text-muted">{{ $t('newInvoice.noStock') }}</p>
    <div v-else-if="stock" class="mt-4 rounded-2xl bg-paper px-5 py-4">
      <table class="w-full tabular-nums">
        <thead class="text-sm text-muted">
          <tr>
            <th scope="col" class="pb-2 text-start font-normal">{{ $t('stock.product') }}</th>
            <th v-for="column in ['assigned', 'sold', 'left']" :key="column" scope="col" class="w-14 pb-2 text-end font-normal">{{ $t(`stock.${column}`) }}</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-line border-t border-line">
          <tr v-for="line in stock.lines" :key="line.product_id">
            <th scope="row" class="py-3 text-start font-normal"><bdi>{{ line.product_name }}</bdi></th>
            <td class="py-3 text-end">{{ formatQuantity(line.assigned_milli) }}</td>
            <td class="py-3 text-end">{{ formatQuantity(line.sold_milli) }}</td>
            <td class="py-3 text-end font-semibold">{{ formatQuantity(line.left_milli) }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>
