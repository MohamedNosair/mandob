import { computed, reactive, ref } from 'vue'
import { ApiError, NetworkError } from '@/services/apiClient'
import { useSessionStore } from './sessionStore'

const HTTP_UNPROCESSABLE = 422
const HTTP_TOO_MANY_REQUESTS = 429

// eslint-disable-next-line max-lines-per-function -- a composable is one closure by design; its inner functions stay short
export function useLoginForm(onSuccess: () => unknown) {
  const store = useSessionStore()
  const form = reactive({ phone: '', password: '', tenantCode: '' })
  const fieldErrors = ref<Record<string, string[]>>({})
  const errorKey = ref<string | null>(null)
  const isSubmitting = ref(false)
  const needsTenantCode = ref(false)

  // The server may reject the device itself, which has no field to sit under.
  const deviceError = computed(() => fieldErrors.value.device_uuid?.[0] ?? null)

  function showFailure(error: unknown): void {
    if (error instanceof ApiError && error.status === HTTP_UNPROCESSABLE) {
      fieldErrors.value = error.fieldErrors
      needsTenantCode.value ||= 'tenant_code' in error.fieldErrors
      return
    }
    const isThrottled = error instanceof ApiError && error.status === HTTP_TOO_MANY_REQUESTS
    if (error instanceof NetworkError) errorKey.value = 'errors.network'
    else errorKey.value = isThrottled ? 'errors.tooManyAttempts' : 'errors.unexpected'
  }

  async function submit(): Promise<void> {
    if (isSubmitting.value) return
    isSubmitting.value = true
    fieldErrors.value = {}
    errorKey.value = null

    try {
      await store.logIn({ phone: form.phone, password: form.password, tenant_code: form.tenantCode || null })
      await onSuccess()
    } catch (error) {
      showFailure(error)
    } finally {
      isSubmitting.value = false
    }
  }

  return { form, fieldErrors, deviceError, errorKey, isSubmitting, needsTenantCode, submit }
}
