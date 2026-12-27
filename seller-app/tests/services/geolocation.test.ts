import { afterEach, describe, expect, it, vi } from 'vitest'
import { captureLocation, warmUpGps } from '@/services/geolocation'

const timestamp = Date.UTC(2026, 11, 26, 8)

const answering = (accuracy: number) =>
  ({ getCurrentPosition: vi.fn((ok: PositionCallback) => ok({ coords: { latitude: 30.04, longitude: 31.23, accuracy }, timestamp } as GeolocationPosition)) }) as unknown as Geolocation
const failing = (code: number) =>
  ({ getCurrentPosition: (_ok: PositionCallback, fail: PositionErrorCallback) => fail({ code } as GeolocationPositionError) }) as unknown as Geolocation

describe('capturing the location', () => {
  it.each([[12.345, 'captured'], [50, 'captured'], [50.1, 'low_accuracy']])('an accuracy of %d m is %s', async (accuracy, status) => {
    expect(await captureLocation(null, answering(accuracy))).toMatchObject({ status, latitude: 30.04, longitude: 31.23, captured_at: '2026-12-26T08:00:00.000Z' })
  })

  it('asks for a fresh, precise position, and keeps the customer waiting 20 seconds at most', async () => {
    const geolocation = answering(10)
    await captureLocation(null, geolocation)

    expect(vi.mocked(geolocation.getCurrentPosition).mock.calls[0]?.[2]).toEqual({ enableHighAccuracy: true, timeout: 20_000, maximumAge: 0 })
  })

  it.each([[1, 'permission_denied'], [2, 'unavailable'], [3, 'timeout']])('error %i becomes %s without coordinates', async (code, status) => {
    expect(await captureLocation(null, failing(code))).toEqual({ status })
  })

  describe('with a position found while the invoice was written', () => {
    const seenAgo = (ms: number, accuracy = 20) => ({ coords: { latitude: 29.96, longitude: 31.25, accuracy }, timestamp: timestamp - ms }) as GeolocationPosition
    const freeze = () => vi.useFakeTimers({ now: timestamp })
    afterEach(() => vi.useRealTimers())

    it('saves at once when it is recent and precise', async () => {
      freeze()
      const geolocation = answering(10)

      expect(await captureLocation(seenAgo(30_000), geolocation)).toMatchObject({ status: 'captured', latitude: 29.96, captured_at: '2026-12-26T07:59:30.000Z' })
      expect(geolocation.getCurrentPosition).not.toHaveBeenCalled()
    })

    it.each([['old', seenAgo(2 * 60_000)], ['imprecise', seenAgo(1000, 80)]])('asks again when it is %s', async (_why, seen) => {
      freeze()
      const geolocation = answering(10)

      expect(await captureLocation(seen, geolocation)).toMatchObject({ latitude: 30.04 })
      expect(vi.mocked(geolocation.getCurrentPosition).mock.calls[0]?.[2]).toMatchObject({ timeout: 10_000 })
    })

    it('falls back to it when no newer one comes, but never to one that may be the customer before', async () => {
      freeze()
      expect(await captureLocation(seenAgo(2 * 60_000), failing(3))).toMatchObject({ status: 'captured', latitude: 29.96, captured_at: '2026-12-26T07:58:00.000Z' })
      expect(await captureLocation(seenAgo(4 * 60_000), failing(3))).toEqual({ status: 'timeout' })
    })

    it('is remembered by the warm-up', () => {
      const position = seenAgo(0)
      const geolocation = { watchPosition: (ok: PositionCallback) => (ok(position), 7), clearWatch: vi.fn() } as unknown as Geolocation

      expect(warmUpGps(geolocation)()).toBe(position)
      expect(geolocation.clearWatch).toHaveBeenCalledWith(7)
    })
  })
})
