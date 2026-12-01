import { useEffect, useState } from 'react'
import { api, getToken, setToken } from './api'
import AdminReport from './components/AdminReport'
import AuthForm from './components/AuthForm'
import Courts from './components/Courts'
import MyBookings from './components/MyBookings'
import type { User } from './types'

type Tab = 'courts' | 'bookings' | 'report'

export default function App() {
  const [user, setUser] = useState<User | null>(null)
  const [checking, setChecking] = useState(() => getToken() !== null)
  const [tab, setTab] = useState<Tab>('courts')
  const [refreshKey, setRefreshKey] = useState(0)

  // Pulihkan sesi dari token yang tersimpan.
  useEffect(() => {
    if (!getToken()) return
    api
      .me()
      .then(setUser)
      .catch(() => setToken(null))
      .finally(() => setChecking(false))
  }, [])

  async function logout() {
    try {
      await api.logout()
    } catch {
      /* token mungkin sudah tidak berlaku; tetap keluar */
    }
    setToken(null)
    setUser(null)
    setTab('courts')
  }

  if (checking) return <p className="center muted">Memuat...</p>
  if (!user) return <AuthForm onLogin={setUser} />

  const isAdmin = user.role === 'admin'

  return (
    <>
      <header className="topbar">
        <div className="brand">Futsalin</div>
        <nav className="tabs">
          <button className={tab === 'courts' ? 'active' : ''} onClick={() => setTab('courts')}>
            Lapangan
          </button>
          <button className={tab === 'bookings' ? 'active' : ''} onClick={() => setTab('bookings')}>
            {isAdmin ? 'Semua booking' : 'Booking saya'}
          </button>
          {isAdmin && (
            <button className={tab === 'report' ? 'active' : ''} onClick={() => setTab('report')}>
              Laporan
            </button>
          )}
        </nav>
        <div className="user">
          <span>
            {user.name}
            {isAdmin && <span className="badge paid">admin</span>}
          </span>
          <button className="ghost" onClick={logout}>
            Keluar
          </button>
        </div>
      </header>

      <main>
        {tab === 'courts' && <Courts onBooked={() => setRefreshKey((k) => k + 1)} />}
        {tab === 'bookings' && <MyBookings isAdmin={isAdmin} refreshKey={refreshKey} />}
        {tab === 'report' && isAdmin && <AdminReport />}
      </main>
    </>
  )
}
