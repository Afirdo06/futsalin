import { useCallback, useEffect, useState } from 'react'
import { api, ApiError } from '../api'
import { formatWaktu, jamSaja, rupiah } from '../format'
import type { Booking, BookingStatus } from '../types'

const LABEL: Record<BookingStatus, string> = {
  pending: 'Menunggu bayar',
  paid: 'Lunas',
  cancelled: 'Dibatalkan',
}

export default function MyBookings({ isAdmin, refreshKey }: { isAdmin: boolean; refreshKey: number }) {
  const [items, setItems] = useState<Booking[] | null>(null)
  const [error, setError] = useState<string | null>(null)
  const [busyId, setBusyId] = useState<number | null>(null)

  const load = useCallback(() => {
    api
      .bookings()
      .then(setItems)
      .catch((e) => setError(e.message))
  }, [])

  useEffect(load, [load, refreshKey])

  async function aksi(id: number, fn: (id: number) => Promise<Booking>) {
    setBusyId(id)
    setError(null)
    try {
      await fn(id)
      load()
    } catch (e) {
      setError(e instanceof ApiError ? e.message : 'Aksi gagal.')
    } finally {
      setBusyId(null)
    }
  }

  if (items === null) return <p className="muted">Memuat...</p>

  return (
    <section>
      <h2>{isAdmin ? 'Semua booking' : 'Booking saya'}</h2>
      {error && <p className="error">{error}</p>}
      {items.length === 0 && <p className="muted">Belum ada booking.</p>}

      <div className="booking-list">
        {items.map((b) => (
          <div key={b.id} className="card booking">
            <div className="booking-head">
              <strong>{b.court.name}</strong>
              <span className={`badge ${b.status}`}>{LABEL[b.status]}</span>
            </div>
            <div>
              {formatWaktu(b.starts_at)} - {jamSaja(b.ends_at)}
            </div>
            {b.customer && (
              <div className="muted">
                {b.customer.name}
                {b.customer.phone ? ` · ${b.customer.phone}` : ''}
              </div>
            )}
            <div className="booking-foot">
              <span className="price">{rupiah(b.total_price)}</span>
              {b.status === 'pending' && b.pay_before && (
                <small className="muted">Bayar sebelum {jamSaja(b.pay_before)}</small>
              )}
              <span className="actions">
                {b.status === 'pending' && (
                  <button className="primary" disabled={busyId === b.id} onClick={() => aksi(b.id, api.pay)}>
                    Bayar (simulasi)
                  </button>
                )}
                {b.status !== 'cancelled' && (
                  <button className="ghost" disabled={busyId === b.id} onClick={() => aksi(b.id, api.cancel)}>
                    Batalkan
                  </button>
                )}
              </span>
            </div>
          </div>
        ))}
      </div>
    </section>
  )
}
