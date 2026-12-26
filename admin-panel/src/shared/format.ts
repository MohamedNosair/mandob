import { i18n } from '@/app/i18n'
import { MILLI_PER_UNIT, MINOR_PER_UNIT } from './numbers'

// Latin digits in both languages, the same as in the seller app.
const FORMATS = { ar: formatsFor('ar-EG-u-nu-latn'), fr: formatsFor('fr-FR') }

function formatsFor(locale: string) {
  return {
    money: new Intl.NumberFormat(locale, { minimumFractionDigits: 2, maximumFractionDigits: 2 }),
    quantity: new Intl.NumberFormat(locale, { maximumFractionDigits: 3 }),
    date: new Intl.DateTimeFormat(locale, { weekday: 'long', day: 'numeric', month: 'long' }),
    dateTime: new Intl.DateTimeFormat(locale, { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' }),
  }
}

const formats = () => FORMATS[i18n.global.locale.value]

export const formatMoney = (minor: number): string => formats().money.format(minor / MINOR_PER_UNIT)

export const formatQuantity = (milli: number): string => formats().quantity.format(milli / MILLI_PER_UNIT)

/** A YYYY-MM-DD day. Noon keeps it on the same day in every time zone. */
export const formatDate = (date: string): string => formats().date.format(new Date(`${date}T12:00:00`))

export const formatDateTime = (iso: string): string => formats().dateTime.format(new Date(iso))
