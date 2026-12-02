import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { api, ApiError, getToken, setToken } from './api'

function fakeStorage() {
  const data = new Map<string, string>()
  return {
    getItem: (k: string) => data.get(k) ?? null,
    setItem: (k: string, v: string) => void data.set(k, v),
    removeItem: (k: string) => void data.delete(k),
  }
}

function jsonResponse(body: unknown, status = 200) {
  return new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } })
}

beforeEach(() => {
  vi.stubGlobal('localStorage', fakeStorage())
})

afterEach(() => {
  vi.unstubAllGlobals()
})

describe('token', () => {
  it('disimpan dan dihapus', () => {
    setToken('abc')
    expect(getToken()).toBe('abc')
    setToken(null)
    expect(getToken()).toBeNull()
  })

  it('tidak error saat penyimpanan peramban tidak tersedia', () => {
    vi.stubGlobal('localStorage', {
      getItem: () => {
        throw new Error('diblokir')
      },
      setItem: () => {
        throw new Error('diblokir')
      },
      removeItem: () => {
        throw new Error('diblokir')
      },
    })
    expect(() => setToken('abc')).not.toThrow()
    expect(getToken()).toBeNull()
  })
})

describe('api', () => {
  it('mengirim token sebagai Bearer', async () => {
    setToken('rahasia')
    const fetchMock = vi.fn().mockResolvedValue(jsonResponse({ id: 1 }))
    vi.stubGlobal('fetch', fetchMock)

    await api.me()

    const [url, init] = fetchMock.mock.calls[0]
    expect(url).toBe('/api/me')
    expect(init.headers.Authorization).toBe('Bearer rahasia')
  })

  it('tidak mengirim Authorization bila belum login', async () => {
    const fetchMock = vi.fn().mockResolvedValue(jsonResponse({ data: [] }))
    vi.stubGlobal('fetch', fetchMock)

    await api.courts()

    expect(fetchMock.mock.calls[0][1].headers.Authorization).toBeUndefined()
  })

  it('membuka bungkus "data" pada daftar lapangan', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(jsonResponse({ data: [{ id: 7 }] })))
    expect(await api.courts()).toEqual([{ id: 7 }])
  })

  it('mengirim booking sebagai JSON', async () => {
    const fetchMock = vi.fn().mockResolvedValue(jsonResponse({ data: { id: 3 } }, 201))
    vi.stubGlobal('fetch', fetchMock)

    await api.createBooking({ court_id: 1, starts_at: '2026-12-03 19:00', hours: 2 })

    const [, init] = fetchMock.mock.calls[0]
    expect(init.method).toBe('POST')
    expect(init.headers['Content-Type']).toBe('application/json')
    expect(JSON.parse(init.body)).toEqual({ court_id: 1, starts_at: '2026-12-03 19:00', hours: 2 })
  })

  it('melempar ApiError berisi pesan dan rincian kolom saat 422', async () => {
    const body = { message: 'Data tidak valid.', errors: { email: ['Email sudah dipakai.'] } }
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(jsonResponse(body, 422)))

    const err = await api.login('a@b.c', 'x').catch((e) => e)

    expect(err).toBeInstanceOf(ApiError)
    expect(err.status).toBe(422)
    expect(err.message).toBe('Data tidak valid.')
    expect(err.fields.email).toEqual(['Email sudah dipakai.'])
  })

  it('memakai pesan bawaan bila respons error bukan JSON', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(new Response('<html>', { status: 502 })))

    const err = await api.me().catch((e) => e)

    expect(err).toBeInstanceOf(ApiError)
    expect(err.message).toBe('Permintaan gagal (502)')
  })
})
