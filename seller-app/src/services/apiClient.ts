const TIMEOUT_MS = 20_000

export class ApiError extends Error {
  readonly status: number
  readonly fieldErrors: Record<string, string[]>

  constructor(status: number, fieldErrors: Record<string, string[]> = {}) {
    super(`API request failed with status ${status}`)
    this.status = status
    this.fieldErrors = fieldErrors
  }
}

/** The server could not be reached at all. */
export class NetworkError extends Error {}

export async function apiPost<T>(path: string, body: unknown): Promise<T> {
  const response = await send(path, body)
  const payload = await response.json().catch(() => null)

  if (!response.ok) throw new ApiError(response.status, payload?.errors)
  return payload.data as T
}

async function send(path: string, body: unknown): Promise<Response> {
  try {
    return await fetch(`/api/v1/${path}`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'Accept-Language': document.documentElement.lang },
      body: JSON.stringify(body),
      signal: AbortSignal.timeout(TIMEOUT_MS),
    })
  } catch (cause) {
    throw new NetworkError('The server is unreachable', { cause })
  }
}
