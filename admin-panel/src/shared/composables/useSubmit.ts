import { ref } from 'vue'
import { ApiError } from '@/services/apiClient'
import { errorKeyOf } from '@/services/errorKey'

const UNPROCESSABLE = 422

/** Sends a form once at a time and sorts the server's answer into field messages and one general message. */
export function useSubmit() {
  const fieldErrors = ref<Record<string, string[]>>({})
  const errorKey = ref<string | null>(null)
  const isSubmitting = ref(false)

  /** True when it worked. */
  async function submit(action: () => Promise<unknown>): Promise<boolean> {
    if (isSubmitting.value) return false
    isSubmitting.value = true
    fieldErrors.value = {}
    errorKey.value = null

    try {
      await action()
      return true
    } catch (error) {
      if (error instanceof ApiError && error.status === UNPROCESSABLE) fieldErrors.value = error.fieldErrors
      else errorKey.value = errorKeyOf(error)
      return false
    } finally {
      isSubmitting.value = false
    }
  }

  return { fieldErrors, errorKey, isSubmitting, submit }
}
