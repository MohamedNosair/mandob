import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { db } from '@/db'
import { unsentCounts } from '@/features/sync/unsentCounts'
import { apiPost } from '@/services/apiClient'

export interface Session {
  token: string
  invoice_prefix: string
  user: { id: number; name: string; phone: string; role: string }
}

export interface Credentials {
  phone: string
  password: string
  tenant_code: string | null
}

/** The phone still holds sales of the seller who used it before. */
export class UnsentWorkOfAnotherSeller extends Error {}

const SESSION_KEY = 'session'
const DEVICE_KEY = 'device_uuid'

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
    await db.meta.put({ key: SESSION_KEY, value: granted })
    session.value = granted
    isExpired.value = false
    // Without this the browser may delete unsynced invoices when the phone runs low on space.
    await navigator.storage?.persist?.()
  }

  /** Another seller must not inherit this one's stock, and must never bury sales that were not sent. */
  async function prepareForSeller(userId: number): Promise<void> {
    if (!session.value || session.value.user.id === userId) return
    const unsent = await unsentCounts(db)
    if (Object.values(unsent).some((count) => count > 0)) throw new UnsentWorkOfAnotherSeller()

    await db.transaction('rw', db.tables, async () => {
      const kept = await db.meta.filter(({ key }) => key === DEVICE_KEY || key.startsWith('invoice_counter:')).toArray()
      await Promise.all(db.tables.map((table) => table.clear()))
      await db.meta.bulkPut(kept)
    })
  }

  function markExpired(): void {
    isExpired.value = true
  }

  return { session, isLoggedIn, isExpired, restore, logIn, markExpired }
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
