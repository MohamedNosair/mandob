import { ref, shallowRef } from 'vue'
import { errorKeyOf } from '@/services/errorKey'

/** Loads something now and on demand. Only the latest answer counts, however late an earlier one arrives. */
export function useLoad<T>(load: () => Promise<T>) {
  const data = shallowRef<T | null>(null)
  const errorKey = ref<string | null>(null)
  const isLoading = ref(false)
  let latest = 0

  async function reload(): Promise<void> {
    const turn = ++latest
    isLoading.value = true

    try {
      const loaded = await load()
      if (turn !== latest) return
      data.value = loaded
      errorKey.value = null
    } catch (error) {
      if (turn === latest) errorKey.value = errorKeyOf(error)
    } finally {
      if (turn === latest) isLoading.value = false
    }
  }

  void reload()

  return { data, errorKey, isLoading, reload }
}
