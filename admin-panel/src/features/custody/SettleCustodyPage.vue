<script setup lang="ts">
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import { useSettlement } from './useSettlement'
import { apiGet } from '@/services/apiClient'
import type { CustodyDetails } from '@/services/records'
import ConfirmDialog from '@/shared/components/ConfirmDialog.vue'
import FormField from '@/shared/components/FormField.vue'
import LoadState from '@/shared/components/LoadState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import { useLoad } from '@/shared/composables/useLoad'
import { formatDate, formatDateTime, formatMoney, formatQuantity } from '@/shared/format'

const props = defineProps<{ id: number }>()
const { t } = useI18n()
const router = useRouter()
const isConfirming = ref(false)

const { data: custody, errorKey, isLoading, reload } = useLoad(async () => {
  const loaded = await apiGet<CustodyDetails>(`admin/custodies/${props.id}`)
  if (loaded.is_closed) await router.replace({ name: 'custodyDetails', params: { id: props.id } })
  start(loaded)
  return loaded
})
const { returned, cash, notes, start, lines, cashDifference, isCashUnreadable, hasUnreadable, isComplete, send } = useSettlement(() => custody.value)

const differences = computed(() => lines.value.filter(({ difference_milli }) => difference_milli !== 0))
const differenceText = (difference: number, format: (value: number) => string) => t(difference > 0 ? 'custody.missing' : 'custody.extra', { quantity: format(Math.abs(difference)) })

/** The server refuses old figures, so after a refusal the page shows the new ones. */
function closeQuestion() {
  isConfirming.value = false
  void reload()
}
</script>

<template>
  <section class="max-w-2xl">
    <LoadState :is-loading="isLoading" :error-key="errorKey" :is-empty="!custody" empty="" @retry="reload" />
    <template v-if="custody">
      <PageHeader :title="$t('custody.settleFor', { name: custody.seller_name })" :hint="formatDate(custody.date)" />
      <p class="notice mb-5 bg-wait/10 text-wait">
        {{ $t('custody.syncFirst') }}
        <span class="block font-normal">{{ custody.seller_last_seen_at ? $t('sellers.lastSeen', { time: formatDateTime(custody.seller_last_seen_at) }) : $t('custody.neverSeen') }}</span>
      </p>

      <h2 class="mb-2 font-semibold">{{ $t('custody.goods') }}</h2>
      <ul class="mb-6 divide-y divide-line overflow-hidden rounded-2xl bg-paper">
        <li v-for="line in lines" :key="line.product_id" class="flex min-h-16 items-center justify-between gap-4 px-5 py-2">
          <label :for="`returned-${line.product_id}`" class="min-w-0 flex-1">
            <span dir="auto" class="typed-name block font-semibold">{{ line.product_name }}</span>
            <span class="text-sm text-muted">{{ $t('custody.shouldReturn', { quantity: formatQuantity(line.balance_milli) }) }}</span>
            <span v-if="line.difference_milli !== 0" class="block text-sm font-semibold text-danger">
              {{ differenceText(line.difference_milli, formatQuantity) }}
            </span>
          </label>
          <input
            :id="`returned-${line.product_id}`"
            v-model="returned[line.product_id]"
            inputmode="decimal"
            dir="ltr"
            :aria-invalid="line.returned_milli === null"
            class="field max-w-28 text-center text-lg font-semibold tabular-nums"
          />
        </li>
      </ul>

      <div class="flex flex-col gap-4 rounded-2xl bg-paper px-5 py-5">
        <p class="flex justify-between gap-4 text-lg">
          {{ $t('custody.cashDue') }} <span class="font-semibold tabular-nums">{{ formatMoney(custody.cash_due_minor ?? 0) }}</span>
        </p>
        <FormField v-slot="field" :label="$t('custody.cashReceived')" :error="isCashUnreadable ? $t('errors.number') : undefined">
          <input v-bind="field" v-model="cash" inputmode="decimal" dir="ltr" class="field" />
        </FormField>
        <p v-if="cashDifference !== 0" role="status" class="font-semibold text-danger">
          {{ differenceText(cashDifference, formatMoney) }}
        </p>
        <FormField v-slot="field" :label="$t('custody.notes')">
          <textarea v-bind="field" v-model="notes" dir="auto" rows="2" maxlength="1000" class="field py-3" />
        </FormField>
      </div>

      <p v-if="hasUnreadable" role="alert" class="mt-5 font-semibold text-danger">{{ $t('errors.number') }}</p>
      <button type="button" class="btn btn-main mt-5 w-full" :disabled="!isComplete" @click="isConfirming = true">{{ $t('custody.settle') }}</button>

      <ConfirmDialog
        v-if="isConfirming"
        :title="$t('custody.settleFor', { name: custody.seller_name })"
        :text="$t('custody.settleConfirm')"
        :confirm="$t('custody.settle')"
        :action="send"
        @close="closeQuestion"
        @done="router.push({ name: 'custodyDetails', params: { id } })"
      >
        <ul class="mt-4 divide-y divide-line border-y border-line">
          <li v-for="line in differences" :key="line.product_id" class="flex justify-between gap-4 py-2">
            <bdi>{{ line.product_name }}</bdi>
            <span class="font-semibold text-danger">{{ differenceText(line.difference_milli, formatQuantity) }}</span>
          </li>
          <li class="flex justify-between gap-4 py-2">
            <span>{{ $t('custody.cashReceived') }}</span>
            <span class="text-end font-semibold tabular-nums">
              {{ formatMoney((custody.cash_due_minor ?? 0) - cashDifference) }}
              <span v-if="cashDifference !== 0" class="block text-danger">{{ differenceText(cashDifference, formatMoney) }}</span>
            </span>
          </li>
        </ul>
      </ConfirmDialog>
    </template>
  </section>
</template>
