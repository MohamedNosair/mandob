import { mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { i18n } from '@/app/i18n'
import { db } from '@/db'
import LanguageSwitch from '@/shared/components/LanguageSwitch.vue'
import { restoreLanguage } from '@/shared/composables/useLanguage'
import { formatMoney } from '@/shared/format'

describe('language', () => {
  beforeEach(() => db.meta.clear())
  afterEach(async () => {
    vi.restoreAllMocks()
    await db.meta.clear()
    await restoreLanguage()
  })

  it('switches text, direction and number format, and remembers the choice', async () => {
    await restoreLanguage()
    expect(document.documentElement.dir).toBe('rtl')

    await mount(LanguageSwitch).trigger('click')
    expect(i18n.global.t('nav.home')).toBe('Accueil')
    expect(document.documentElement).toMatchObject({ lang: 'fr', dir: 'ltr' })
    expect(formatMoney(123450)).toMatch(/^1\s234,50$/)

    await vi.waitFor(async () => expect((await db.meta.get('language'))?.value).toBe('fr'))
    i18n.global.locale.value = 'ar'
    await restoreLanguage()
    expect(i18n.global.locale.value).toBe('fr')
  })

  it('starts in French on a French phone', async () => {
    vi.spyOn(navigator, 'language', 'get').mockReturnValue('fr-MA')
    await restoreLanguage()

    expect(i18n.global.locale.value).toBe('fr')
  })

  it('counts invoices in French', async () => {
    i18n.global.locale.value = 'fr'

    expect([0, 1, 5].map((count) => i18n.global.t('home.invoiceCount', count))).toEqual(['Aucune facture', '1 facture', '5 factures'])
  })
})
