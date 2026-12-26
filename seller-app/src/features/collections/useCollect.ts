import { computed, ref, watch } from 'vue'
import { findDebt } from './debts'
import { MoreThanOwed, recordPayment } from './recordPayment'
import { db } from '@/db'
import { useSyncStore } from '@/features/sync/syncStore'
import { useLiveQuery } from '@/shared/composables/useLiveQuery'
import { businessDate } from '@/shared/format'
import { formatScaled, MINOR_PER_UNIT, parseScaled } from '@/shared/numbers'

export function useCollect(uuid: string) {
  const debt = useLiveQuery(() => findDebt(db, uuid, businessDate()), undefined)
  const typed = ref<string | null>(null)
  const collected = ref<{ amount_minor: number; left_minor: number } | null>(null)
  const errorKey = ref<string | null>(null)
  const isSaving = ref(false)

  const amount = computed({
    get: () => typed.value ?? '',
    set: (text: string) => (typed.value = text),
  })
  const amountMinor = computed(() => parseScaled(amount.value, MINOR_PER_UNIT) ?? 0)
  const isTooMuch = computed(() => amountMinor.value > (debt.value?.left_minor ?? 0))
  const canSave = computed(() => amountMinor.value > 0 && !isTooMuch.value && !isSaving.value)
  const fill = (minor: number) => (typed.value = formatScaled(minor, MINOR_PER_UNIT))

  // Only the first time: a sync in the background must not change what the seller typed.
  watch(debt, (loaded) => {
    if (loaded && typed.value === null) fill(loaded.suggested_minor)
  })

  async function save(): Promise<void> {
    if (!canSave.value || !debt.value) return
    isSaving.value = true
    errorKey.value = null
    const left = debt.value.left_minor - amountMinor.value

    try {
      const payment = await recordPayment(db, uuid, amountMinor.value)
      collected.value = { amount_minor: payment.amount_minor, left_minor: left }
      navigator.vibrate?.(80)
      void useSyncStore().syncIfDue()
    } catch (error) {
      if (!(error instanceof MoreThanOwed)) console.error('The payment was not saved', error)
      errorKey.value = error instanceof MoreThanOwed ? 'collections.tooMuch' : 'collections.saveFailed'
    } finally {
      isSaving.value = false
    }
  }

  return { debt, amount, amountMinor, isTooMuch, canSave, collected, errorKey, fill, save }
}
