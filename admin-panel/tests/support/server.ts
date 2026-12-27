import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { vi } from 'vitest'
import { createMemoryHistory } from 'vue-router'
import App from '@/app/App.vue'
import { createAppRouter } from '@/app/router'
import type { Product, Seller } from '@/services/records'

export interface Call {
  method: string
  path: string
  body: unknown
  token: string | null
}

type Answer = unknown | ((call: Call) => unknown)

/** Answers with a status other than 200. */
export class Refusal {
  readonly status: number
  readonly errors: Record<string, string[]>

  constructor(status: number, errors: Record<string, string[]> = {}) {
    this.status = status
    this.errors = errors
  }
}

export const seller: Seller = { id: 5, name: 'سيد', phone: '+201012345678', is_active: true, is_admin: false, devices: [{ id: 9, invoice_prefix: 'D07', is_revoked: false, last_seen_at: null }] }
export const product: Product = { id: 1, sku: 'P1', name: 'زيت', unit_price_minor: 7250, is_active: true, restock_at_milli: null }

/** A server that knows these answers by "METHOD path", and records every call. */
export function serve(answers: Record<string, Answer>): Call[] {
  const calls: Call[] = []

  vi.stubGlobal('fetch', async (url: string, init: RequestInit) => {
    const headers = init.headers as Record<string, string>
    const call = { method: String(init.method), path: url.replace('/api/v1/', ''), body: init.body ? JSON.parse(String(init.body)) : undefined, token: headers.Authorization ?? null }
    const key = `${call.method} ${call.path}`
    // Asked for behind every page, so only a test about the subscription has to know of it.
    if (key === 'GET admin/subscription' && !(key in answers)) return new Response('{}', { status: 503 })
    calls.push(call)
    if (!(key in answers)) throw new Error(`No answer for ${key}`)
    const answer = answers[key]
    const result = typeof answer === 'function' ? await answer(call) : answer
    if (result instanceof Refusal) return new Response(JSON.stringify({ errors: result.errors }), { status: result.status })
    return new Response(JSON.stringify(result), { status: 200 })
  })

  return calls
}

/** The whole panel at an address, logged in unless told otherwise. */
export async function open(path: string, { isLoggedIn = true, isPlatform = false, maySell = true } = {}) {
  sessionStorage.clear()
  if (isLoggedIn) sessionStorage.setItem('session', JSON.stringify({ token: 'abc', user: { name: 'أسماء', phone: '+201000000000', may_sell: maySell && !isPlatform }, is_platform: isPlatform }))
  setActivePinia(createPinia())
  const { useSessionStore } = await import('@/features/auth/sessionStore')
  useSessionStore().restore()

  const router = createAppRouter(createMemoryHistory())
  await router.push(path)
  const wrapper = mount(App, { global: { plugins: [router] }, attachTo: document.body })
  await settle()

  return { wrapper, router }
}

export async function settle(): Promise<void> {
  await flushPromises()
  await vi.dynamicImportSettled()
  await flushPromises()
}
