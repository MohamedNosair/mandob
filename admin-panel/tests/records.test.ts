import type { VueWrapper } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { open, product, Refusal, seller, serve, settle } from './support/server'

const press = async (wrapper: VueWrapper, label: string) => {
  const button = wrapper.findAll('button').filter((candidate) => candidate.text() === label).at(-1)
  if (!button) throw new Error(`No button "${label}"`)
  await button.trigger('click')
  await settle()
}
const fill = async (wrapper: VueWrapper, label: string, value: string) => {
  const id = wrapper.findAll('dialog label').find((candidate) => candidate.text() === label)?.attributes('for')
  await wrapper.get(`[id="${id}"]`).setValue(value)
}
const submit = async (wrapper: VueWrapper) => {
  await wrapper.get('dialog form').trigger('submit')
  await settle()
}

afterEach(() => vi.unstubAllGlobals())

describe('products', () => {
  it.each([['72.5', 7250], ['٧٢٫٥', 7250], ['100', 10000]])('sends the price %s in whole piastres', async (typed, minor) => {
    const calls = serve({ 'GET admin/products': { data: [] }, 'POST admin/products': { data: product } })
    const { wrapper } = await open('/products')
    await press(wrapper, 'ضيف منتج')
    await fill(wrapper, 'اسم المنتج', 'زيت')
    await fill(wrapper, 'الكود', 'P1')
    await fill(wrapper, 'السعر', typed)
    await submit(wrapper)

    expect(calls.find(({ method }) => method === 'POST')?.body).toEqual({ name: 'زيت', sku: 'P1', unit_price_minor: minor, is_active: true })
    expect(wrapper.find('dialog').exists()).toBe(false)
    expect(calls.filter(({ method }) => method === 'GET')).toHaveLength(2)
  })

  it('does not send a price it cannot read', async () => {
    const calls = serve({ 'GET admin/products': { data: [product] } })
    const { wrapper } = await open('/products')
    await wrapper.get('li button').trigger('click')
    await fill(wrapper, 'السعر', '12.555')
    await submit(wrapper)

    expect(wrapper.get('dialog [role=alert]').text()).toContain('رقم صحيح')
    expect(calls).toHaveLength(1)
  })

  it('keeps the form open and shows the server message under its field', async () => {
    serve({ 'GET admin/products': { data: [product] }, 'PUT admin/products/1': new Refusal(422, { sku: ['الكود ده مستخدم لمنتج تاني.'] }) })
    const { wrapper } = await open('/products')
    await wrapper.get('li button').trigger('click')
    await submit(wrapper)

    const message = wrapper.get('dialog [role=alert]')
    expect(message.text()).toBe('الكود ده مستخدم لمنتج تاني.')
    expect(wrapper.get('dialog [aria-invalid=true]').attributes('aria-describedby')).toBe(message.attributes('id'))
  })

  it('finds a product however its name is spelled', async () => {
    serve({ 'GET admin/products': { data: [product, { ...product, id: 2, name: 'أرز' }] } })
    const { wrapper } = await open('/products')
    await wrapper.get('input[type=search]').setValue('ارز')

    expect(wrapper.findAll('main li')).toHaveLength(1)
  })

  it('offers to try again when the list did not load', async () => {
    let attempts = 0
    serve({ 'GET admin/products': () => (++attempts === 1 ? new Refusal(500) : { data: [product] }) })
    const { wrapper } = await open('/products')
    await press(wrapper, 'جرّب تاني')

    expect(wrapper.text()).toContain('زيت')
    expect(wrapper.find('[role=alert]').exists()).toBe(false)
  })
})

describe('sellers', () => {
  it('asks before stopping a seller, and does nothing on cancel', async () => {
    const calls = serve({ 'GET admin/sellers': { data: [seller] }, 'PUT admin/sellers/5/status': { data: seller } })
    const { wrapper } = await open('/sellers')

    await press(wrapper, 'وقّف الحساب')
    await press(wrapper, 'إلغاء')
    expect(calls).toHaveLength(1)

    await wrapper.findAll('article button').find((button) => button.text() === 'وقّف الحساب')?.trigger('click')
    await press(wrapper, 'وقّف الحساب')
    expect(calls[1]).toMatchObject({ method: 'PUT', body: { is_active: false } })
  })

  it('warns that revoking a phone loses what it has not sent', async () => {
    const calls = serve({ 'GET admin/sellers': { data: [seller] }, 'DELETE admin/devices/9': { data: { revoked: true } } })
    const { wrapper } = await open('/sellers')
    await press(wrapper, 'الغي الموبايل')
    expect(wrapper.get('dialog').text()).toContain('مش هتترفع')

    await press(wrapper, 'الغي الموبايل')
    expect(calls[1]?.method).toBe('DELETE')
  })

  it('does not offer a new password for a stopped account', async () => {
    serve({ 'GET admin/sellers': { data: [{ ...seller, is_active: false }] } })
    const { wrapper } = await open('/sellers')

    expect(wrapper.get('article').text()).not.toContain('غيّر الباسورد')
  })
})

describe('customers', () => {
  const customer = { id: 3, area_id: 1, name: 'النور', phone: null, address: null, is_active: true, needs_review: true }
  const page = (data: unknown[], last = 1) => ({ data, meta: { current_page: 1, last_page: last, total: data.length } })

  it('ignores the slow answer of an earlier search', async () => {
    vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] })
    let answerFirst: (value: unknown) => void = () => undefined
    serve({
      'GET admin/areas': { data: [{ id: 1, name: 'المعادي' }] },
      'GET admin/customers?page=1': page([customer]),
      'GET admin/customers?page=1&search=a': () => new Promise((resolve) => (answerFirst = resolve)),
      'GET admin/customers?page=1&search=ab': page([{ ...customer, name: 'الجديد' }]),
    })
    const { wrapper } = await open('/customers')
    for (const text of ['a', 'ab']) {
      await wrapper.get('input[type=search]').setValue(text)
      vi.runAllTimers()
      await settle()
    }
    answerFirst(page([{ ...customer, name: 'القديم' }]))
    await settle()
    vi.useRealTimers()

    expect(wrapper.text()).toContain('الجديد')
    expect(wrapper.text()).not.toContain('القديم')
  })

  it('merges a customer into the one chosen, and never offers itself', async () => {
    const list = page([customer, { ...customer, id: 4, name: 'النور الأصلي', needs_review: false }])
    const calls = serve({ 'GET admin/areas': { data: [{ id: 1, name: 'المعادي' }] }, 'GET admin/customers?page=1': list, 'GET admin/customers?page=1&search=': list, 'POST admin/customers/3/merge': { data: { id: 4 } } })
    const { wrapper } = await open('/customers')
    await wrapper.get('main li button').trigger('click')
    await press(wrapper, 'العميل ده متسجل مرتين؟')
    expect(wrapper.findAll('dialog li')).toHaveLength(1)

    await wrapper.get('dialog li button').trigger('click')
    expect(wrapper.get('dialog').text()).toContain('مش هينفع يترجع فيه')
    await submit(wrapper)
    expect(calls.find(({ method }) => method === 'POST')?.body).toEqual({ into_id: 4 })
    expect(wrapper.find('dialog').exists()).toBe(false)
  })

  it('sends empty optional fields as nothing', async () => {
    const calls = serve({ 'GET admin/areas': { data: [{ id: 1, name: 'المعادي' }] }, 'GET admin/customers?page=1': page([customer]), 'PUT admin/customers/3': { data: customer } })
    const { wrapper } = await open('/customers')
    await wrapper.get('main li button').trigger('click')
    expect(wrapper.get('dialog').text()).toContain('مندوب ضاف العميل ده')
    await submit(wrapper)

    expect(calls.find(({ method }) => method === 'PUT')?.body).toEqual({ name: 'النور', area_id: 1, phone: null, address: null, is_active: true })
  })
})
