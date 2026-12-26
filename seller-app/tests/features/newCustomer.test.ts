import { flushPromises, mount, type VueWrapper } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { db } from '@/db'
import NewCustomerForm from '@/features/invoices/new/NewCustomerForm.vue'

describe('registering a customer on the road', () => {
  let form: VueWrapper

  beforeEach(async () => {
    await db.areas.bulkPut([{ id: 1, name: 'المعادي' }, { id: 2, name: 'حلوان' }])
    await db.new_customers.put({ uuid: crypto.randomUUID(), name: 'كشك', area_id: null, area_name: 'طرة', phone: null })
    form = mount(NewCustomerForm, { props: { initialName: 'محل جديد' }, attachTo: document.body })
    await vi.waitFor(() => expect(options()).toHaveLength(3))
  })
  afterEach(async () => {
    form.unmount()
    await Promise.all([db.areas.clear(), db.new_customers.clear()])
  })

  const area = () => form.get('[role=combobox]')
  const options = () => form.findAll('[role=option]').map((option) => option.text())
  const submitted = async () => {
    await form.get('form').trigger('submit')
    await flushPromises()
    return (form.emitted('add')?.[0]?.[0] as { details: unknown } | undefined)?.details
  }

  it('finds an area whatever the spelling, and sends its id with the full address', async () => {
    await area().setValue('المعادى')
    expect(options()).toEqual(['المعادي'])
    await form.get('[role=option]').trigger('click')
    await form.get('textarea').setValue(' 5 شارع النصر ')

    expect(await submitted()).toMatchObject({ name: 'محل جديد', area_id: 1, area_name: null, address: '5 شارع النصر', phone: null })
  })

  it('adds an area that is not in the list, by name', async () => {
    await area().setValue(' دار  السلام ')
    expect(options()).toEqual(['أضف منطقة «دار السلام»'])
    await area().trigger('keydown', { key: 'Enter' })

    expect(await submitted()).toMatchObject({ area_id: null, area_name: 'دار السلام', address: null })
  })

  it('offers an area typed for an earlier customer that is still waiting', async () => {
    await area().setValue('طره')

    expect(options()).toEqual(['طرة'])
  })

  it('does not accept text that was not chosen', async () => {
    await area().setValue('المعادي')
    await form.get('[role=option]').trigger('click')
    await area().setValue('المع')

    expect(await submitted()).toBeUndefined()
  })
})
