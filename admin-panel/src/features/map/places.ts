import type { MapInvoice } from '@/services/records'

export interface Place {
  key: string
  latitude: number
  longitude: number
  label: string
  count: number
}

/** About 11 metres: closer than a phone's GPS can tell two shops apart. */
const DECIMALS = 4

/** Invoices made at the same spot share one marker, or the lower ones could not be reached. */
export function groupByPlace(invoices: MapInvoice[]): Map<string, MapInvoice[]> {
  const places = new Map<string, MapInvoice[]>()
  for (const invoice of invoices) {
    const key = `${invoice.latitude.toFixed(DECIMALS)},${invoice.longitude.toFixed(DECIMALS)}`
    places.set(key, [...(places.get(key) ?? []), invoice])
  }

  return places
}

export function toPlaces(groups: Map<string, MapInvoice[]>): Place[] {
  return [...groups].flatMap(([key, invoices]) => {
    const [first] = invoices
    if (!first) return []
    const label = [...new Set(invoices.map(({ customer_name }) => customer_name))].join(' · ')
    return [{ key, latitude: first.latitude, longitude: first.longitude, label, count: invoices.length }]
  })
}
