import { computed } from 'vue'
import { i18n } from '@/app/i18n'

export type Language = 'ar' | 'fr'

const LANGUAGE_KEY = 'language'
const DIRECTIONS: Record<Language, 'rtl' | 'ltr'> = { ar: 'rtl', fr: 'ltr' }

function apply(language: Language): void {
  i18n.global.locale.value = language
  document.documentElement.lang = language
  document.documentElement.dir = DIRECTIONS[language]
}

/** The saved choice, or French in a French browser, or Arabic. */
export function restoreLanguage(): void {
  const saved = localStorage.getItem(LANGUAGE_KEY)
  const guess = navigator.language.startsWith('fr') ? 'fr' : 'ar'
  apply(saved === 'ar' || saved === 'fr' ? saved : guess)
}

export function useLanguage() {
  const otherLanguage = computed<Language>(() => (i18n.global.locale.value === 'ar' ? 'fr' : 'ar'))

  function switchLanguage(): void {
    const language = otherLanguage.value
    apply(language)
    localStorage.setItem(LANGUAGE_KEY, language)
  }

  return { otherLanguage, switchLanguage }
}
