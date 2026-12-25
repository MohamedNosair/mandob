import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import { createMemoryHistory } from 'vue-router'
import BottomNavigation from '@/app/BottomNavigation.vue'
import { createAppRouter } from '@/app/router'

describe('navigation', () => {
  it('shows the four main tabs in order', () => {
    const wrapper = mount(BottomNavigation, { global: { plugins: [createAppRouter(createMemoryHistory())] } })

    expect(wrapper.findAll('a').map((link) => link.text())).toEqual(['الرئيسية', 'فاتورة جديدة', 'الفواتير', 'المزامنة'])
  })

  it('sends an unknown address to the home page', async () => {
    const router = createAppRouter(createMemoryHistory())
    await router.push('/nowhere')

    expect(router.currentRoute.value.name).toBe('home')
  })
})
