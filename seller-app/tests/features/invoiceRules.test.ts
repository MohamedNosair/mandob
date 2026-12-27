import { describe, expect, it, vi } from 'vitest'
import { makePhoto, makeSale } from '../support/factories'
import { isStepComplete, stepsOfSale, stepToResume } from '@/features/invoices/draft'
import { fitToStock } from '@/features/invoices/fitToStock'
import { addMonths, lineTotal, splitInstallments } from '@/features/invoices/invoiceMath'
import { businessDate } from '@/shared/format'
import { formatScaled, MILLI_PER_UNIT, MINOR_PER_UNIT, parseScaled } from '@/shared/numbers'
import { searchable } from '@/shared/search'

describe('invoice money', () => {
  it.each([[2000, 1050, 2100], [333, 100, 33], [1500, 333, 500], [5, 100, 1]])('rounds %i thousandths at %i to %i', (quantity, price, total) => {
    expect(lineTotal(quantity, price)).toBe(total)
  })

  it('splits so the installments always add up to the amount', () => {
    const plan = splitInstallments(10000, 3, new Date(2027, 0, 31))

    expect(plan.map((entry) => entry.amount_minor)).toEqual([3333, 3333, 3334])
    expect(plan.map((entry) => entry.due_date)).toEqual(['2027-01-31', '2027-02-28', '2027-03-31'])
  })

  it('stays inside a shorter month and crosses the year', () => {
    expect(businessDate(addMonths(new Date(2026, 11, 31), 2))).toBe('2027-02-28')
  })
})

describe('typed numbers', () => {
  it.each([['12.5', 12500], ['12,5', 12500], ['١٢٫٥', 12500], [' 3 ', 3000], ['0.001', 1], ['', null], ['-1', null], ['1.2345', null], ['abc', null]])('reads "%s"', (text, expected) => {
    expect(parseScaled(text, MILLI_PER_UNIT)).toBe(expected)
  })

  it('writes back what was read', () => {
    expect(formatScaled(parseScaled('10.05', MINOR_PER_UNIT) ?? 0, MINOR_PER_UNIT)).toBe('10.05')
  })
})

describe('search', () => {
  it.each([['أحمد', 'احمد'], ['مكتبة', 'مكتبه'], ['مصطفى', 'مصطفي'], ['Épicerie', 'epicerie']])('treats %s like %s', (stored, typed) => {
    expect(searchable(stored)).toBe(searchable(typed))
  })
})

describe('the draft', () => {
  const photos = { paper_invoice: makePhoto(), place: makePhoto() }

  it('can be saved only with a customer, goods, a payment plan and both photos', () => {
    const { draft } = makeSale({ payment_type: 'deferred' })

    expect(isStepComplete('review', draft, photos)).toBe(true)
    expect(isStepComplete('review', { ...draft, customer: null }, photos)).toBe(false)
    expect(isStepComplete('review', { ...draft, lines: [] }, photos)).toBe(false)
    expect(isStepComplete('review', draft, { paper_invoice: photos.paper_invoice })).toBe(false)
  })

  it('ADR 0004 #8: leaves the photos of a cash sale to the seller, but still offers them after a restart', () => {
    const { draft } = makeSale()

    expect(isStepComplete('review', draft, {})).toBe(true)
    expect(isStepComplete('review', { ...draft, payment_type: 'deferred' }, {})).toBe(false)
    expect([stepToResume(draft, {}), stepToResume(draft, { paper_invoice: photos.paper_invoice }), stepToResume(draft, photos)]).toEqual(['paper', 'place', 'review'])
  })

  it('ADR 0016: asks for no photos while they are switched off, even for a sale on credit', () => {
    vi.stubEnv('VITE_INVOICE_PHOTOS', 'off')
    const { draft } = makeSale({ payment_type: 'deferred' })

    expect(stepsOfSale()).toEqual(['customer', 'items', 'payment', 'review'])
    expect(isStepComplete('review', draft, {})).toBe(true)
    expect(stepToResume(draft, {})).toBe('review')
    vi.unstubAllEnvs()
  })

  it('needs installments that match the total', () => {
    const { draft } = makeSale({ payment_type: 'installments', installments: [{ due_date: '2027-01-26', amount_minor: 2000 }] })

    expect(isStepComplete('payment', draft, photos)).toBe(false)
    expect(isStepComplete('payment', { ...draft, down_payment_minor: 100 }, photos)).toBe(true)
  })

  it('drops goods the seller no longer holds', () => {
    const { lines } = makeSale().draft
    const held = { product_id: 10, product_name: 'منتج', unit_price_minor: 1050 }

    expect(fitToStock(lines, [{ ...held, available_milli: 500 }])[0]?.quantity_milli).toBe(500)
    expect(fitToStock(lines, [])).toEqual([])
  })
})
