import type { InvoiceLocation } from '@/db/types'

/** Metres. The server applies the same limit. */
export const MAX_ACCURACY_M = 50

const OPTIONS: PositionOptions = { enableHighAccuracy: true, timeout: 30_000, maximumAge: 0 }
/** The customer is waiting, so saving asks for a new position only this long... */
const WAIT_MS = 10_000
/** ...or this long when nothing was found yet, because the location is how the customer is found again. */
const WAIT_WITHOUT_ANY_MS = 20_000

/** A position found while the invoice was written is good enough to save at once for this long... */
const FRESH_MS = 60_000
/** ...and, when no newer one can be had, for this long. An older one may be the place of the customer before. */
const USABLE_MS = 3 * 60_000

const PERMISSION_DENIED = 1
const TIMEOUT = 3

/** Never fails and never invents coordinates: without a position it says why. `seen` is the last one the warm-up found. */
export function captureLocation(seen: GeolocationPosition | null = null, geolocation: Geolocation | undefined = navigator.geolocation): Promise<InvoiceLocation> {
  if (!geolocation) return Promise.resolve({ status: 'unavailable' })
  if (seen && isWithin(seen, FRESH_MS) && seen.coords.accuracy <= MAX_ACCURACY_M) return Promise.resolve(fromPosition(seen))

  const fallback = seen && isWithin(seen, USABLE_MS) ? seen : null
  return new Promise((resolve) => {
    geolocation.getCurrentPosition(
      (position) => resolve(fromPosition(position)),
      (error) => resolve(fallback ? fromPosition(fallback) : { status: statusOf(error) }),
      { ...OPTIONS, timeout: fallback ? WAIT_MS : WAIT_WITHOUT_ANY_MS },
    )
  })
}

const isWithin = ({ timestamp }: GeolocationPosition, ageMs: number): boolean => Date.now() - timestamp <= ageMs

/**
 * Keeps the GPS running while the seller fills the invoice, because without internet the first position can take
 * long. Returns a function that stops it and gives the last position it found.
 */
export function warmUpGps(geolocation: Geolocation | undefined = navigator.geolocation): () => GeolocationPosition | null {
  if (!geolocation) return () => null

  let seen: GeolocationPosition | null = null
  const watchId = geolocation.watchPosition((position) => (seen = position), () => undefined, OPTIONS)
  return () => {
    geolocation.clearWatch(watchId)
    return seen
  }
}

function fromPosition({ coords, timestamp }: GeolocationPosition): InvoiceLocation {
  return {
    status: coords.accuracy > MAX_ACCURACY_M ? 'low_accuracy' : 'captured',
    latitude: coords.latitude,
    longitude: coords.longitude,
    accuracy_m: Math.round(coords.accuracy * 100) / 100,
    captured_at: new Date(timestamp).toISOString(),
  }
}

function statusOf(error: GeolocationPositionError): 'permission_denied' | 'timeout' | 'unavailable' {
  if (error.code === PERMISSION_DENIED) return 'permission_denied'
  return error.code === TIMEOUT ? 'timeout' : 'unavailable'
}
