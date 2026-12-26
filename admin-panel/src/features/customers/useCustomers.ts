import { reactive, ref, watch } from 'vue'
import { apiPage } from '@/services/apiClient'
import type { Customer } from '@/services/records'
import { useLoad } from '@/shared/composables/useLoad'

const TYPING_PAUSE_MS = 300

/** The customer list, one page at a time. A change of filter starts again from the first page. */
export function useCustomers() {
  const filters = reactive({ search: '', area_id: '', needs_review: false })
  const page = ref(1)

  const { data, errorKey, isLoading, reload } = useLoad(() => {
    const query = new URLSearchParams({ page: String(page.value) })
    if (filters.search.trim()) query.set('search', filters.search.trim())
    if (filters.area_id) query.set('area_id', filters.area_id)
    if (filters.needs_review) query.set('needs_review', '1')
    return apiPage<Customer>(`admin/customers?${query}`)
  })

  let pause: ReturnType<typeof setTimeout> | undefined
  watch(filters, () => {
    clearTimeout(pause)
    pause = setTimeout(() => goTo(1), TYPING_PAUSE_MS)
  })

  function goTo(number: number): Promise<void> {
    page.value = number
    return reload()
  }

  return { filters, data, errorKey, isLoading, reload, goTo }
}
