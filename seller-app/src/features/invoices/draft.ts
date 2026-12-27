import { invoiceTotal, type InstallmentPlanEntry } from './invoiceMath'
import type { CompressedPhoto } from '@/services/photoCompression'
import type { NewCustomer, PaymentType, PhotoType } from '@/db/types'
import { hasInvoicePhotos } from '@/shared/features'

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
  /** The refused invoice this draft puts right. It keeps its number, which is already on the paper. */
  correcting?: { uuid: string; device_number: string }
}

export type DraftPhotos = Partial<Record<PhotoType, CompressedPhoto>>

/** Where the draft waits in the meta store. */
export const DRAFT_KEYS = ['invoice_draft', 'invoice_draft_paper_invoice', 'invoice_draft_place']

const STEPS = ['customer', 'items', 'payment', 'paper', 'place', 'review'] as const
export type Step = (typeof STEPS)[number]

export const stepsOfSale = (): readonly Step[] => (hasInvoicePhotos() ? STEPS : STEPS.filter((step) => step !== 'paper' && step !== 'place'))

export const emptyDraft = (): InvoiceDraft => ({
  customer: null,
  lines: [],
  payment_type: 'cash',
  down_payment_minor: 0,
  installments: [],
})

export const isUntouched = ({ customer, lines, correcting }: InvoiceDraft, photos: DraftPhotos): boolean =>
  customer === null && lines.length === 0 && correcting === undefined && !photos.paper_invoice && !photos.place

export function isPaymentComplete(draft: InvoiceDraft): boolean {
  if (draft.payment_type !== 'installments') return true

  const planned = draft.installments.reduce((sum, entry) => sum + entry.amount_minor, draft.down_payment_minor)
  return (
    draft.installments.length > 0 &&
    draft.installments.every((entry) => entry.amount_minor > 0 && entry.due_date !== '') &&
    planned === invoiceTotal(draft.lines)
  )
}

/** A cash sale is settled on the spot, so its photos are the seller's choice. The others leave a debt that needs proof. */
export const needsPhotos = ({ payment_type }: InvoiceDraft): boolean => hasInvoicePhotos() && payment_type !== 'cash'

export function isStepComplete(step: Step, draft: InvoiceDraft, photos: DraftPhotos): boolean {
  switch (step) {
    case 'customer':
      return draft.customer !== null
    case 'items':
      return draft.lines.length > 0
    case 'payment':
      return isPaymentComplete(draft)
    case 'paper':
      return !needsPhotos(draft) || photos.paper_invoice !== undefined
    case 'place':
      return !needsPhotos(draft) || photos.place !== undefined
    case 'review':
      return stepsOfSale().filter((other) => other !== 'review').every((other) => isStepComplete(other, draft, photos))
  }
}

/** After a restart. A photo that may be skipped is still offered, or the seller would never see the number for the paper. */
export function stepToResume(draft: InvoiceDraft, photos: DraftPhotos): Step {
  const isPhotoOpen = (step: Step) => (step === 'paper' && !photos.paper_invoice) || (step === 'place' && !photos.place)

  return stepsOfSale().find((step) => !isStepComplete(step, draft, photos) || isPhotoOpen(step)) ?? 'review'
}

/** Where a correction starts: at what is missing, or at the beginning when the seller has to find the mistake. */
export const stepToCorrect = (draft: InvoiceDraft, photos: DraftPhotos): Step =>
  stepsOfSale().find((step) => step !== 'review' && !isStepComplete(step, draft, photos)) ?? 'customer'
