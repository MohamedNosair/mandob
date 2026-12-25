import { liveQuery } from 'dexie'
import { onScopeDispose, shallowRef, type ShallowRef } from 'vue'

/** Keeps a ref in step with a Dexie query while the component is alive. */
export function useLiveQuery<T>(query: () => Promise<T>, initial: T): Readonly<ShallowRef<T>> {
  const result = shallowRef(initial)
  const subscription = liveQuery(query).subscribe({
    next: (value) => {
      result.value = value
    },
    error: (error: unknown) => console.error('Local query failed', error),
  })
  onScopeDispose(() => subscription.unsubscribe())

  return result
}
