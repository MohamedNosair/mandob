import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory } from 'vue-router'
import BackButton from '@/app/BackButton.vue'
import { createAppRouter } from '@/app/router'
import { useSessionStore } from '@/features/auth/sessionStore'

async function openAt(path: string) {
  const router = createAppRouter(createMemoryHistory())
  await router.push(path)
  return { router, button: mount(BackButton, { global: { plugins: [router] } }) }
}

beforeEach(() => {
  setActivePinia(createPinia())
  useSessionStore().session = { token: 't', invoice_prefix: 'D01', user: { id: 1, name: 'سيد', phone: '+20', role: 'seller' } }
})

describe('the back button', () => {
  it('goes one step back', async () => {
    const { router, button } = await openAt('/stock')
    vi.spyOn(router.options.history, 'state', 'get').mockReturnValue({ back: '/sync' })
    const back = vi.spyOn(router, 'back').mockImplementation(() => undefined)
    await button.get('button').trigger('click')

    expect(back).toHaveBeenCalledOnce()
  })

  it('goes home when nothing is behind it, and is not on the home page', async () => {
    const { router, button } = await openAt('/stock')
    await button.get('button').trigger('click')
    await vi.waitFor(() => expect(router.currentRoute.value.name).toBe('home'))

    expect(button.find('button').exists()).toBe(false)
  })
})
