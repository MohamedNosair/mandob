import { mount } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'
import OnlineIndicator from '@/shared/components/OnlineIndicator.vue'

describe('OnlineIndicator', () => {
  afterEach(() => vi.restoreAllMocks())

  it('follows the connection as it drops and returns', async () => {
    const onLine = vi.spyOn(navigator, 'onLine', 'get').mockReturnValue(true)
    const wrapper = mount(OnlineIndicator)
    expect(wrapper.text()).toBe('متصل')

    onLine.mockReturnValue(false)
    window.dispatchEvent(new Event('offline'))
    await wrapper.vm.$nextTick()
    expect(wrapper.text()).toBe('من غير نت')

    onLine.mockReturnValue(true)
    window.dispatchEvent(new Event('online'))
    await wrapper.vm.$nextTick()
    expect(wrapper.text()).toBe('متصل')
  })
})
