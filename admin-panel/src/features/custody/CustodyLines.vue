<script setup lang="ts">
import type { Custody } from '@/services/records'
import { formatQuantity } from '@/shared/format'

defineProps<{ custody: Custody }>()
</script>

<template>
  <table class="w-full tabular-nums">
    <thead class="text-sm text-muted">
      <tr>
        <th scope="col" class="pb-2 text-start font-normal">{{ $t('custody.product') }}</th>
        <th scope="col" class="w-14 pb-2 text-end font-normal">{{ $t('custody.assigned') }}</th>
        <th scope="col" class="w-14 pb-2 text-end font-normal">{{ $t('custody.sold') }}</th>
        <template v-if="custody.is_closed">
          <th scope="col" class="w-14 pb-2 text-end font-normal">{{ $t('custody.returned') }}</th>
          <th scope="col" class="w-14 pb-2 text-end font-normal">{{ $t('custody.short') }}</th>
        </template>
        <th v-else scope="col" class="w-14 pb-2 text-end font-normal">{{ $t('custody.left') }}</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-line border-t border-line">
      <tr v-for="line in custody.lines" :key="line.product_id">
        <th scope="row" class="py-2 text-start font-normal"><bdi>{{ line.product_name }}</bdi></th>
        <td class="py-2 text-end">{{ formatQuantity(line.assigned_milli) }}</td>
        <td class="py-2 text-end">{{ formatQuantity(line.sold_milli) }}</td>
        <template v-if="custody.is_closed">
          <td class="py-2 text-end">{{ formatQuantity(line.returned_milli) }}</td>
          <td class="py-2 text-end font-semibold" :class="{ 'text-danger': line.short_milli !== 0 }"><bdi>{{ formatQuantity(line.short_milli) }}</bdi></td>
        </template>
        <td v-else class="py-2 text-end font-semibold" :class="{ 'text-danger': line.balance_milli < 0 }"><bdi>{{ formatQuantity(line.balance_milli) }}</bdi></td>
      </tr>
    </tbody>
  </table>
</template>
