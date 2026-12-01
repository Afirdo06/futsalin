import { useEffect, useMemo, useState } from 'react'
import { api, ApiError } from '../api'
import { formatWaktu, isoDate, jamSaja, rupiah } from '../format'
import type { Booking, Court, Slot } from '../types'

const MAX_HOURS = 3

export default function Courts({ onBooked }: { onBooked: () => void }) {
  const [courts, setCourts] = useState<Court[]>([])
  const [courtId, setCourtId] = useState<number | null>(null)
  const [today] = useState(() => isoDate(new Date()))
  const [date, setDate] = useState(today)
  const [slots, setSlots] = useState<Slot[]>([])
  const [start, setStart] = useState<string | null>(null)
  const [hours, setHours] = useState(1)
  const [loadingSlots, setLoadingSlots] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [done, setDone] = useState<Booking | null>(null)
  const [busy, setBusy] = useState(false)

  useEffect(() => {
    api
      .courts()
      .then((c) => {
        setCourts(c)
        if (c.length) setCourtId(c[0].id)
      })
      .catch((e) => setError(e.message))
  }, [])

  useEffect(() => {
    if (courtId === null) return
    setLoadingSlots(true)
    setStart(null)
    api
      .availability(courtId, date)
      .then(setSlots)
      .catch((e) => setError(e.message))
      .finally(() => setLoadingSlots(false))
  }, [courtId, date])

  const court = courts.find((c) => c.id === courtId)

  // Jam yang dipilih harus berurutan dan semuanya kosong.
  const bisaDipilih = useMemo(() => {
    const result = new Set<string>()
    slots.forEach((s, i) => {
      let ok = true
      for (let k = 0; k < hours; k++) {
        if (!slots[i + k]?.available) ok = false
      }
      if (ok) result.add(s.start)
    })
    return result
  }, [slots, hours])

  const dipilih = useMemo(() => {
    if (!start) return new Set<string>()
    const i = slots.findIndex((s) => s.start === start)
    return new Set(slots.slice(i, i + hours).map((s) => s.start))
  }, [slots, start, hours])

  async function pesan() {
    if (!court || !start) return
    setBusy(true)
    setError(null)
    try {
      const b = await api.createBooking({ court_id: court.id, starts_at: `${date} ${start}`, hours })
      setDone(b)
      setStart(null)
      onBooked()
      setSlots(await api.availability(court.id, date))
    } catch (e) {
      setError(e instanceof ApiError ? e.message : 'Gagal memesan.')
    } finally {
      setBusy(false)
    }
  }

  const ganti = (fn: () => void) => () => {
    setDone(null)
    setError(null)
    fn()
  }

  return (
    <section>
      <h2>Pilih lapangan</h2>
      <div className="court-list">
        {courts.map((c) => (
          <button
            key={c.id}
            className={`card court ${c.id === courtId ? 'selected' : ''}`}
            onClick={ganti(() => setCourtId(c.id))}
          >
            <strong>{c.name}</strong>
            <span className="muted">{c.description}</span>
            <span className="price">
              {rupiah(c.price_per_hour)}
              <small> / jam</small>
            </span>
            <small className="muted">
              Buka {String(c.open_hour).padStart(2, '0')}:00 - {String(c.close_hour).padStart(2, '0')}:00
            </small>
          </button>
        ))}
      </div>

      {court && (
        <div className="card booking-panel">
          <div className="row">
            <label>
              Tanggal
              <input
                type="date"
                value={date}
                min={today}
                onChange={(e) => ganti(() => setDate(e.target.value))()}
              />
            </label>
            <label>
              Durasi
              <select value={hours} onChange={(e) => ganti(() => { setHours(Number(e.target.value)); setStart(null) })()}>
                {Array.from({ length: MAX_HOURS }, (_, i) => i + 1).map((h) => (
                  <option key={h} value={h}>
                    {h} jam
                  </option>
                ))}
              </select>
            </label>
          </div>

          <p className="muted legend">
            <span className="dot free" /> Kosong <span className="dot taken" /> Terpakai <span className="dot pick" /> Dipilih
          </p>

          <div className={`slot-grid ${loadingSlots ? 'loading' : ''}`}>
            {slots.map((s) => {
              const pilih = dipilih.has(s.start)
              const ok = bisaDipilih.has(s.start)
              return (
                <button
                  key={s.start}
                  disabled={!s.available || (!ok && !pilih)}
                  className={`slot ${pilih ? 'pick' : s.available ? 'free' : 'taken'}`}
                  onClick={ganti(() => setStart(s.start))}
                  title={s.available ? '' : 'Tidak tersedia'}
                >
                  {s.start}
                </button>
              )
            })}
          </div>

          {start && (
            <div className="summary">
              <div>
                <strong>{court.name}</strong>
                <div className="muted">
                  {date} · {start} ({hours} jam)
                </div>
              </div>
              <div className="total">{rupiah(court.price_per_hour * hours)}</div>
              <button className="primary" onClick={pesan} disabled={busy}>
                {busy ? 'Memproses...' : 'Pesan sekarang'}
              </button>
            </div>
          )}

          {error && <p className="error">{error}</p>}
          {done && (
            <p className="success">
              Pesanan #{done.id} dibuat untuk {formatWaktu(done.starts_at)}. Bayar sebelum{' '}
              <strong>{done.pay_before ? jamSaja(done.pay_before) : '-'}</strong> di tab "Booking saya", atau jadwal
              dilepas kembali.
            </p>
          )}
        </div>
      )}
    </section>
  )
}
