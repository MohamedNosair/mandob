import { afterEach, describe, expect, it, vi } from 'vitest'
import { open, product, Refusal, seller, serve, settle } from './support/server'

const line = { product_id: 1, product_name: 'زيت', assigned_milli: 12500, sold_milli: 2500, returned_milli: 0, short_milli: 0, balance_milli: 10000 }
const custody = { id: 1, seller_id: 5, seller_name: 'سيد', date: '2026-12-27', is_closed: false, notes: null, settlement: null, lines: [line] }
const details = { ...custody, today: '2026-12-27', cash_due_minor: 15000, seller_phones: [{ invoice_prefix: 'D07', last_seen_at: '2026-12-27T09:00:00Z' }, { invoice_prefix: 'D08', last_seen_at: null }], changes: [] }
const other = { ...seller, id: 6, name: 'منى' }
const stopped = { ...seller, id: 7, name: 'علي', is_active: false }
const day = (date: string, custodies: unknown[], unsettled: unknown[] = []) => ({ data: { date, today: '2026-12-27', custodies, unsettled } })

describe('custody', () => {
  afterEach(() => vi.unstubAllGlobals())

  it('shows who still waits today, and what the others sold and have left', async () => {
    serve({ 'GET admin/custodies': day('2026-12-27', [custody]), 'GET admin/sellers': { data: [seller, other, stopped] } })
    const { wrapper } = await open('/')

    expect(wrapper.findAll('main li').map((item) => item.text())).toEqual([expect.stringContaining('منى')])
    expect(wrapper.findAll('td').map((cell) => cell.text())).toEqual(['12.5', '2.5', '10'])
  })

  it('shows the money each seller carries and where it came from, today only', async () => {
    const cash = { seller_id: 5, seller_name: 'سيد', cash_sales_minor: 2100, down_payments_minor: 600, collections_minor: 1000, total_minor: 3700 }
    serve({
      'GET admin/custodies': day('2026-12-27', []), 'GET admin/custodies?date=2026-12-20': day('2026-12-20', []), 'GET admin/sellers': { data: [seller] },
      'GET admin/seller-cash': { data: [cash, { ...cash, seller_id: 6, seller_name: 'منى', total_minor: 300 }] },
    })
    const { wrapper } = await open('/')

    expect(wrapper.get('[aria-labelledby=seller-cash]').text()).toContain('40.00')
    expect(wrapper.get('article').findAll('dd').map((amount) => amount.text())).toEqual(['21.00', '6.00', '10.00'])

    const input = wrapper.get<HTMLInputElement>('input[type=date]')
    input.element.value = '2026-12-20'
    await input.trigger('change')
    await settle()
    expect(wrapper.find('[aria-labelledby=seller-cash]').exists()).toBe(false)
  })

  it('offers no handover on an earlier day', async () => {
    serve({ 'GET admin/custodies': day('2026-12-27', []), 'GET admin/custodies?date=2026-12-20': day('2026-12-20', []), 'GET admin/sellers': { data: [seller] } })
    const { wrapper } = await open('/')
    const input = wrapper.get<HTMLInputElement>('input[type=date]')
    input.element.value = '2026-12-20'
    await input.trigger('change')
    await settle()

    expect(wrapper.text()).toContain('مفيش عهدة اتسلمت')
    expect(wrapper.findAll('main li')).toHaveLength(0)
  })

  it('asks to settle an earlier custody before handing over a new one', async () => {
    serve({ 'GET admin/custodies': day('2026-12-27', [], [{ ...custody, date: '2026-12-26' }]), 'GET admin/sellers': { data: [seller] } })
    const { wrapper } = await open('/')

    expect(wrapper.get('main li a').attributes('href')).toBe('/custody/1/settle')
  })

  it("lists a seller's custodies and names what was short", async () => {
    const closed = (id: number, received: number, short: number) => ({ ...custody, id, is_closed: true, settlement: { cash_expected_minor: 5000, cash_received_minor: received, notes: null }, lines: [{ ...line, short_milli: short }] })
    serve({ 'GET admin/sellers/5/custodies?page=1': { data: [custody, closed(2, 4000, 500), closed(3, 5000, 0)], meta: { current_page: 1, last_page: 1, total: 3 }, seller_name: 'سيد' } })
    const { wrapper } = await open('/sellers/5/custodies')

    expect(wrapper.get('h1').text()).toBe('عهدات سيد')
    const rows = wrapper.findAll('main li').map((row) => row.text())
    expect(rows[0]).toContain('لسه ما اتسوّتش')
    expect(rows[1]).toMatch(/عجز في الكاش 10.00.*عجز في منتج واحد/)
    expect(rows[2]).toContain('من غير عجز')
  })

  describe('handing over', () => {
    const answers = { 'GET admin/store': { data: [{ product_id: 1, balance_milli: 10000 }] }, 'GET admin/sellers': { data: [seller] }, 'GET admin/products': { data: [product, { ...product, id: 2, name: 'سكر' }, { ...product, id: 3, name: 'شاي', is_active: false }] } }
    async function type(quantities: string[], extra: Record<string, unknown> = {}) {
      const calls = serve({ ...answers, ...extra })
      const { wrapper, router } = await open('/custody/new/5')
      const inputs = wrapper.findAll('main li input')
      for (const [index, text] of quantities.entries()) await inputs[index]?.setValue(text)
      const button = (label: string) => wrapper.findAll('button').filter((candidate) => candidate.text() === label).at(-1)
      return { calls, wrapper, router, button }
    }

    it('sends only the products that were given, after a second look', async () => {
      const { calls, router, wrapper, button } = await type(['12.5', ''], { 'POST admin/custodies': day('2026-12-27', []), 'GET admin/custodies': day('2026-12-27', []) })
      expect(wrapper.findAll('main li input')).toHaveLength(2)

      await button('راجع العهدة')?.trigger('click')
      expect(calls.some(({ method }) => method === 'POST')).toBe(false)
      await button('سلّم العهدة')?.trigger('click')
      await settle()

      expect(calls.find(({ method }) => method === 'POST')?.body).toEqual({ seller_id: 5, notes: null, items: [{ product_id: 1, quantity_milli: 12500 }] })
      expect(router.currentRoute.value.name).toBe('custody')
    })

    it.each([[['', '0'], false], [['abc', '5'], true]])('cannot go on with %j', async (quantities, isUnreadable) => {
      const { wrapper, button } = await type(quantities)

      expect(button('راجع العهدة')?.attributes('disabled')).toBeDefined()
      expect(wrapper.find('[role=alert]').exists()).toBe(isUnreadable)
    })

    it('warns when more is given than the store holds, without standing in the way', async () => {
      const { wrapper, button } = await type(['10'])
      expect(wrapper.text()).toContain('في المخزن: 10')
      await wrapper.get('main li input').setValue('11')

      expect(wrapper.text()).toContain('أكتر من اللي في المخزن: 10')
      expect(button('راجع العهدة')?.attributes('disabled')).toBeUndefined()
    })

    it('explains a refusal and keeps what was typed', async () => {
      const { wrapper, button } = await type(['3'], { 'POST admin/custodies': new Refusal(422, { seller_id: ['المندوب ده استلم عهدة النهارده.'] }) })
      await button('راجع العهدة')?.trigger('click')
      await button('سلّم العهدة')?.trigger('click')
      await settle()

      expect(wrapper.get('dialog [role=alert]').text()).toBe('المندوب ده استلم عهدة النهارده.')
      expect(wrapper.get<HTMLInputElement>('main li input').element.value).toBe('3')
    })
  })

  const press = async (wrapper: Awaited<ReturnType<typeof open>>['wrapper'], label: string) => {
    await wrapper.findAll('button').filter((button) => button.text() === label).at(-1)?.trigger('click')
    await settle()
  }

  it('sends only the corrected quantities, with what was seen before', async () => {
    const calls = serve({
      'GET admin/custodies/1': { data: details },
      'GET admin/products': { data: [product, { ...product, id: 2, name: 'سكر' }, { ...product, id: 3, name: 'شاي' }] },
      'PUT admin/custodies/1/items': { data: details },
    })
    const { wrapper, router } = await open('/custody/1/edit')
    const inputs = wrapper.findAll<HTMLInputElement>('main li input')
    expect(inputs.map(({ element }) => element.value)).toEqual(['12.5', '', ''])
    expect(wrapper.text()).toContain('مفيش تعديلات')

    await inputs[0]?.setValue('')
    await inputs[1]?.setValue('4')
    await press(wrapper, 'راجع العهدة')
    await press(wrapper, 'احفظ التعديل')

    expect(calls.find(({ method }) => method === 'PUT')?.body).toEqual({ items: [{ product_id: 1, was_milli: 12500, quantity_milli: 0 }, { product_id: 2, was_milli: 0, quantity_milli: 4000 }] })
    expect(router.currentRoute.value.name).toBe('custodyDetails')
  })

  describe('settling', () => {
    async function count(goods: string, cash: string, answer: unknown = { data: details }) {
      const calls = serve({ 'GET admin/custodies/1': { data: details }, 'POST admin/custodies/1/settlement': answer })
      const { wrapper } = await open('/custody/1/settle')
      const [goodsInput, cashInput] = wrapper.findAll('main input')
      await goodsInput?.setValue(goods)
      await cashInput?.setValue(cash)
      return { calls, wrapper }
    }

    it('shows every phone of the seller, so one that synced does not hide another', async () => {
      serve({ 'GET admin/custodies/1': { data: details } })
      const { wrapper } = await open('/custody/1/settle')
      const phones = wrapper.findAll('.notice li').map((item) => item.text())

      expect(phones).toHaveLength(2)
      expect(phones[0]).toMatch(/D07.*آخر اتصال/s)
      expect(phones[1]).toMatch(/D08.*مش داخل دلوقتي/s)
    })

    it('shows the differences and sends the count with what was expected', async () => {
      const { calls, wrapper } = await count('9', '149.5')
      expect(wrapper.text()).toContain('ناقص 1')
      expect(wrapper.text()).toContain('ناقص 0.50')

      await press(wrapper, 'سوّي العهدة')
      expect(wrapper.get('dialog').text()).toContain('ناقص 0.50')
      await press(wrapper, 'سوّي العهدة')
      expect(calls.find(({ method }) => method === 'POST')?.body).toEqual({
        items: [{ product_id: 1, expected_milli: 10000, returned_milli: 9000 }], cash_expected_minor: 15000, cash_received_minor: 14950, notes: null,
      })
    })

    it.each([['10', ''], ['', '150'], ['10', 'abc']])('waits for a full count (goods %j, cash %j)', async (goods, cash) => {
      const { wrapper } = await count(goods, cash)

      expect(wrapper.findAll('button').filter((button) => button.text() === 'سوّي العهدة').at(-1)?.attributes('disabled')).toBeDefined()
    })

    it('loads the new figures after the server refused the old ones', async () => {
      const { calls, wrapper } = await count('10', '150', new Refusal(422, { custody: ['الأرقام اتغيّرت.'] }))
      await press(wrapper, 'سوّي العهدة')
      await press(wrapper, 'سوّي العهدة')
      expect(wrapper.get('dialog [role=alert]').text()).toBe('الأرقام اتغيّرت.')

      await press(wrapper, 'إلغاء')
      expect(calls.filter(({ method }) => method === 'GET')).toHaveLength(2)
    })
  })
})
