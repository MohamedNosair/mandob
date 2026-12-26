import type { InvoiceLocation } from '@/db/types'

/** Metres. The server applies the same limit. */
export const MAX_ACCURACY_M = 50

const OPTIONS: PositionOptions = { enableHighAccuracy: true, timeout: 30_000, maximumAge: 0 }

const PERMISSION_DENIED = 1
const TIMEOUT = 3

/** Never fails and never invents coordinates: without a position it says why. */
export function captureLocation(geolocation: Geolocation | undefined = navigator.geolocation): Promise<InvoiceLocation> {
  if (!geolocation) return Promise.resolve({ status: 'unavailable' })

  return new Promise((resolve) => {
    geolocation.getCurrentPosition(
      (position) => resolve(fromPosition(position)),
      (error) => resolve({ status: statusOf(error) }),
      OPTIONS,
    )
  })
}

/**
 * Keeps the GPS running while the seller fills the invoice. Without internet the first position can take
 * longer than the 30 seconds allowed when saving. Returns a function that stops it.
 */
export function warmUpGps(geolocation: Geolocation | undefined = navigator.geolocation): () => void {
  if (!geolocation) return () => undefined

  const ignore = () => undefined
  const watchId = geolocation.watchPosition(ignore, ignore, OPTIONS)
  return () => geolocation.clearWatch(watchId)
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
