import type { Booking, Court, Report, Slot, User } from './types'

const TOKEN_KEY = 'futsalin_token'

export function getToken(): string | null {
  try {
    return localStorage.getItem(TOKEN_KEY)
  } catch {
    return null
  }
}

export function setToken(token: string | null) {
  try {
    if (token) localStorage.setItem(TOKEN_KEY, token)
    else localStorage.removeItem(TOKEN_KEY)
  } catch {
    /* penyimpanan peramban tidak tersedia; sesi hanya bertahan selama tab terbuka */
  }
}

/** Kesalahan dari API: pesan dari server plus rincian per kolom bila ada. */
export class ApiError extends Error {
  status: number
  fields: Record<string, string[]>

  constructor(status: number, message: string, fields: Record<string, string[]> = {}) {
    super(message)
    this.status = status
    this.fields = fields
  }
}

async function request<T>(method: string, path: string, body?: unknown): Promise<T> {
  const headers: Record<string, string> = { Accept: 'application/json' }
  const token = getToken()
  if (token) headers.Authorization = `Bearer ${token}`
  if (body !== undefined) headers['Content-Type'] = 'application/json'

  const res = await fetch(`/api${path}`, {
    method,
    headers,
    body: body === undefined ? undefined : JSON.stringify(body),
  })

  if (res.status === 204) return undefined as T
  const data = await res.json().catch(() => ({}))
  if (!res.ok) {
    throw new ApiError(res.status, data.message ?? `Permintaan gagal (${res.status})`, data.errors ?? {})
  }
  return data as T
}

export const api = {
  register: (p: { name: string; email: string; password: string; phone?: string }) =>
    request<{ user: User; token: string }>('POST', '/register', p),
  login: (email: string, password: string) =>
    request<{ user: User; token: string }>('POST', '/login', { email, password }),
  logout: () => request<{ message: string }>('POST', '/logout'),
  me: () => request<User>('GET', '/me'),

  courts: () => request<{ data: Court[] }>('GET', '/courts').then((r) => r.data),
  availability: (courtId: number, date: string) =>
    request<{ slots: Slot[] }>('GET', `/courts/${courtId}/availability?date=${date}`).then((r) => r.slots),

  bookings: () => request<{ data: Booking[] }>('GET', '/bookings').then((r) => r.data),
  createBooking: (p: { court_id: number; starts_at: string; hours: number }) =>
    request<{ data: Booking }>('POST', '/bookings', p).then((r) => r.data),
  pay: (id: number) => request<{ data: Booking }>('POST', `/bookings/${id}/pay`).then((r) => r.data),
  cancel: (id: number) => request<{ data: Booking }>('POST', `/bookings/${id}/cancel`).then((r) => r.data),

  report: (from: string, to: string) => request<Report>('GET', `/admin/report?from=${from}&to=${to}`),
}
