import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it } from 'vitest'
import { createMemoryHistory } from 'vue-router'
import BottomNavigation from '@/app/BottomNavigation.vue'
import { createAppRouter } from '@/app/router'
import { useSessionStore } from '@/features/auth/sessionStore'

const session = { token: 't', invoice_prefix: 'D01', user: { id: 1, name: 'سيد', phone: '+201012345678', role: 'seller' } }

describe('navigation', () => {
  beforeEach(() => setActivePinia(createPinia()))

  it('shows the four main tabs in order', () => {
    const wrapper = mount(BottomNavigation, { global: { plugins: [createAppRouter(createMemoryHistory())] } })

    expect(wrapper.findAll('a').map((link) => link.text())).toEqual(['الرئيسية', 'فاتورة جديدة', 'الفواتير', 'المزامنة'])
  })

  it('sends a visitor without a session to the login page', async () => {
    const router = createAppRouter(createMemoryHistory())
    await router.push('/invoices')

    expect(router.currentRoute.value.name).toBe('login')
  })

  it('sends a logged-in seller home from the login page and from unknown addresses', async () => {
    useSessionStore().session = session
    const router = createAppRouter(createMemoryHistory())

    for (const path of ['/login', '/nowhere']) {
      await router.push(path)
      expect(router.currentRoute.value.name).toBe('home')
    }
  })
})
