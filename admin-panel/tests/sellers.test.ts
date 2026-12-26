import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import { createMemoryHistory } from 'vue-router'
import { seller } from './support/server'
import { createAppRouter } from '@/app/router'
import SellerCard from '@/features/sellers/SellerCard.vue'

const textOf = (isAdmin: boolean) =>
  mount(SellerCard, { props: { seller: { ...seller, is_admin: isAdmin } }, global: { plugins: [createAppRouter(createMemoryHistory())] } }).text()

describe('seller card', () => {
  it('offers no account changes for an admin who also sells, only the lost phone', () => {
    const admin = textOf(true)
    expect(admin).toContain('أدمن')
    expect(admin).toContain('الغي الموبايل')
    for (const action of ['عدّل البيانات', 'غيّر الباسورد', 'وقّف الحساب']) {
      expect(admin).not.toContain(action)
      expect(textOf(false)).toContain(action)
    }
  })
})
