import { onMounted, onUnmounted, readonly, ref } from 'vue'

/** What the browser reports. "Online" does not prove the server is reachable: only a sync request does. */
export function useOnlineStatus() {
  const isOnline = ref(navigator.onLine)
  const update = () => {
    isOnline.value = navigator.onLine
  }

  onMounted(() => {
    window.addEventListener('online', update)
    window.addEventListener('offline', update)
  })
  onUnmounted(() => {
    window.removeEventListener('online', update)
    window.removeEventListener('offline', update)
  })

  return { isOnline: readonly(isOnline) }
}
