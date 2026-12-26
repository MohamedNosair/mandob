import { reactive, ref } from 'vue'
import { useSessionStore } from '@/features/auth/sessionStore'
import { ApiError, apiPut } from '@/services/apiClient'
import { errorKeyOf } from '@/services/errorKey'

const HTTP_UNPROCESSABLE = 422

export function usePasswordForm() {
  const store = useSessionStore()
  const form = reactive({ current: '', next: '' })
  const fieldErrors = ref<Record<string, string[]>>({})
  const errorKey = ref<string | null>(null)
  const isSubmitting = ref(false)
  const isChanged = ref(false)

  async function submit(): Promise<void> {
    if (isSubmitting.value || !store.session) return
    isSubmitting.value = true
    isChanged.value = false
    fieldErrors.value = {}
    errorKey.value = null

    try {
      await apiPut('me/password', { current_password: form.current, password: form.next }, store.session.token)
      Object.assign(form, { current: '', next: '' })
      isChanged.value = true
    } catch (error) {
      if (error instanceof ApiError && error.status === HTTP_UNPROCESSABLE) fieldErrors.value = error.fieldErrors
      else errorKey.value = errorKeyOf(error)
    } finally {
      isSubmitting.value = false
    }
  }

  return { form, fieldErrors, errorKey, isSubmitting, isChanged, submit }
}
