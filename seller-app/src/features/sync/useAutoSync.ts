import { onMounted, onUnmounted, watch } from 'vue'
import { useSyncStore } from './syncStore'
import { useSessionStore } from '@/features/auth/sessionStore'

const INTERVAL_MS = 60_000

/** Syncs on start, after a login, when the connection returns, when the app comes back to the screen, and every minute while online. */
export function useAutoSync(): void {
  const store = useSyncStore()
  const onVisible = () => {
    if (document.visibilityState === 'visible') void store.syncIfDue()
  }
  const onOnline = () => void store.sync()
  const session = useSessionStore()
  watch(() => session.session?.token, onOnline)
  let timer: ReturnType<typeof setInterval> | undefined

  onMounted(() => {
    window.addEventListener('online', onOnline)
    document.addEventListener('visibilitychange', onVisible)
    timer = setInterval(onVisible, INTERVAL_MS)
    void store.syncIfDue()
  })
  onUnmounted(() => {
    window.removeEventListener('online', onOnline)
    document.removeEventListener('visibilitychange', onVisible)
    clearInterval(timer)
  })
}
