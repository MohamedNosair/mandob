import { computed } from 'vue'
import { i18n } from '@/app/i18n'
import { db } from '@/db'

export type Language = 'ar' | 'fr'

const LANGUAGE_KEY = 'language'
const DIRECTIONS: Record<Language, 'rtl' | 'ltr'> = { ar: 'rtl', fr: 'ltr' }

function apply(language: Language): void {
  i18n.global.locale.value = language
  document.documentElement.lang = language
  document.documentElement.dir = DIRECTIONS[language]
}

/** The saved choice, or French on a French phone, or Arabic. */
export async function restoreLanguage(): Promise<void> {
  const saved = (await db.meta.get(LANGUAGE_KEY))?.value as Language | undefined
  apply(saved ?? (navigator.language.startsWith('fr') ? 'fr' : 'ar'))
}

export function useLanguage() {
  const otherLanguage = computed<Language>(() => (i18n.global.locale.value === 'ar' ? 'fr' : 'ar'))

  async function switchLanguage(): Promise<void> {
    const language = otherLanguage.value
    apply(language)
    await db.meta.put({ key: LANGUAGE_KEY, value: language })
  }

  return { otherLanguage, switchLanguage }
}
