import { computed, ref } from 'vue'
import { apiSend } from '@/services/apiClient'
import type { CustodyDetails } from '@/services/records'
import { formatScaled, MILLI_PER_UNIT, MINOR_PER_UNIT, parseScaled } from '@/shared/numbers'

/** What the admin counted, compared with what the server expects. */
export function useSettlement(custody: () => CustodyDetails | null) {
  const returned = ref<Record<number, string>>({})
  const cash = ref('')
  const notes = ref('')

  /** Starts from "everything came back", so only the differences have to be typed. */
  function start({ lines }: CustodyDetails): void {
    returned.value = Object.fromEntries(lines.map(({ product_id, balance_milli }) => [product_id, formatScaled(Math.max(0, balance_milli), MILLI_PER_UNIT)]))
    cash.value = ''
  }

  const lines = computed(() =>
    (custody()?.lines ?? []).map((line) => {
      const returned_milli = parseScaled(returned.value[line.product_id] ?? '', MILLI_PER_UNIT)
      return { ...line, returned_milli, difference_milli: returned_milli === null ? 0 : line.balance_milli - returned_milli }
    }),
  )
  const cashMinor = computed(() => parseScaled(cash.value, MINOR_PER_UNIT))
  const cashDifference = computed(() => (cashMinor.value === null ? 0 : (custody()?.cash_due_minor ?? 0) - cashMinor.value))
  const isCashUnreadable = computed(() => cash.value.trim() !== '' && cashMinor.value === null)
  const hasUnreadable = computed(() => isCashUnreadable.value || lines.value.some(({ returned_milli }) => returned_milli === null))
  const isComplete = computed(() => cashMinor.value !== null && !hasUnreadable.value)

  const send = () =>
    apiSend('POST', `admin/custodies/${custody()?.id}/settlement`, {
      items: lines.value.map(({ product_id, balance_milli, returned_milli }) => ({ product_id, expected_milli: balance_milli, returned_milli })),
      cash_expected_minor: custody()?.cash_due_minor,
      cash_received_minor: cashMinor.value,
      notes: notes.value || null,
    })

  return { returned, cash, notes, start, lines, cashDifference, isCashUnreadable, hasUnreadable, isComplete, send }
}
