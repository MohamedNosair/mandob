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
    const calls = serve({ 'GET admin/store': { data: [] }, 'GET admin/products': { data: [] }, 'POST admin/products': { data: product } })
    const { wrapper } = await open('/products')
    await press(wrapper, 'ضيف منتج')
    await fill(wrapper, 'اسم المنتج', 'زيت')
    await fill(wrapper, 'الكود (اختياري)', 'P1')
    await fill(wrapper, 'السعر', typed)
    await submit(wrapper)

    expect(calls.find(({ method }) => method === 'POST')?.body).toEqual({ name: 'زيت', sku: 'P1', unit_price_minor: minor, is_active: true, restock_at_milli: null })
    expect(wrapper.find('dialog').exists()).toBe(false)
    expect(calls.filter(({ path }) => path === 'admin/products')).toHaveLength(3)
  })

  it('does not send a price it cannot read', async () => {
    const calls = serve({ 'GET admin/store': { data: [] }, 'GET admin/products': { data: [product] } })
    const { wrapper } = await open('/products')
    await wrapper.get('li button').trigger('click')
    await fill(wrapper, 'السعر', '12.555')
    await submit(wrapper)

    expect(wrapper.get('dialog [role=alert]').text()).toContain('رقم صحيح')
    expect(calls.every(({ method }) => method === 'GET')).toBe(true)
  })

  const store = (balance_milli: number) => ({ 'GET admin/store': { data: [{ product_id: 1, balance_milli }] } })

  it('counts a new product, and does not add it twice when the count is refused', async () => {
    let attempts = 0
    const calls = serve({
      'GET admin/store': { data: [] }, 'GET admin/products': { data: [] }, 'POST admin/products': { data: product }, 'PUT admin/products/1': { data: product },
      'PUT admin/store/1': () => (++attempts === 1 ? new Refusal(500) : { data: [] }),
    })
    const { wrapper } = await open('/products')
    await press(wrapper, 'ضيف منتج')
    await fill(wrapper, 'السعر', '10')
    await fill(wrapper, 'العدد في المخزن دلوقتي', '١٠٠')
    await fill(wrapper, 'نبّهني لما يوصل لـ (اختياري)', '20')
    await submit(wrapper)
    await submit(wrapper)

    expect(calls.filter(({ method }) => method !== 'GET').map(({ method, path }) => `${method} ${path}`)).toEqual(['POST admin/products', 'PUT admin/store/1', 'PUT admin/products/1', 'PUT admin/store/1'])
    expect(calls.find(({ path }) => path === 'admin/store/1')?.body).toEqual({ was_milli: null, quantity_milli: 100000 })
    expect(calls.find(({ method }) => method === 'POST')?.body).toMatchObject({ restock_at_milli: 20000 })
  })

  it.each([[12000, '30', 42000], [-3000, '10', 7000]])('adds what arrived to the %i left', async (left, arrived, total) => {
    const calls = serve({ ...store(left), 'GET admin/products': { data: [product] }, 'PUT admin/products/1': { data: product }, 'PUT admin/store/1': { data: [] } })
    const { wrapper } = await open('/products')
    await wrapper.get('li button').trigger('click')
    await fill(wrapper, 'كمية جديدة وصلت (اختياري)', arrived)
    await submit(wrapper)

    expect(calls.find(({ path }) => path === 'admin/store/1')?.body).toEqual({ was_milli: left, quantity_milli: total })
  })

  it('leaves the store alone when only the product changed', async () => {
    const calls = serve({ ...store(-3000), 'GET admin/products': { data: [product] }, 'PUT admin/products/1': { data: product } })
    const { wrapper } = await open('/products')
    await wrapper.get('li button').trigger('click')
    await submit(wrapper)

    expect(calls.some(({ path }) => path === 'admin/store/1')).toBe(false)
    expect(wrapper.find('dialog').exists()).toBe(false)
  })

  it('marks what has to be bought again, and can show that alone', async () => {
    const levels = [[1, 20000], [2, 21000], [3, 0]].map(([product_id, balance_milli]) => ({ product_id, balance_milli }))
    const limit = { ...product, restock_at_milli: 20000 }
    serve({ 'GET admin/store': { data: levels }, 'GET admin/products': { data: [limit, { ...limit, id: 2, name: 'أرز' }, { ...product, id: 3, name: 'سكر' }, { ...product, id: 4, name: 'شاي' }] } })
    const { wrapper } = await open('/products')
    expect(wrapper.findAll('main li').map((row) => row.text().includes('محتاج توفّره'))).toEqual([true, false, true, false])

    await wrapper.get('input[type=checkbox]').setValue(true)
    expect(wrapper.findAll('main li')).toHaveLength(2)
  })

  it('keeps the form open and shows the server message under its field', async () => {
    serve({ 'GET admin/store': { data: [] }, 'GET admin/products': { data: [product] }, 'PUT admin/products/1': new Refusal(422, { sku: ['الكود ده مستخدم لمنتج تاني.'] }) })
    const { wrapper } = await open('/products')
    await wrapper.get('li button').trigger('click')
    await submit(wrapper)

    const message = wrapper.get('dialog [role=alert]')
    expect(message.text()).toBe('الكود ده مستخدم لمنتج تاني.')
    expect(wrapper.get('dialog [aria-invalid=true]').attributes('aria-describedby')).toBe(message.attributes('id'))
  })

  it('finds a product however its name is spelled', async () => {
    serve({ 'GET admin/store': { data: [] }, 'GET admin/products': { data: [product, { ...product, id: 2, name: 'أرز' }] } })
    const { wrapper } = await open('/products')
    await wrapper.get('input[type=search]').setValue('ارز')

    expect(wrapper.findAll('main li')).toHaveLength(1)
  })

  it('offers to try again when the list did not load', async () => {
    let attempts = 0
    serve({ 'GET admin/store': { data: [] }, 'GET admin/products': () => (++attempts === 1 ? new Refusal(500) : { data: [product] }) })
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
