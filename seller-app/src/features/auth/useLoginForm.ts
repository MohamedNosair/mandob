import { computed, reactive, ref } from 'vue'
import { ApiError } from '@/services/apiClient'
import { errorKeyOf } from '@/services/errorKey'
import { UnsentWorkOfAnotherSeller, useSessionStore } from './sessionStore'

const HTTP_UNPROCESSABLE = 422

export function useLoginForm(onSuccess: () => unknown) {
  const store = useSessionStore()
  const form = reactive({ phone: '', password: '', tenantCode: '', code: '' })
  const fieldErrors = ref<Record<string, string[]>>({})
  const errorKey = ref<string | null>(null)
  const isSubmitting = ref(false)
  const needsTenantCode = ref(false)
  const needsCode = ref(false)

  // The server may reject the device itself, which has no field to sit under.
  const deviceError = computed(() => fieldErrors.value.device_uuid?.[0] ?? null)

  function showFailure(error: unknown): void {
    if (error instanceof ApiError && error.status === HTTP_UNPROCESSABLE) {
      fieldErrors.value = error.fieldErrors
      needsTenantCode.value ||= 'tenant_code' in error.fieldErrors
      needsCode.value ||= 'code' in error.fieldErrors
      return
    }
    errorKey.value = error instanceof UnsentWorkOfAnotherSeller ? 'errors.anotherSeller' : errorKeyOf(error)
  }

  async function submit(): Promise<void> {
    if (isSubmitting.value) return
    isSubmitting.value = true
    fieldErrors.value = {}
    errorKey.value = null

    try {
      await store.logIn({ phone: form.phone, password: form.password, tenant_code: form.tenantCode || null, code: form.code || null })
      await onSuccess()
    } catch (error) {
      showFailure(error)
    } finally {
      isSubmitting.value = false
    }
  }

  return { form, fieldErrors, deviceError, errorKey, isSubmitting, needsTenantCode, needsCode, submit }
}
