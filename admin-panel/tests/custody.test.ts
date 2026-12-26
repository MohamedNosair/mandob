import { afterEach, describe, expect, it, vi } from 'vitest'
import { open, product, Refusal, seller, serve, settle } from './support/server'

const line = { product_id: 1, product_name: 'زيت', assigned_milli: 12500, balance_milli: 10000 }
const custody = { id: 1, seller_id: 5, seller_name: 'سيد', status: 'open', notes: null, lines: [line] }
const other = { ...seller, id: 6, name: 'منى' }
const stopped = { ...seller, id: 7, name: 'علي', is_active: false }
const day = (date: string, custodies: unknown[]) => ({ data: { date, today: '2026-12-27', custodies } })

describe('custody', () => {
  afterEach(() => vi.unstubAllGlobals())

  it('shows who still waits today, and what the others sold and have left', async () => {
    serve({ 'GET admin/custodies': day('2026-12-27', [custody]), 'GET admin/sellers': { data: [seller, other, stopped] } })
    const { wrapper } = await open('/')

    expect(wrapper.findAll('main li').map((item) => item.text())).toEqual([expect.stringContaining('منى')])
    expect(wrapper.findAll('td').map((cell) => cell.text())).toEqual(['12.5', '2.5', '10'])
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

  describe('handing over', () => {
    const answers = { 'GET admin/sellers': { data: [seller] }, 'GET admin/products': { data: [product, { ...product, id: 2, name: 'سكر' }, { ...product, id: 3, name: 'شاي', is_active: false }] } }
    async function type(quantities: string[], extra: Record<string, unknown> = {}) {
      const calls = serve({ ...answers, ...extra })
      const { wrapper, router } = await open('/custody/5')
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

    it('explains a refusal and keeps what was typed', async () => {
      const { wrapper, button } = await type(['3'], { 'POST admin/custodies': new Refusal(422, { seller_id: ['المندوب ده استلم عهدة النهارده.'] }) })
      await button('راجع العهدة')?.trigger('click')
      await button('سلّم العهدة')?.trigger('click')
      await settle()

      expect(wrapper.get('dialog [role=alert]').text()).toBe('المندوب ده استلم عهدة النهارده.')
      expect(wrapper.get<HTMLInputElement>('main li input').element.value).toBe('3')
    })
  })
})
