import { ApiError, NetworkError } from './apiClient'

const KEYS_BY_STATUS: Record<number, string> = { 401: 'errors.sessionExpired', 403: 'errors.forbidden', 404: 'errors.gone', 429: 'errors.tooManyAttempts' }

/** The message for a failure that belongs to no field. */
export function errorKeyOf(error: unknown): string {
  if (error instanceof NetworkError) return 'errors.network'
  return (error instanceof ApiError && KEYS_BY_STATUS[error.status]) || 'errors.unexpected'
}
