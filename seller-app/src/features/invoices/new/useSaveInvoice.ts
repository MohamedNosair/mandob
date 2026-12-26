import { onMounted, onUnmounted, ref, toRaw } from 'vue'
import { createInvoice, NotEnoughStock } from '../createInvoice'
import { useDraftStore } from './draftStore'
import { db } from '@/db'
import type { LocalInvoice } from '@/db/types'
import { useSessionStore } from '@/features/auth/sessionStore'
import { useSyncStore } from '@/features/sync/syncStore'
import { captureLocation, warmUpGps } from '@/services/geolocation'

/** Finds the place, then saves everything on the phone. Works the same with or without internet. */
export function useSaveInvoice() {
  const store = useDraftStore()
  const session = useSessionStore()
  const isSaving = ref(false)
  const savedInvoice = ref<LocalInvoice | null>(null)
  const failure = ref<{ key: string; product?: string } | null>(null)

  let stopGps = () => {}

  function startGps(): void {
    stopGps()
    stopGps = warmUpGps()
  }
  onMounted(startGps)
  onUnmounted(() => stopGps())

  function startAnother(): void {
    savedInvoice.value = null
    startGps()
  }

  async function save(): Promise<void> {
    if (isSaving.value || !session.session) return
    isSaving.value = true
    failure.value = null
    // Browsers answer a running watch and a new request together, and a phone standing still may send nothing new.
    stopGps()

    try {
      savedInvoice.value = await createInvoice(db, {
        draft: JSON.parse(JSON.stringify(store.draft)),
        photos: { paper_invoice: toRaw(store.photos.paper_invoice), place: toRaw(store.photos.place) },
        location: await captureLocation(),
        invoicePrefix: session.session.invoice_prefix,
      })
      navigator.vibrate?.(80)
      await store.clear()
      void useSyncStore().syncIfDue()
    } catch (error) {
      failure.value = explain(error)
    } finally {
      isSaving.value = false
    }
  }

  function explain(error: unknown): { key: string; product?: string } {
    if (error instanceof NotEnoughStock) return { key: 'newInvoice.notEnoughStock', product: error.productName }
    console.error('The invoice was not saved', error)
    const isFull = error instanceof Error && error.name === 'QuotaExceededError'
    return { key: isFull ? 'newInvoice.phoneFull' : 'newInvoice.saveFailed' }
  }

  return { isSaving, savedInvoice, failure, save, startAnother }
}
