import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { db } from '@/db'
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

const SESSION_KEY = 'session'
const DEVICE_KEY = 'device_uuid'

export const useSessionStore = defineStore('session', () => {
  const session = ref<Session | null>(null)
  const isLoggedIn = computed(() => session.value !== null)

  /** Reads the saved session, so the app opens with no internet. */
  async function restore(): Promise<void> {
    session.value = ((await db.meta.get(SESSION_KEY))?.value as Session | undefined) ?? null
  }

  async function logIn(credentials: Credentials): Promise<void> {
    const granted = await apiPost<Session>('auth/login', { ...credentials, device_uuid: await deviceUuid() })
    await db.meta.put({ key: SESSION_KEY, value: granted })
    session.value = granted
    // Without this the browser may delete unsynced invoices when the phone runs low on space.
    await navigator.storage?.persist?.()
  }

  return { session, isLoggedIn, restore, logIn }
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
