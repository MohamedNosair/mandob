import { defineStore } from 'pinia'
import { computed, reactive, ref, toRaw, watch } from 'vue'
import { draftOfRefused } from '../correctInvoice'
import { DRAFT_KEYS, emptyDraft, isStepComplete, isUntouched, stepsOfSale, stepToCorrect, stepToResume, type DraftPhotos, type InvoiceDraft, type Step } from '../draft'
import { invoiceTotal } from '../invoiceMath'
import { db } from '@/db'
import { readMeta, writeMeta } from '@/db/meta'
import type { PhotoType } from '@/db/types'
import type { CompressedPhoto } from '@/services/photoCompression'

const photoKey = (type: PhotoType) => `invoice_draft_${type}` as const
const PHOTO_TYPES: PhotoType[] = ['paper_invoice', 'place']

/** The invoice being written. Every change is saved, so a phone call or a restart loses nothing. */
export const useDraftStore = defineStore('invoiceDraft', () => {
  const draft = ref<InvoiceDraft>(emptyDraft())
  const photos = reactive<DraftPhotos>({})
  const step = ref<Step>('customer')
  const total = computed(() => invoiceTotal(draft.value.lines))
  const isCurrentStepComplete = computed(() => isStepComplete(step.value, draft.value, photos))
  let isLoaded = false

  async function load(): Promise<void> {
    if (isLoaded) return
    const saved = await readMeta(db, 'invoice_draft')
    if (saved) draft.value = saved
    for (const type of PHOTO_TYPES) photos[type] = await readMeta(db, photoKey(type))
    step.value = stepToResume(draft.value, photos)
    isLoaded = true
  }

  watch(
    draft,
    (value) => {
      if (isLoaded) void writeMeta(db, 'invoice_draft', JSON.parse(JSON.stringify(value)))
    },
    { deep: true },
  )

  async function setPhoto(type: PhotoType, photo: CompressedPhoto): Promise<void> {
    photos[type] = photo
    await writeMeta(db, photoKey(type), toRaw(photo))
  }

  /** False when another invoice is being written: it must not be lost. */
  async function startCorrection(uuid: string): Promise<boolean> {
    await load()
    if (draft.value.correcting?.uuid === uuid) return true
    if (!isUntouched(draft.value, photos)) return false

    const refused = await draftOfRefused(db, uuid)
    for (const type of PHOTO_TYPES) {
      const photo = refused.photos[type]
      if (photo) await setPhoto(type, photo)
    }
    draft.value = refused.draft
    step.value = stepToCorrect(refused.draft, photos)
    return true
  }

  async function clear(): Promise<void> {
    isLoaded = false
    draft.value = emptyDraft()
    for (const type of PHOTO_TYPES) photos[type] = undefined
    step.value = 'customer'
    await db.meta.bulkDelete(DRAFT_KEYS)
    isLoaded = true
  }

  function move(offset: 1 | -1): void {
    const steps = stepsOfSale()
    step.value = steps[steps.indexOf(step.value) + offset] ?? step.value
  }

  return { draft, photos, step, total, isCurrentStepComplete, load, setPhoto, startCorrection, clear, move }
})
