import { onScopeDispose, reactive, ref, watch } from 'vue'
import { useRoute, useRouter, type LocationQuery } from 'vue-router'

const TYPING_PAUSE_MS = 300

/** Filters kept in the address, so "back" returns to the same list. A change of filter starts again from the first page. */
export function useUrlFilters<Name extends string>(names: readonly Name[], onChange: () => void) {
  const route = useRoute()
  const router = useRouter()
  const ownRoute = route.name
  const read = (query: LocationQuery) => Object.fromEntries(names.map((name) => [name, String(query[name] ?? '')])) as Record<Name, string>
  const readPage = (query: LocationQuery) => Number(query.page) || 1

  const filters = reactive(read(route.query)) as Record<Name, string>
  const page = ref(readPage(route.query))
  const chosen = () => Object.fromEntries(names.map((name) => [name, filters[name].trim()]).filter(([, value]) => value)) as Partial<Record<Name, string>>
  const isSameAsAddress = () => names.every((name) => filters[name].trim() === String(route.query[name] ?? ''))

  let pause: ReturnType<typeof setTimeout> | undefined
  onScopeDispose(() => clearTimeout(pause))
  watch(filters, () => {
    clearTimeout(pause)
    if (!isSameAsAddress()) pause = setTimeout(() => goTo(1), TYPING_PAUSE_MS)
  })
  watch(
    () => route.query,
    (query) => {
      if (route.name !== ownRoute) return
      if (!isSameAsAddress()) Object.assign(filters, read(query))
      page.value = readPage(query)
      onChange()
    },
  )

  const goTo = (number: number) => router.replace({ query: { ...chosen(), ...(number > 1 && { page: String(number) }) } })
  /** For the API. */
  const query = (): string => new URLSearchParams({ ...chosen(), page: String(page.value) }).toString()

  return { filters, chosen, goTo, query }
}
