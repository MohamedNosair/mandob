import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { db } from '@/db'
import { useDraftStore } from '@/features/invoices/new/draftStore'
import ItemsStep from '@/features/invoices/new/ItemsStep.vue'

const NAMES = ['زيت', 'أرز', 'سكر']

describe('searching the products in the custody', () => {
  beforeEach(async () => {
    setActivePinia(createPinia())
    await Promise.all(db.tables.map((table) => table.clear()))
    await db.products.bulkPut(NAMES.map((name, index) => ({ id: index + 1, sku: `P${index}`, name, unit_price_minor: 1000 })))
    await db.stock.bulkPut(NAMES.map((_, index) => ({ assignment_id: 1, product_id: index + 1, business_date: '2026-12-26', assigned_milli: 5000, available_milli: 5000 })))
  })

  it('finds a product whatever the spelling and keeps what was already added', async () => {
    const line = { product_id: 1, product_name: 'زيت', unit_price_minor: 1000, quantity_milli: 2000 }
    useDraftStore().draft.lines = [line]
    const step = mount(ItemsStep)
    await vi.waitFor(() => expect(step.findAll('li')).toHaveLength(3))

    await step.get('input[type=search]').setValue('ارز')
    expect(step.findAll('li').map((item) => item.get('p').text())).toEqual(['أرز'])
    expect(useDraftStore().draft.lines).toEqual([line])

    await step.get('input[type=search]').setValue('قهوة')
    expect(step.findAll('li')).toHaveLength(0)
    expect(step.text()).toContain('مفيش منتج معاك بالاسم ده.')
  })
})
