import { computed, reactive } from 'vue'
import type { InvoiceDetails, PaymentType, Product } from '@/services/records'
import { formatScaled, MILLI_PER_UNIT, MINOR_PER_UNIT, parseScaled } from '@/shared/numbers'

const typedMoney = (minor: number) => formatScaled(minor, MINOR_PER_UNIT)
const readMoney = (text: string) => parseScaled(text, MINOR_PER_UNIT)
const sum = (amounts: (number | null)[]) => amounts.reduce<number>((total, amount) => total + (amount ?? 0), 0)

const formOf = (invoice: InvoiceDetails) => ({
  customer: { id: invoice.customer_id, name: invoice.customer_name },
  payment_type: invoice.payment_type as PaymentType,
  down_payment: invoice.payment_type === 'installments' ? typedMoney(invoice.paid_at_sale_minor) : '0',
  lines: invoice.items.map(({ product_id, product_name, quantity_milli, unit_price_minor }) => ({
    product_id, product_name, quantity: formatScaled(quantity_milli, MILLI_PER_UNIT), price: typedMoney(unit_price_minor),
  })),
  installments: invoice.installments.map(({ due_date, amount_minor }) => ({ due_date, amount: typedMoney(amount_minor) })),
  reason: '',
})

/** An invoice as the admin is typing it. The server prices it again and has the last word. */
export function useInvoiceEdit(invoice: InvoiceDetails) {
  const form = reactive(formOf(invoice))
  const isPlan = computed(() => form.payment_type === 'installments')

  const items = computed(() =>
    form.lines.map(({ product_id, quantity, price }) => ({ product_id, quantity_milli: parseScaled(quantity, MILLI_PER_UNIT) || null, unit_price_minor: readMoney(price) })),
  )
  const installments = computed(() => (isPlan.value ? form.installments.map(({ due_date, amount }) => ({ due_date, amount_minor: readMoney(amount) || null })) : []))
  const downPayment = computed(() => (isPlan.value ? readMoney(form.down_payment) : 0))

  const total = computed(() => sum(items.value.map(({ quantity_milli, unit_price_minor }) => Math.round(((quantity_milli ?? 0) * (unit_price_minor ?? 0)) / MILLI_PER_UNIT))))
  /** What the plan does not cover yet. Below zero when it asks for too much. */
  const unplanned = computed(() => total.value - (downPayment.value ?? 0) - sum(installments.value.map(({ amount_minor }) => amount_minor)))
  const hasUnreadable = computed(
    () =>
      downPayment.value === null ||
      items.value.some(({ quantity_milli, unit_price_minor }) => quantity_milli === null || unit_price_minor === null) ||
      installments.value.some(({ due_date, amount_minor }) => !due_date || amount_minor === null),
  )

  function addProduct({ id, name, unit_price_minor }: Product) {
    form.lines.push({ product_id: id, product_name: name, quantity: '1', price: typedMoney(unit_price_minor) })
  }

  const body = () => ({
    reason: form.reason,
    seen_corrections: invoice.corrections.length,
    customer_id: form.customer.id,
    payment_type: form.payment_type,
    down_payment_minor: downPayment.value,
    items: items.value,
    installments: installments.value,
  })

  return { form, isPlan, total, unplanned, hasUnreadable, addProduct, body }
}
