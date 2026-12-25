import { onMounted, ref } from 'vue'

/** True once a service worker is active, which only happens after the whole app shell is precached. */
export function useOfflineReady() {
  const isOfflineReady = ref(false)

  onMounted(async () => {
    if (!('serviceWorker' in navigator)) return
    await navigator.serviceWorker.ready
    isOfflineReady.value = true
  })

  return { isOfflineReady }
}
