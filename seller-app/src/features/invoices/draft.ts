import { invoiceTotal, type InstallmentPlanEntry } from './invoiceMath'
import type { CompressedPhoto } from '@/services/photoCompression'
import type { NewCustomer, PaymentType, PhotoType } from '@/db/types'

export interface DraftLine {
  product_id: number
  product_name: string
  unit_price_minor: number
  quantity_milli: number
}

export type DraftCustomer = { kind: 'known'; id: number; name: string } | { kind: 'new'; name: string; details: NewCustomer }

export interface InvoiceDraft {
  customer: DraftCustomer | null
  lines: DraftLine[]
  payment_type: PaymentType
  down_payment_minor: number
  installments: InstallmentPlanEntry[]
}

export type DraftPhotos = Partial<Record<PhotoType, CompressedPhoto>>

/** Where the draft waits in the meta store. */
export const DRAFT_KEYS = ['invoice_draft', 'invoice_draft_paper_invoice', 'invoice_draft_place']

export const STEPS = ['customer', 'items', 'payment', 'paper', 'place', 'review'] as const
export type Step = (typeof STEPS)[number]

export const emptyDraft = (): InvoiceDraft => ({
  customer: null,
  lines: [],
  payment_type: 'cash',
  down_payment_minor: 0,
  installments: [],
})

export function isPaymentComplete(draft: InvoiceDraft): boolean {
  if (draft.payment_type !== 'installments') return true

  const planned = draft.installments.reduce((sum, entry) => sum + entry.amount_minor, draft.down_payment_minor)
  return (
    draft.installments.length > 0 &&
    draft.installments.every((entry) => entry.amount_minor > 0 && entry.due_date !== '') &&
    planned === invoiceTotal(draft.lines)
  )
}

export function isStepComplete(step: Step, draft: InvoiceDraft, photos: DraftPhotos): boolean {
  switch (step) {
    case 'customer':
      return draft.customer !== null
    case 'items':
      return draft.lines.length > 0
    case 'payment':
      return isPaymentComplete(draft)
    case 'paper':
      return photos.paper_invoice !== undefined
    case 'place':
      return photos.place !== undefined
    case 'review':
      return STEPS.filter((other) => other !== 'review').every((other) => isStepComplete(other, draft, photos))
  }
}
