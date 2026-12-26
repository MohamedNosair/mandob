import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { ApiError, apiSend, useSession } from '@/services/apiClient'

export interface Session {
  token: string
  user: { name: string; phone: string }
  /** A super admin, who manages companies and sees none of their data. */
  is_platform?: boolean
}

export interface Credentials {
  phone: string
  password: string
  tenant_code: string | null
  /** From an authenticator app, or a recovery code. */
  code: string | null
}

const SESSION_KEY = 'session'
const UNAUTHORIZED = 401

/** Kept in sessionStorage: closing the tab ends it, and the server ends it after a day's work anyway. */
export const useSessionStore = defineStore('session', () => {
  const session = ref<Session | null>(null)
  const isLoggedIn = computed(() => session.value !== null)
  const isPlatform = computed(() => session.value?.is_platform === true)
  /** Explains the login page to someone who was in the middle of something. */
  const hasExpired = ref(false)

  function restore(): void {
    const saved = sessionStorage.getItem(SESSION_KEY)
    session.value = saved ? (JSON.parse(saved) as Session) : null
  }

  async function logIn(credentials: Credentials, toPlatform = false): Promise<void> {
    const answer = await apiSend<Session>('POST', toPlatform ? 'auth/platform-login' : 'auth/admin-login', credentials)
    const granted: Session = { ...answer, is_platform: toPlatform }
    sessionStorage.setItem(SESSION_KEY, JSON.stringify(granted))
    session.value = granted
    hasExpired.value = false
  }

  async function logOut(): Promise<void> {
    await apiSend('POST', isPlatform.value ? 'platform/logout' : 'auth/logout', {}).catch((error: unknown) => {
      if (!(error instanceof ApiError && error.status === UNAUTHORIZED)) throw error
    })
    forget()
    hasExpired.value = false
  }

  function forget(): void {
    sessionStorage.removeItem(SESSION_KEY)
    session.value = null
  }

  useSession({
    token: () => session.value?.token ?? null,
    onExpired: () => {
      forget()
      hasExpired.value = true
    },
  })

  return { session, isLoggedIn, isPlatform, hasExpired, restore, logIn, logOut }
})
