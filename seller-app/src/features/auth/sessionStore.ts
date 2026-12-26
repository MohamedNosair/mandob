import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { db } from '@/db'
import { unsentCounts } from '@/features/sync/unsentCounts'
import { ApiError, apiPost } from '@/services/apiClient'

export interface Session {
  token: string
  invoice_prefix: string
  user: { id: number; name: string; phone: string; role: string }
}

export interface Credentials {
  phone: string
  password: string
  tenant_code: string | null
  /** Only for an admin who switched the second step on. */
  code: string | null
}

/** The phone still holds sales of the seller who used it before. */
export class UnsentWorkOfAnotherSeller extends Error {}

const SESSION_KEY = 'session'
const DEVICE_KEY = 'device_uuid'
/** Outlives a logout, so the next login knows whose work is still on the phone. */
const LAST_SELLER_KEY = 'last_seller_id'
const UNAUTHORIZED = 401

export const useSessionStore = defineStore('session', () => {
  const session = ref<Session | null>(null)
  const isLoggedIn = computed(() => session.value !== null)
  /** The server no longer accepts the token. Work offline goes on; only syncing needs a new login. */
  const isExpired = ref(false)

  /** Reads the saved session, so the app opens with no internet. */
  async function restore(): Promise<void> {
    session.value = ((await db.meta.get(SESSION_KEY))?.value as Session | undefined) ?? null
  }

  async function logIn(credentials: Credentials): Promise<void> {
    const granted = await apiPost<Session>('auth/login', { ...credentials, device_uuid: await deviceUuid() })
    await prepareForSeller(granted.user.id)
    await db.meta.bulkPut([
      { key: SESSION_KEY, value: granted },
      { key: LAST_SELLER_KEY, value: granted.user.id },
    ])
    session.value = granted
    isExpired.value = false
    // Without this the browser may delete unsynced invoices when the phone runs low on space.
    await navigator.storage?.persist?.()
  }

  /** Another seller must not inherit this one's stock, and must never bury sales that were not sent. */
  async function prepareForSeller(userId: number): Promise<void> {
    const previousId = session.value?.user.id ?? (await db.meta.get(LAST_SELLER_KEY))?.value
    if (previousId === undefined || previousId === userId) return
    const unsent = await unsentCounts(db)
    if (Object.values(unsent).some((count) => count > 0)) throw new UnsentWorkOfAnotherSeller()

    await db.transaction('rw', db.tables, async () => {
      const kept = await db.meta.filter(({ key }) => key === DEVICE_KEY || key.startsWith('invoice_counter:')).toArray()
      await Promise.all(db.tables.map((table) => table.clear()))
      await db.meta.bulkPut(kept)
    })
  }

  /** Needs the server, because so does logging in again. The seller's work stays on the phone. */
  async function logOut(): Promise<void> {
    if (!session.value) return
    const { token, user } = session.value
    await apiPost('auth/logout', {}, token).catch((error: unknown) => {
      // A token the server already dropped is as good as logged out.
      if (!(error instanceof ApiError && error.status === UNAUTHORIZED)) throw error
    })
    await db.meta.put({ key: LAST_SELLER_KEY, value: user.id })
    await db.meta.delete(SESSION_KEY)
    session.value = null
    isExpired.value = false
  }

  function markExpired(): void {
    isExpired.value = true
  }

  return { session, isLoggedIn, isExpired, restore, logIn, logOut, markExpired }
})

function deviceUuid(): Promise<string> {
  return db.transaction('rw', db.meta, async () => {
    const saved = await db.meta.get(DEVICE_KEY)
    if (saved) return saved.value as string

    const uuid = crypto.randomUUID()
    await db.meta.add({ key: DEVICE_KEY, value: uuid })
    return uuid
  })
}
