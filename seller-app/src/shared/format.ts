import { i18n } from '@/app/i18n'

// Latin digits in both languages, to match what the seller writes on the paper invoice.
const FORMATS = { ar: formatsFor('ar-EG-u-nu-latn'), fr: formatsFor('fr-FR') }

function formatsFor(locale: string) {
  return {
    money: new Intl.NumberFormat(locale, { minimumFractionDigits: 2, maximumFractionDigits: 2 }),
    time: new Intl.DateTimeFormat(locale, { hour: 'numeric', minute: '2-digit' }),
  }
}

const formats = () => FORMATS[i18n.global.locale.value]

export const formatMoney = (minor: number): string => formats().money.format(minor / 100)

export const formatTime = (iso: string): string => formats().time.format(new Date(iso))

/** The calendar day on the seller's phone, as YYYY-MM-DD. */
export function businessDate(date = new Date()): string {
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${date.getFullYear()}-${month}-${day}`
}
