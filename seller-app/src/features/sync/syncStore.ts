import { defineStore } from 'pinia'
import { ref } from 'vue'
import { createSyncApi } from './syncApi'
import { syncNow } from './syncEngine'
import { db } from '@/db'
import { useSessionStore } from '@/features/auth/sessionStore'
import { ApiError, NetworkError, UploadError } from '@/services/apiClient'

const UNAUTHORIZED = 401
const FORBIDDEN = 403
const FIRST_RETRY_MS = 5_000
const LONGEST_RETRY_MS = 5 * 60_000

export const useSyncStore = defineStore('sync', () => {
  const session = useSessionStore()
  const isSyncing = ref(false)
  const errorKey = ref<string | null>(null)
  let failures = 0
  let nextAutomaticAttempt = 0

  /** Runs at once: the seller asked for it, or the connection just came back. */
  async function sync(): Promise<void> {
    if (isSyncing.value || !session.session) return
    isSyncing.value = true

    try {
      await syncNow(db, createSyncApi(session.session.token))
      errorKey.value = (await isServerBehind()) ? 'errors.notTaken' : null
      failures = 0
      nextAutomaticAttempt = 0
    } catch (error) {
      recordFailure(error)
    } finally {
      isSyncing.value = false
    }
  }

  /** Something was sent and the server asked for it again, which would otherwise look like a sync that did nothing. */
  async function isServerBehind(): Promise<boolean> {
    const pending = [...(await db.invoices.where({ sync_status: 'pending' }).toArray()), ...(await db.payments.where({ sync_status: 'pending' }).toArray())]
    return pending.some(({ attempts }) => attempts > 0)
  }

  /** Waits longer after each failure, to spare the battery and the data plan. */
  async function syncIfDue(): Promise<void> {
    if (navigator.onLine && Date.now() >= nextAutomaticAttempt) await sync()
  }

  function recordFailure(error: unknown): void {
    nextAutomaticAttempt = Date.now() + Math.min(FIRST_RETRY_MS * 2 ** failures, LONGEST_RETRY_MS)
    failures += 1
    errorKey.value = explain(error)
  }

  function explain(error: unknown): string {
    if (error instanceof NetworkError) return 'errors.network'
    if (error instanceof UploadError) return 'errors.photoUpload'
    if (!(error instanceof ApiError)) {
      console.error('Sync failed', error)
      return 'errors.unexpected'
    }
    if (error.status === UNAUTHORIZED) session.markExpired()
    if (error.status === UNAUTHORIZED) return 'errors.sessionExpired'
    return error.status === FORBIDDEN ? 'errors.accessStopped' : 'errors.unexpected'
  }

  return { isSyncing, errorKey, sync, syncIfDue }
})
