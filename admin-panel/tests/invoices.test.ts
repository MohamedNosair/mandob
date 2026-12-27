import type { VueWrapper } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { open, product, Refusal, seller, serve, settle } from './support/server'
import type { InvoiceDetails, ListedInvoice, MapInvoice } from '@/services/records'

const uuid = '11111111-1111-4111-8111-111111111111'
const invoice = {
  uuid, invoice_number: 'INV-2026-000001', device_number: 'D01-000001', customer_id: 3, customer_name: 'النور', seller_name: 'سيد', area_name: 'المعادي',
  business_date: '2026-12-26', payment_type: 'installments', payment_status: 'partial', total_minor: 21000, balance_minor: 15000, review_reasons: [],
} as const
const listed: ListedInvoice = { ...invoice, review_reasons: ['overpaid'], missing_photos: 1, location_status: 'timeout' }
const details: InvoiceDetails = {
  ...invoice, review_reasons: [], collector_name: 'سيد', issued_at: '2026-12-26T09:00:00+00:00', received_at: '2026-12-26T10:00:00+00:00', paid_at_sale_minor: 1000,
  items: [{ product_id: 1, product_name: 'زيت', quantity_milli: 2000, unit_price_minor: 10500, line_total_minor: 21000 }],
  installments: [{ due_date: '2027-01-26', amount_minor: 5000, remaining_minor: 0 }, { due_date: '2027-02-26', amount_minor: 15000, remaining_minor: 15000 }],
  payments: [{ uuid: 'pay-1', corrections: [], amount_minor: 5000, excess_minor: 0, collector_name: 'سيد', collected_at: '2026-12-26T11:00:00+00:00' }],
  corrected_at: null, refused_versions: [], corrections: [], flags: [], transfers: [], photos: [], location: { status: 'timeout', latitude: null, longitude: null, accuracy_m: null },
}
const page = (data: unknown[], extra = {}, last = 1) => ({ data, meta: { current_page: 1, last_page: last, total: data.length }, ...extra })
const list = (data: unknown[], last = 1) => page(data, { totals: { installments: { count: 1, total_minor: 21000, balance_minor: 15000 } } }, last)
const lookups = { 'GET admin/sellers': { data: [seller, { ...seller, id: 6, name: 'منى' }] }, 'GET admin/areas': { data: [{ id: 1, name: 'المعادي' }] } }

const press = async (wrapper: VueWrapper, label: string) => {
  const button = wrapper.findAll('button').filter((candidate) => candidate.text() === label).at(-1)
  if (!button) throw new Error(`No button "${label}"`)
  await button.trigger('click')
  await settle()
}
const submit = async (wrapper: VueWrapper) => {
  await wrapper.get('dialog form').trigger('submit')
  await settle()
}

afterEach(() => {
  vi.useRealTimers()
  vi.unstubAllGlobals()
})

describe('the invoice list', () => {
  it('names what is missing on an invoice', async () => {
    serve({ ...lookups, 'GET admin/invoices?page=1': list([listed]) })
    const { wrapper } = await open('/invoices')

    expect(wrapper.get('main li').text()).toContain('محتاجة مراجعة · ناقصة صور · من غير موقع')
    expect(wrapper.get('main').text()).toContain('150.00')
  })

  it('keeps the filters in the address and starts again from the first page', async () => {
    vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] })
    const calls = serve({ ...lookups, 'GET admin/invoices?page=2': list([listed], 3), 'GET admin/invoices?seller_id=5&page=1': list([listed]) })
    const { wrapper, router } = await open('/invoices?page=2')

    await wrapper.get('main details select').setValue('5')
    vi.runAllTimers()
    await settle()

    expect(router.currentRoute.value.query).toEqual({ seller_id: '5' })
    expect(calls.at(-1)?.path).toBe('admin/invoices?seller_id=5&page=1')
  })

  it('narrows the list to one type from the first screen', async () => {
    vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] })
    const calls = serve({ ...lookups, 'GET admin/invoices?page=1': list([listed]), 'GET admin/invoices?payment_type=cash&page=1': list([]) })
    const { wrapper } = await open('/invoices')

    await wrapper.get('main select[aria-label="طريقة الدفع"]').setValue('cash')
    vi.runAllTimers()
    await settle()

    expect(calls.at(-1)?.path).toBe('admin/invoices?payment_type=cash&page=1')
    expect(wrapper.get('main').text()).toContain('مفيش فواتير بالاختيارات دي.')
  })

  it("shows one customer's open invoices when opened from the debts", async () => {
    serve({
      ...lookups,
      'GET admin/debts?page=1': page([{ customer_id: 3, customer_name: 'النور', phone: null, area_name: 'المعادي', invoice_count: 2, balance_minor: 15000, overdue_minor: 700, due_today_minor: 0, overdue_since: '2026-12-20' }], { totals: { balance_minor: 15000, overdue_minor: 700, due_today_minor: 0 } }),
      'GET admin/invoices?customer_id=3&status=open&page=1': list([listed]),
    })
    const { wrapper } = await open('/debts')
    expect(wrapper.get('main li').text()).toContain('متأخر 7.00')

    await wrapper.get('main li a').trigger('click')
    await settle()
    expect(wrapper.get('main').text()).toContain('فواتير النور')
  })
})

describe('one invoice', () => {
  const answers = { [`GET admin/invoices/${uuid}`]: { data: details } }

  it('says which photos and location never arrived', async () => {
    serve(answers)
    const { wrapper } = await open(`/invoices/${uuid}`)

    expect(wrapper.findAll('figure').map((figure) => figure.text())).toEqual(['لسه ما وصلتشالفاتورة الورق', 'لسه ما وصلتشالمكان'])
    expect(wrapper.text()).toContain('اتأخر في تحديد الموقع')
  })

  it('gives directions to the place of the sale, only when it is known', async () => {
    serve({ [`GET admin/invoices/${uuid}`]: { data: { ...details, location: { status: 'captured', latitude: 30.0444, longitude: 31.2357, accuracy_m: 12 } } } })
    const { wrapper } = await open(`/invoices/${uuid}`)
    expect(wrapper.get('a[target=_blank][href*="google"]').attributes('href')).toBe('https://www.google.com/maps/dir/?api=1&destination=30.0444,31.2357')

    serve(answers)
    const { wrapper: withoutPlace } = await open(`/invoices/${uuid}`)
    expect(withoutPlace.find('a[href*="google"]').exists()).toBe(false)
  })

  it('ADR 0004 #8: does not call the photos of a cash sale late', async () => {
    serve({ [`GET admin/invoices/${uuid}`]: { data: { ...details, payment_type: 'cash' } } })
    const { wrapper } = await open(`/invoices/${uuid}`)

    expect(wrapper.findAll('figure').map((figure) => figure.text())).toEqual(['من غير صورةالفاتورة الورق', 'من غير صورةالمكان'])
  })

  it('ADR 0016: shows no photos while they are switched off', async () => {
    vi.stubEnv('VITE_INVOICE_PHOTOS', 'off')
    serve(answers)
    const { wrapper } = await open(`/invoices/${uuid}`)

    expect(wrapper.text()).toContain('اتأخر في تحديد الموقع')
    expect(wrapper.findAll('figure')).toHaveLength(0)
    vi.unstubAllEnvs()
  })

  it('sends the same id again when the answer to a collection was lost', async () => {
    let attempts = 0
    const calls = serve({ ...answers, [`POST admin/invoices/${uuid}/payments`]: () => (++attempts === 1 ? new Refusal(500) : { data: { uuid } }) })
    const { wrapper } = await open(`/invoices/${uuid}`)
    await press(wrapper, 'حصّل فلوس')
    await press(wrapper, 'المبلغ كله')
    await submit(wrapper)
    expect(wrapper.find('dialog').exists()).toBe(true)
    await submit(wrapper)

    const [first, second] = calls.filter(({ method }) => method === 'POST').map(({ body }) => body as { uuid: string; amount_minor: number })
    expect(first).toEqual(second)
    expect(first?.amount_minor).toBe(15000)
    expect(wrapper.find('dialog').exists()).toBe(false)
    expect(calls.at(-1)?.method).toBe('GET')
  })

  it.each(['', '0', 'abc'])('does not collect %j', async (typed) => {
    const calls = serve(answers)
    const { wrapper } = await open(`/invoices/${uuid}`)
    await press(wrapper, 'حصّل فلوس')
    await wrapper.get('dialog input').setValue(typed)
    await submit(wrapper)

    expect(wrapper.get('dialog [role=alert]').text()).toContain('رقم صحيح')
    expect(calls).toHaveLength(1)
  })

  it('corrects a payment, zero included, but not without an amount', async () => {
    const calls = serve({ ...answers, [`POST admin/invoices/${uuid}/payments/pay-1/corrections`]: { data: { uuid: 'pay-1' } } })
    const { wrapper } = await open(`/invoices/${uuid}`)
    await press(wrapper, 'صحّح التحصيل')
    const [amount, reason] = wrapper.findAll('dialog input')
    await reason?.setValue('ما دفعش')
    await submit(wrapper)
    expect(wrapper.get('dialog [role=alert]').text()).toContain('رقم صحيح')

    await amount?.setValue('0')
    await submit(wrapper)
    expect(calls.find(({ method }) => method === 'POST')?.body).toEqual({ was_minor: 5000, amount_minor: 0, reason: 'ما دفعش' })
    expect(wrapper.find('dialog').exists()).toBe(false)
  })

  it('shows who corrected a payment and why', async () => {
    const corrections = [{ change_minor: -4500, reason: 'صفر زيادة', admin_name: 'أسماء', corrected_at: '2026-12-26T12:00:00+00:00' }]
    serve({ [`GET admin/invoices/${uuid}`]: { data: { ...details, payments: details.payments.map((payment) => ({ ...payment, corrections })) } } })
    const { wrapper } = await open(`/invoices/${uuid}`)

    expect(wrapper.text()).toMatch(/نقص 45.00 بواسطة \W*أسماء/)
    expect(wrapper.text()).toContain('صفر زيادة')
  })

  it('ADR 0004 #9: shows when and why it was corrected, and what it was before', async () => {
    const refused = {
      refused_at: '2026-12-26T09:30:00+00:00', errors: ['العميل مش موجود.'], customer_id: 77, customer_name: 'بقالة الحاج محمود', payment_type: 'installments', total_minor: 31500, paid_minor: 1000,
      items: [{ product_id: 1, product_name: 'زيت', quantity_milli: 3000, unit_price_minor: 10500 }],
    }
    serve({ [`GET admin/invoices/${uuid}`]: { data: { ...details, corrected_at: '2026-12-26T09:45:00+00:00', refused_versions: [refused] } } })
    const { wrapper } = await open(`/invoices/${uuid}`)
    const text = wrapper.get('main').text().replace(/[\u2068\u2069]/g, '').replace(/\s+/g, ' ')

    expect(text).toContain('المندوب عدّلها')
    expect(text).toContain('العميل مش موجود.')
    expect(text).toContain('كان بقالة الحاج محمود وبقى النور')
    expect(text).toContain('كان 315.00 وبقى 210.00')
    expect(text).toContain('كان 3 × 105.00 وبقى 2 × 105.00')
    expect(text).not.toContain('كان تقسيط')
  })

  it('ADR 0013: lets the admin correct it, with a reason, from what is stored', async () => {
    const answers = { 'GET admin/products': { data: [product, { ...product, id: 2, name: 'سكر', unit_price_minor: 500 }] }, 'GET admin/areas': { data: [] } }
    const calls = serve({ ...answers, [`GET admin/invoices/${uuid}`]: { data: details }, [`PUT admin/invoices/${uuid}`]: { data: { uuid } } })
    const { wrapper, router } = await open(`/invoices/${uuid}`)
    await wrapper.get(`a[href="/invoices/${uuid}/edit"]`).trigger('click')
    await settle()

    const [quantity] = wrapper.findAll('main form input')
    await quantity?.setValue('1')
    expect(wrapper.get('main').text()).toContain('الأقساط زايدة 105.00')
    await press(wrapper, 'ضيف منتج')
    await wrapper.findAll('dialog li button').find((found) => found.text().includes('سكر'))?.trigger('click')
    await wrapper.get('main form select').setValue('cash')
    await wrapper.findAll('main form input').at(-1)?.setValue('الكمية غلط')
    await wrapper.get('main form').trigger('submit')
    await settle()

    expect(calls.find(({ method }) => method === 'PUT')?.body).toEqual({
      reason: 'الكمية غلط', seen_corrections: 0, customer_id: 3, payment_type: 'cash', down_payment_minor: 0, installments: [],
      items: [{ product_id: 1, quantity_milli: 1000, unit_price_minor: 10500 }, { product_id: 2, quantity_milli: 1000, unit_price_minor: 500 }],
    })
    expect(router.currentRoute.value.name).toBe('invoiceDetails')
  })

  it('ADR 0013: does not send a quantity it cannot read, and shows why the server refused', async () => {
    const calls = serve({
      'GET admin/products': { data: [product] }, 'GET admin/areas': { data: [] }, [`GET admin/invoices/${uuid}`]: { data: details },
      [`PUT admin/invoices/${uuid}`]: new Refusal(422, { items: ['الكمية أكبر من اللي مع المندوب.'], reason: ['السبب ناقص.'] }),
    })
    const { wrapper } = await open(`/invoices/${uuid}/edit`)
    const [quantity] = wrapper.findAll('main form input')

    await quantity?.setValue('كتير')
    await wrapper.get('main form').trigger('submit')
    expect(calls.some(({ method }) => method === 'PUT')).toBe(false)

    await quantity?.setValue('9')
    await wrapper.get('main form').trigger('submit')
    await settle()
    expect(wrapper.get('main').text()).toContain('الكمية أكبر من اللي مع المندوب.')
    expect(wrapper.get('main').text()).toContain('السبب ناقص.')
  })

  it('ADR 0013: compares each correction with the version after it', async () => {
    const version = (total_minor: number, corrected_at: string, reason: string) => ({
      corrected_at, admin_name: 'أسماء', reason, customer_id: 3, customer_name: 'النور', payment_type: 'installments', total_minor, paid_minor: 1000,
      items: [{ product_id: 1, product_name: 'زيت', quantity_milli: 2000, unit_price_minor: total_minor / 2 }], installments: details.installments,
    })
    serve({ [`GET admin/invoices/${uuid}`]: { data: { ...details, corrections: [version(42000, '2026-12-26T12:00:00+00:00', 'السعر غلط'), version(32000, '2026-12-26T13:00:00+00:00', 'السعر لسه غلط')] } } })
    const { wrapper } = await open(`/invoices/${uuid}`)
    const text = wrapper.get('main').text().replace(/[\u2068\u2069]/g, '').replace(/\s+/g, ' ')

    expect(text).toContain('أسماء عدّلها')
    expect(text).toContain('كان 420.00 وبقى 320.00')
    expect(text).toContain('كان 320.00 وبقى 210.00')
  })

  it('explains why it needs a review and reports only the reasons on screen', async () => {
    const flag = { reviewed_at: null, reviewer_name: null }
    const calls = serve({
      [`GET admin/invoices/${uuid}`]: { data: { ...details, flags: [
        { ...flag, reason: 'exceeds_stock', details: [{ product_id: 1, missing_milli: 1500 }] },
        { ...flag, reason: 'overpaid', details: [{ excess_minor: 400 }] },
        { reason: 'device_clock_ahead', details: null, reviewed_at: '2026-12-26T09:00:00+00:00', reviewer_name: 'أسماء' },
      ] } },
      [`PUT admin/invoices/${uuid}/review`]: { data: { uuid } },
    })
    const { wrapper } = await open(`/invoices/${uuid}`)
    expect(wrapper.text()).toMatch(/زيت\W*: زيادة 1.5 عن العهدة/)
    expect(wrapper.text()).toContain('زيادة 4.00')
    expect(wrapper.text()).toMatch(/راجعها \W*أسماء/)

    await press(wrapper, 'راجعتها')
    expect(calls.find(({ method }) => method === 'PUT')?.body).toEqual({ reasons: ['exceeds_stock', 'overpaid'] })
  })
})

describe("moving a seller's invoices", () => {
  it('warns about the old phone and moves to the chosen seller', async () => {
    const calls = serve({ ...lookups, 'GET admin/sellers/5/open-invoices': { data: { count: 3, balance_minor: 9000, phones: [] } }, 'POST admin/invoice-transfers': { data: { moved: 3 } } })
    const { wrapper } = await open('/sellers')
    await wrapper.findAll('article button').find((button) => button.text() === 'انقل فواتيره')?.trigger('click')
    await settle()
    expect(wrapper.get('dialog').text()).toContain('يعمل مزامنة الأول')
    expect(wrapper.findAll('dialog option:not([disabled])').map((option) => option.text())).toEqual(['منى'])

    await wrapper.get('dialog select').setValue('6')
    await submit(wrapper)
    expect(calls.find(({ method }) => method === 'POST')?.body).toEqual({ from_seller_id: 5, to_seller_id: 6 })
    expect(wrapper.find('dialog').exists()).toBe(false)
  })

  it('has nothing to offer when no invoice is open', async () => {
    serve({ ...lookups, 'GET admin/sellers/5/open-invoices': { data: { count: 0, balance_minor: 0, phones: [] } } })
    const { wrapper } = await open('/sellers')
    await wrapper.findAll('article button').find((button) => button.text() === 'انقل فواتيره')?.trigger('click')
    await settle()

    expect(wrapper.get('dialog').text()).toContain('مفيش فواتير عليها فلوس')
    expect(wrapper.find('dialog form').exists()).toBe(false)
  })
})

describe('the map', () => {
  it('puts invoices of one spot under one marker and shows its photos', async () => {
    const at = (id: string, latitude: number): MapInvoice => ({ ...invoice, review_reasons: [], uuid: id, latitude, longitude: 31.2357 })
    const photo = { type: 'place', url: 'https://files.test/place.webp', captured_at: '2026-12-26T09:00:00+00:00' }
    serve({
      ...lookups,
      'GET admin/map?page=1': { data: { points: [at('a', 30.04441), at('b', 30.04442), at('c', 30.1)], without_location: 2, is_cut: false } },
      'GET admin/invoices/a': { data: { ...details, uuid: 'a', photos: [photo] } },
    })
    const { wrapper } = await open('/map')
    const markers = wrapper.findAll('.map-pin')
    expect(markers.map((pin) => pin.text())).toEqual(['2', ''])
    expect(wrapper.text()).toContain('فاتورتين من غير موقع')

    await markers[0]?.trigger('click')
    await settle()
    expect(wrapper.get('article').text()).toContain('فاتورتين في نفس المكان')
    expect(wrapper.get('article img').attributes('src')).toBe(photo.url)
  })
})

it("keeps a phone's bar to four sections and more", async () => {
  serve({})
  const { wrapper } = await open('/more')
  const [side, bar] = wrapper.findAll('nav')

  expect(side?.findAll('li')).toHaveLength(8)
  expect(bar?.findAll('li').map((item) => item.text())).toEqual(['العهدة', 'الفواتير', 'المديونيات', 'الخريطة', 'المزيد'])
  expect(wrapper.findAll('main li').map((item) => item.text())).toEqual(['المناديب', 'المنتجات', 'العملاء', 'المناطق', 'حسابي', 'تسجيل خروج'])
})
