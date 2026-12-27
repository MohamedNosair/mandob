import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { ApiError, apiSend, useSession } from '@/services/apiClient'
import type { Company } from '@/services/records'

export interface Session {
  token: string
  user: { name: string; phone: string; may_sell?: boolean }
  /** A super admin, on the page that lists the clients. */
  is_platform?: boolean
  /** A super admin inside the panel of one client (ADR 0014), with the platform session to return to. */
  entered?: { name: string; platform: Session }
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
  /** An admin who also sells, and is not a super admin visiting. */
  const maySell = computed(() => session.value?.user.may_sell === true)
  const entered = computed(() => session.value?.entered)
  /** Explains the login page to someone who was in the middle of something. */
  const hasExpired = ref(false)

  function restore(): void {
    const saved = sessionStorage.getItem(SESSION_KEY)
    session.value = saved ? (JSON.parse(saved) as Session) : null
  }

  async function logIn(credentials: Credentials, toPlatform = false): Promise<void> {
    const answer = await apiSend<Session>('POST', toPlatform ? 'auth/platform-login' : 'auth/admin-login', credentials)
    keep({ ...answer, is_platform: toPlatform })
    hasExpired.value = false
  }

  async function enter({ id, name }: Pick<Company, 'id' | 'name'>): Promise<void> {
    const platform = session.value
    if (!platform?.is_platform) return
    const { token } = await apiSend<{ token: string }>('POST', `platform/companies/${id}/entry`, {})
    keep({ token, user: platform.user, entered: { name, platform } })
  }

  /** Inside a client's panel this only leaves it. */
  async function logOut(): Promise<void> {
    await apiSend('POST', isPlatform.value ? 'platform/logout' : 'auth/logout', {}).catch((error: unknown) => {
      if (!(error instanceof ApiError && error.status === UNAUTHORIZED)) throw error
    })
    endSession()
    hasExpired.value = false
  }

  function keep(granted: Session): void {
    sessionStorage.setItem(SESSION_KEY, JSON.stringify(granted))
    session.value = granted
  }

  function endSession(): void {
    if (entered.value) return keep(entered.value.platform)
    sessionStorage.removeItem(SESSION_KEY)
    session.value = null
  }

  useSession({
    token: () => session.value?.token ?? null,
    onExpired: () => {
      endSession()
      hasExpired.value = !isLoggedIn.value
    },
  })

  return { session, isLoggedIn, isPlatform, maySell, entered, hasExpired, restore, logIn, enter, logOut }
})
