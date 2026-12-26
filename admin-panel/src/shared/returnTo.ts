import type { RouteLocationRaw, Router } from 'vue-router'

/** Leaves a finished form for the page it came from, so "back" never opens the form again. */
export function returnTo(router: Router, page: RouteLocationRaw): void {
  if (router.options.history.state.back === router.resolve(page).fullPath) router.back()
  else void router.replace(page)
}
