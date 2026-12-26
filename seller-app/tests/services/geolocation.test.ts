import { describe, expect, it, vi } from 'vitest'
import { captureLocation } from '@/services/geolocation'

const timestamp = Date.UTC(2026, 11, 26, 8)

const answering = (accuracy: number) =>
  ({ getCurrentPosition: vi.fn((ok: PositionCallback) => ok({ coords: { latitude: 30.04, longitude: 31.23, accuracy }, timestamp } as GeolocationPosition)) }) as unknown as Geolocation
const failing = (code: number) =>
  ({ getCurrentPosition: (_ok: PositionCallback, fail: PositionErrorCallback) => fail({ code } as GeolocationPositionError) }) as unknown as Geolocation

describe('capturing the location', () => {
  it.each([[12.345, 'captured'], [50, 'captured'], [50.1, 'low_accuracy']])('an accuracy of %d m is %s', async (accuracy, status) => {
    expect(await captureLocation(answering(accuracy))).toMatchObject({ status, latitude: 30.04, longitude: 31.23, captured_at: '2026-12-26T08:00:00.000Z' })
  })

  it('asks for a fresh, precise position within 30 seconds', async () => {
    const geolocation = answering(10)
    await captureLocation(geolocation)

    expect(vi.mocked(geolocation.getCurrentPosition).mock.calls[0]?.[2]).toEqual({ enableHighAccuracy: true, timeout: 30_000, maximumAge: 0 })
  })

  it.each([[1, 'permission_denied'], [2, 'unavailable'], [3, 'timeout']])('error %i becomes %s without coordinates', async (code, status) => {
    expect(await captureLocation(failing(code))).toEqual({ status })
  })
})
