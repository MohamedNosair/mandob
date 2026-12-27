import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory } from 'vue-router'
import { giveStock, makeInvoice, makeSale } from '../support/factories'
import { createAppRouter } from '@/app/router'
import { db } from '@/db'
import type { Receivable } from '@/db/types'
import CollectPage from '@/features/collections/CollectPage.vue'
import { describeDebt, findDebt, openDebts } from '@/features/collections/debts'
import { MoreThanOwed, recordPayment } from '@/features/collections/recordPayment'
import { cashInHand } from '@/features/home/cashInHand'
import { createInvoice } from '@/features/invoices/createInvoice'
import { pullRouteData } from '@/features/sync/pullRouteData'
import { pushPayments } from '@/features/sync/pushPayments'
import { refusedItems, sendAgain } from '@/features/sync/refusedItems'
import type { SyncApi } from '@/features/sync/syncApi'
import { businessDate } from '@/shared/format'

const TODAY = '2026-12-26'

/** 21.00: 1.00 paid at the sale, then two installments of 10.00. */
const makeReceivable = (overrides: Partial<Receivable> = {}): Receivable => ({
  uuid: crypto.randomUUID(),
  device_number: 'D07-000001',
  customer_name: 'كشك المحطة',
  business_date: '2026-11-26',
  total_minor: 2100,
  paid_minor: 100,
  installments: [{ due_date: '2026-12-20', amount_minor: 1000 }, { due_date: '2027-01-20', amount_minor: 1000 }],
  ...overrides,
})

describe('what a customer owes', () => {
  it.each([
    [0, [1000, 1000], '2026-12-20', 1000],
    [400, [600, 1000], '2026-12-20', 600],
    [1300, [0, 700], '2027-01-20', 700],
    [2000, [0, 0], null, 0],
  ])('covers the oldest installment first: %i collected', (collected, left, next_due, suggested_minor) => {
    const debt = describeDebt(makeReceivable(), collected, TODAY)

    expect(debt.schedule.map((installment) => installment.left_minor)).toEqual(left)
    expect(debt).toMatchObject({ next_due, suggested_minor, left_minor: 2000 - collected })
  })

  it('asks for everything overdue at once', () => {
    expect(describeDebt(makeReceivable(), 0, '2027-02-01').suggested_minor).toBe(2000)
  })

  it('asks for the whole amount of a deferred invoice', () => {
    expect(describeDebt(makeReceivable({ installments: [], paid_minor: 0 }), 0, TODAY)).toMatchObject({ next_due: null, suggested_minor: 2100 })
  })
})

describe('collecting offline', () => {
  beforeEach(async () => {
    setActivePinia(createPinia())
    await Promise.all(db.tables.map((table) => table.clear()))
  })

  const makeApi = (sendPayments: SyncApi['sendPayments']) => ({ sendPayments }) as SyncApi
  const accept = vi.fn<SyncApi['sendPayments']>(async (payments) => payments.map(({ uuid }) => ({ uuid, status: 'created' })))
  const leftOn = async (uuid: string) => (await findDebt(db, uuid, TODAY))?.left_minor

  async function addDebt(overrides: Partial<Receivable> = {}) {
    const receivable = makeReceivable(overrides)
    await db.receivables.add(receivable)
    return receivable.uuid
  }

  it('lists the longest overdue first and invoices without a date last', async () => {
    await addDebt({ customer_name: 'later', installments: [{ due_date: '2027-05-01', amount_minor: 2000 }] })
    await addDebt({ customer_name: 'deferred', installments: [] })
    await addDebt({ customer_name: 'overdue' })
    await addDebt({ customer_name: 'paid', paid_minor: 2100 })

    expect((await openDebts(db, TODAY)).map((debt) => debt.customer_name)).toEqual(['overdue', 'later', 'deferred'])
  })

  it('refuses more than the customer owes, also when two taps race', async () => {
    const uuid = await addDebt()
    await expect(recordPayment(db, uuid, 2001)).rejects.toThrow(MoreThanOwed)
    await expect(recordPayment(db, uuid, 0)).rejects.toThrow(MoreThanOwed)

    const taps = await Promise.allSettled([recordPayment(db, uuid, 2000), recordPayment(db, uuid, 2000)])
    expect(taps.map((tap) => tap.status).sort()).toEqual(['fulfilled', 'rejected'])
    expect(await leftOn(uuid)).toBe(0)
  })

  it('makes a credit sale collectable at once, and a cash sale not', async () => {
    await giveStock(db)
    const line = { product_id: 10, product_name: 'منتج', unit_price_minor: 1050, quantity_milli: 1000 }
    await createInvoice(db, makeSale({ lines: [line] }))
    const deferred = await createInvoice(db, makeSale({ lines: [line], payment_type: 'deferred' }))

    expect((await openDebts(db, TODAY)).map((debt) => [debt.uuid, debt.left_minor])).toEqual([[deferred.uuid, 1050]])
  })

  it('counts cash sales, down payments and collections as cash in hand', async () => {
    const today = businessDate()
    await db.invoices.bulkAdd([makeInvoice({ device_number: 'a', business_date: today }), makeInvoice({ device_number: 'b', business_date: today, paid_minor: 300 }), makeInvoice({ device_number: 'c', business_date: '2020-01-01' })])
    await recordPayment(db, await addDebt(), 500)

    expect(await cashInHand(db, today)).toBe(2100 + 300 + 500)
  })

  it('keeps the debt right before, during and after sending', async () => {
    const uuid = await addDebt()
    await recordPayment(db, uuid, 1000)
    expect(await leftOn(uuid)).toBe(1000)

    await expect(pushPayments(db, makeApi(() => Promise.reject(new Error('dropped'))))).rejects.toThrow()
    expect(await leftOn(uuid)).toBe(1000)

    await pushPayments(db, makeApi(accept))
    expect(await leftOn(uuid)).toBe(1000)
    expect((await db.payments.toArray())[0]?.sync_status).toBe('synced')

    await pushPayments(db, makeApi(accept))
    expect(accept).toHaveBeenCalledTimes(1)
  })

  it('holds a payment back until its invoice is on the server', async () => {
    const invoice = makeInvoice()
    await db.invoices.add(invoice)
    await recordPayment(db, await addDebt({ uuid: invoice.uuid }), 500)
    const send = vi.fn(accept)
    await pushPayments(db, makeApi(send))
    expect(send).not.toHaveBeenCalled()

    await db.invoices.update(invoice.uuid, { sync_status: 'synced' })
    await pushPayments(db, makeApi(send))
    expect(send).toHaveBeenCalledTimes(1)
  })

  it('shows a refused payment and sends it again on request', async () => {
    const uuid = await addDebt()
    await recordPayment(db, uuid, 500)
    await pushPayments(db, makeApi(async ([payment]) => [{ uuid: payment?.uuid ?? '', status: 'rejected', errors: { invoice_uuid: ['مش بتاعتك'] } }]))

    const [refused] = await refusedItems(db)
    expect(refused).toMatchObject({ kind: 'payment', customer_name: 'كشك المحطة', reason: 'مش بتاعتك' })
    expect(await leftOn(uuid)).toBe(1500)

    if (refused) await sendAgain(db, refused)
    expect((await db.payments.toArray())[0]?.sync_status).toBe('pending')
  })

  it('replaces the debts with the server list but keeps those it has not seen', async () => {
    const unsent = makeInvoice()
    await db.invoices.add(unsent)
    await addDebt({ uuid: unsent.uuid, customer_name: 'unsent' })
    await addDebt({ customer_name: 'paid elsewhere' })
    const fromServer = makeReceivable({ customer_name: 'from server' })
    await pullRouteData(db, { fetchRouteData: async () => ({ data: { products: [], customers: [], areas: [], custody: null, open_invoices: [fromServer], latest_invoices: [], latest_collections: [] }, etag: null }) } as unknown as SyncApi)

    expect((await db.receivables.toArray()).map((debt) => debt.customer_name).sort()).toEqual(['from server', 'unsent'])
  })

  describe('the collect screen', () => {
    beforeEach(() => vi.stubGlobal('fetch', vi.fn(() => Promise.reject(new TypeError('Failed to fetch')))))
    afterEach(() => vi.unstubAllGlobals())

    async function open(uuid: string) {
      const page = mount(CollectPage, { props: { uuid }, global: { plugins: [createAppRouter(createMemoryHistory())] } })
      await vi.waitFor(() => expect(page.find('input').exists()).toBe(true))
      await flushPromises()
      return page
    }

    it('suggests what is due and saves it', async () => {
      const uuid = await addDebt()
      const page = await open(uuid)
      expect(page.get('input').element.value).toBe('10')

      await page.get('footer button').trigger('click')
      await vi.waitFor(() => expect(page.text()).toContain('اتسجل 10.00'))
      expect(page.text()).toContain('فاضل على العميل 10.00')
      expect((await db.payments.toArray()).map((payment) => payment.amount_minor)).toEqual([1000])
    })

    it('does not let the seller type more than the debt', async () => {
      const page = await open(await addDebt())
      await page.get('input').setValue('٢٠٫٠١')

      expect(page.get('[role=alert]').text()).toContain('أكبر من الباقي')
      expect(page.get('footer button').attributes('disabled')).toBeDefined()
    })
  })
})
