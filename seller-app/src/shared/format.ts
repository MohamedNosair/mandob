import { i18n } from '@/app/i18n'
import { MILLI_PER_UNIT } from './numbers'

// Latin digits in both languages, to match what the seller writes on the paper invoice.
const FORMATS = { ar: formatsFor('ar-EG-u-nu-latn'), fr: formatsFor('fr-FR') }

function formatsFor(locale: string) {
  return {
    money: new Intl.NumberFormat(locale, { minimumFractionDigits: 2, maximumFractionDigits: 2 }),
    quantity: new Intl.NumberFormat(locale, { maximumFractionDigits: 3 }),
    dateTime: new Intl.DateTimeFormat(locale, { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' }),
    date: new Intl.DateTimeFormat(locale, { day: 'numeric', month: 'short', year: 'numeric' }),
    time: new Intl.DateTimeFormat(locale, { hour: 'numeric', minute: '2-digit' }),
  }
}

const formats = () => FORMATS[i18n.global.locale.value]

export const formatMoney = (minor: number): string => formats().money.format(minor / 100)

export const formatQuantity = (milli: number): string => formats().quantity.format(milli / MILLI_PER_UNIT)

export const formatTime = (iso: string): string => formats().time.format(new Date(iso))

export const formatDateTime = (iso: string): string => formats().dateTime.format(new Date(iso))

/** A YYYY-MM-DD day. Noon keeps it on the same day in every time zone. */
export const formatDate = (date: string): string => formats().date.format(new Date(`${date}T12:00:00`))

/** The calendar day on the seller's phone, as YYYY-MM-DD. */
export function businessDate(date = new Date()): string {
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${date.getFullYear()}-${month}-${day}`
}
