const TIMEOUT_MS = 30_000
/** A photo on a very weak connection. */
const UPLOAD_TIMEOUT_MS = 120_000
const NOT_MODIFIED = 304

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

/** The photo store refused a file or could not be reached. */
export class UploadError extends Error {}

interface ApiRequest {
  method: 'GET' | 'POST' | 'PUT'
  body?: unknown
  token?: string
  etag?: string
}

export interface ApiReply<T> {
  data: T
  etag: string | null
}

export async function apiPost<T>(path: string, body: unknown, token?: string): Promise<T> {
  return (await read<T>(await send(path, { method: 'POST', body, token }))).data
}

export async function apiPut<T>(path: string, body: unknown, token: string): Promise<T> {
  return (await read<T>(await send(path, { method: 'PUT', body, token }))).data
}

/** Null when the server says nothing changed since the given etag. */
export async function apiGet<T>(path: string, options: { token: string; etag?: string }): Promise<ApiReply<T> | null> {
  const response = await send(path, { method: 'GET', ...options })
  return response.status === NOT_MODIFIED ? null : read<T>(response)
}

/** Sends a file straight to the photo store. The link itself is the permission, so the token stays home. */
export async function putFile(url: string, headers: Record<string, string>, file: Blob): Promise<void> {
  const response = await fetch(url, { method: 'PUT', headers, body: file, signal: AbortSignal.timeout(UPLOAD_TIMEOUT_MS) }).catch((cause: unknown) => {
    throw new UploadError('The photo store is unreachable', { cause })
  })
  if (!response.ok) throw new UploadError(`The photo store answered ${response.status}`)
}

async function read<T>(response: Response): Promise<ApiReply<T>> {
  const payload = await response.json().catch(() => null)
  if (!response.ok) throw new ApiError(response.status, payload?.errors)
  // A captive portal answers 200 with its own page: treat it as having no internet.
  if (payload?.data === undefined) throw new NetworkError('The answer did not come from the API')

  return { data: payload.data as T, etag: response.headers.get('ETag') }
}

async function send(path: string, { method, body, token, etag }: ApiRequest): Promise<Response> {
  const headers: Record<string, string> = { Accept: 'application/json', 'Accept-Language': document.documentElement.lang }
  if (body !== undefined) headers['Content-Type'] = 'application/json'
  if (token) headers.Authorization = `Bearer ${token}`
  if (etag) headers['If-None-Match'] = etag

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
