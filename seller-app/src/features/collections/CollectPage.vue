<script setup lang="ts">
import { RouterLink } from 'vue-router'
import DueLabel from './DueLabel.vue'
import { useCollect } from './useCollect'
import AppIcon from '@/shared/components/AppIcon.vue'
import FormField from '@/shared/components/FormField.vue'
import { formatMoney } from '@/shared/format'

const { uuid } = defineProps<{ uuid: string }>()
const { debt, amount, amountMinor, isTooMuch, canSave, collected, errorKey, fill, save } = useCollect(uuid)
</script>

<template>
  <main v-if="collected" class="mx-auto flex min-h-dvh max-w-xl flex-col justify-between bg-pine px-6 pb-[calc(1.5rem+env(safe-area-inset-bottom))] pt-[calc(4rem+env(safe-area-inset-top))] text-white">
    <div role="status">
      <span class="grid size-16 place-items-center rounded-full bg-marigold text-ink"><AppIcon name="check" class="size-9!" /></span>
      <h1 class="mt-6 text-3xl font-semibold">{{ $t('collections.saved', { amount: formatMoney(collected.amount_minor) }) }}</h1>
      <p class="mt-2 text-white/85">{{ collected.left_minor > 0 ? $t('collections.savedLeft', { amount: formatMoney(collected.left_minor) }) : $t('collections.savedAll') }}</p>
    </div>
    <RouterLink :to="{ name: 'collections' }" replace class="grid min-h-14 place-items-center rounded-2xl bg-marigold text-lg font-semibold text-ink">{{ $t('collections.done') }}</RouterLink>
  </main>

  <div v-else class="mx-auto flex min-h-dvh max-w-xl flex-col">
    <header class="sticky top-0 z-10 flex items-center gap-2 bg-pine px-3 pb-3 pt-[calc(0.5rem+env(safe-area-inset-top))] text-white">
      <RouterLink :to="{ name: 'collections' }" class="grid size-touch place-items-center" :aria-label="$t('newInvoice.back')"><AppIcon name="back" class="rtl:-scale-x-100" /></RouterLink>
      <h1 class="text-lg font-semibold">{{ $t('collections.collect') }}</h1>
    </header>

    <main class="flex flex-1 flex-col gap-5 px-5 py-5">
      <p v-if="debt === null || debt?.left_minor === 0" class="rounded-2xl bg-paper px-5 py-10 text-center text-muted">{{ $t('collections.nothingLeft') }}</p>
      <template v-else-if="debt">
        <div class="rounded-2xl bg-paper px-5 py-5">
          <p dir="auto" class="typed-name text-xl font-semibold">{{ debt.customer_name }}</p>
          <bdi class="text-sm text-muted">{{ debt.device_number }}</bdi>
          <div class="mt-3 flex items-baseline justify-between border-t border-dashed border-line pt-3">
            <span class="text-muted">{{ $t('collections.left') }}</span>
            <span class="text-3xl font-semibold tabular-nums">{{ formatMoney(debt.left_minor) }}</span>
          </div>
        </div>

        <div>
          <FormField v-slot="field" :label="$t('collections.amount')" :error="isTooMuch ? $t('collections.tooMuch') : undefined" on-canvas>
            <input v-bind="field" v-model="amount" inputmode="decimal" dir="ltr" class="w-full bg-transparent px-4 text-2xl! font-semibold tabular-nums outline-none" @focus="($event.target as HTMLInputElement).select()" />
          </FormField>
          <div v-if="debt.suggested_minor < debt.left_minor" class="mt-2 grid grid-cols-2 gap-2">
            <button type="button" class="min-h-touch rounded-xl font-semibold ring-2 ring-inset" :class="amountMinor === debt.suggested_minor ? 'bg-pine text-white ring-pine' : 'ring-pine/25'" @click="fill(debt.suggested_minor)">{{ $t('collections.installment') }}</button>
            <button type="button" class="min-h-touch rounded-xl font-semibold ring-2 ring-inset" :class="amountMinor === debt.left_minor ? 'bg-pine text-white ring-pine' : 'ring-pine/25'" @click="fill(debt.left_minor)">{{ $t('collections.everything') }}</button>
          </div>
        </div>

        <ol v-if="debt.schedule.length" class="divide-y divide-line overflow-hidden rounded-2xl bg-paper">
          <li v-for="(installment, index) in debt.schedule" :key="index" class="flex min-h-touch items-center gap-3 px-5 py-2">
            <span class="w-5 font-semibold text-muted tabular-nums">{{ index + 1 }}</span>
            <span class="flex-1 text-sm">
              <span v-if="installment.left_minor === 0" class="font-semibold text-ok">{{ $t('collections.paid') }}</span>
              <DueLabel v-else :date="installment.due_date" />
            </span>
            <span class="font-semibold tabular-nums" :class="installment.left_minor === 0 ? 'text-muted line-through' : ''">{{ formatMoney(installment.left_minor || installment.amount_minor) }}</span>
          </li>
        </ol>
      </template>
    </main>

    <footer v-if="debt && debt.left_minor > 0" class="sticky bottom-0 z-10 border-t border-line bg-paper px-5 pb-[calc(0.75rem+env(safe-area-inset-bottom))] pt-3">
      <p v-if="errorKey" role="alert" class="mb-3 font-semibold text-danger">{{ $t(errorKey) }}</p>
      <button type="button" class="min-h-14 w-full rounded-2xl bg-marigold px-4 text-lg font-semibold active:brightness-95 disabled:bg-line disabled:text-muted" :disabled="!canSave" @click="save">
        {{ $t('collections.confirm', { amount: formatMoney(amountMinor) }) }}
      </button>
    </footer>
  </div>
</template>
