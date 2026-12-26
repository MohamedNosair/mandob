const TIMEOUT_MS = 30_000
const UNAUTHORIZED = 401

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

interface Session {
  token: () => string | null
  onExpired: () => void
}

let session: Session = { token: () => null, onExpired: () => undefined }

/** The session store plugs itself in here, so this file knows nothing about it. */
export function useSession(provider: Session): void {
  session = provider
}

export interface Page<T> {
  data: T[]
  meta: { current_page: number; last_page: number; total: number }
}

export const apiGet = async <T>(path: string): Promise<T> => (await request<{ data: T }>('GET', path)).data

export const apiPage = <T>(path: string): Promise<Page<T>> => request<Page<T>>('GET', path)

export const apiSend = async <T>(method: 'POST' | 'PUT' | 'DELETE', path: string, body?: unknown): Promise<T> =>
  (await request<{ data: T }>(method, path, body)).data

async function request<T extends { data: unknown }>(method: string, path: string, body?: unknown): Promise<T> {
  const token = session.token()
  const response = await send(method, path, { token, body })
  const payload = await response.json().catch(() => null)

  if (!response.ok) {
    if (response.status === UNAUTHORIZED && token) session.onExpired()
    throw new ApiError(response.status, payload?.errors)
  }
  if (payload?.data === undefined) throw new NetworkError('The answer did not come from the API')

  return payload as T
}

async function send(method: string, path: string, { token, body }: { token: string | null; body: unknown }): Promise<Response> {
  const headers: Record<string, string> = { Accept: 'application/json', 'Accept-Language': document.documentElement.lang }
  if (body !== undefined) headers['Content-Type'] = 'application/json'
  if (token) headers.Authorization = `Bearer ${token}`

  try {
    return await fetch(`/api/v1/${path}`, {
      method,
      headers,
      body: body === undefined ? undefined : JSON.stringify(body),
      cache: 'no-store',
      signal: AbortSignal.timeout(TIMEOUT_MS),
    })
  } catch (cause) {
    throw new NetworkError('The server is unreachable', { cause })
  }
}
