import { createI18n } from 'vue-i18n'
import ar from '@/locales/ar'
import fr from '@/locales/fr'

/** Arabic counts as: none | one | two | 3 to 10 | 11 and above. */
function arabicPluralIndex(count: number): number {
  if (count <= 2) return count
  const lastTwoDigits = count % 100
  return lastTwoDigits >= 3 && lastTwoDigits <= 10 ? 3 : 4
}

export const i18n = createI18n({ legacy: false, locale: 'ar', messages: { ar, fr }, pluralRules: { ar: arabicPluralIndex } })
