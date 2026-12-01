import { useEffect, useState } from 'react'
import { api } from '../api'
import { isoDate, rupiah } from '../format'
import type { Report } from '../types'

export default function AdminReport() {
  // Bawaan: bulan berjalan. Dihitung sekali saat komponen dibuat.
  const [from, setFrom] = useState(() => {
    const d = new Date()
    return isoDate(new Date(d.getFullYear(), d.getMonth(), 1))
  })
  const [to, setTo] = useState(() => {
    const d = new Date()
    return isoDate(new Date(d.getFullYear(), d.getMonth() + 1, 0))
  })
  const [report, setReport] = useState<Report | null>(null)
  const [error, setError] = useState<string | null>(null)

  useEffect(() => {
    setError(null)
    api
      .report(from, to)
      .then(setReport)
      .catch((e) => {
        setReport(null)
        setError(e.message)
      })
  }, [from, to])

  const max = Math.max(1, ...(report?.per_court.map((c) => c.revenue) ?? [0]))

  return (
    <section>
      <h2>Laporan pendapatan</h2>
      <div className="card">
        <div className="row">
          <label>
            Dari
            <input type="date" value={from} onChange={(e) => setFrom(e.target.value)} />
          </label>
          <label>
            Sampai
            <input type="date" value={to} onChange={(e) => setTo(e.target.value)} />
          </label>
        </div>
        {error && <p className="error">{error}</p>}
        {report && (
          <>
            <div className="stats">
              <div>
                <span className="muted">Pendapatan (lunas)</span>
                <strong className="big">{rupiah(report.total_revenue)}</strong>
              </div>
              <div>
                <span className="muted">Jumlah booking lunas</span>
                <strong className="big">{report.total_bookings}</strong>
              </div>
            </div>
            {report.per_court.length === 0 && <p className="muted">Belum ada booking lunas pada rentang ini.</p>}
            {report.per_court.map((c) => (
              <div key={c.court_id} className="bar-row">
                <span>{c.court}</span>
                <div className="bar">
                  <div style={{ width: `${(c.revenue / max) * 100}%` }} />
                </div>
                <span>
                  {rupiah(c.revenue)} <small className="muted">({c.bookings}x)</small>
                </span>
              </div>
            ))}
          </>
        )}
      </div>
    </section>
  )
}
