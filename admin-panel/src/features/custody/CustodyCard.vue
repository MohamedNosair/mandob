<script setup lang="ts">
import type { Custody } from '@/services/records'
import { formatQuantity } from '@/shared/format'

defineProps<{ custody: Custody }>()
</script>

<template>
  <article class="rounded-2xl bg-paper px-5 py-4">
    <h2 dir="auto" class="typed-name text-lg font-semibold">{{ custody.seller_name }}</h2>
    <p v-if="custody.notes" dir="auto" class="mt-1 text-muted">{{ custody.notes }}</p>
    <table class="mt-3 w-full tabular-nums">
      <thead class="text-sm text-muted">
        <tr>
          <th scope="col" class="pb-2 text-start font-normal">{{ $t('custody.product') }}</th>
          <th scope="col" class="w-16 pb-2 text-end font-normal">{{ $t('custody.assigned') }}</th>
          <th scope="col" class="w-16 pb-2 text-end font-normal">{{ $t('custody.sold') }}</th>
          <th scope="col" class="w-16 pb-2 text-end font-normal">{{ $t('custody.left') }}</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-line border-t border-line">
        <tr v-for="line in custody.lines" :key="line.product_id">
          <th scope="row" class="py-2 text-start font-normal"><bdi>{{ line.product_name }}</bdi></th>
          <td class="py-2 text-end">{{ formatQuantity(line.assigned_milli) }}</td>
          <td class="py-2 text-end">{{ formatQuantity(line.assigned_milli - line.balance_milli) }}</td>
          <td class="py-2 text-end font-semibold" :class="{ 'text-danger': line.balance_milli < 0 }"><bdi>{{ formatQuantity(line.balance_milli) }}</bdi></td>
        </tr>
      </tbody>
    </table>
  </article>
</template>
