import { useState, type FormEvent } from 'react'
import { api, ApiError, setToken } from '../api'
import type { User } from '../types'

export default function AuthForm({ onLogin }: { onLogin: (user: User) => void }) {
  const [mode, setMode] = useState<'login' | 'register'>('login')
  const [form, setForm] = useState({ name: '', email: '', password: '', phone: '' })
  const [error, setError] = useState<string | null>(null)
  const [fields, setFields] = useState<Record<string, string[]>>({})
  const [busy, setBusy] = useState(false)

  const set = (k: keyof typeof form) => (e: React.ChangeEvent<HTMLInputElement>) =>
    setForm({ ...form, [k]: e.target.value })

  async function submit(e: FormEvent) {
    e.preventDefault()
    setBusy(true)
    setError(null)
    setFields({})
    try {
      const res =
        mode === 'login'
          ? await api.login(form.email, form.password)
          : await api.register({
              name: form.name,
              email: form.email,
              password: form.password,
              phone: form.phone || undefined,
            })
      setToken(res.token)
      onLogin(res.user)
    } catch (err) {
      if (err instanceof ApiError) {
        setError(err.message)
        setFields(err.fields)
      } else {
        setError('Tidak bisa terhubung ke server.')
      }
    } finally {
      setBusy(false)
    }
  }

  const fieldError = (k: string) => fields[k]?.[0] && <small className="field-error">{fields[k][0]}</small>

  return (
    <div className="auth-wrap">
      <form className="card auth" onSubmit={submit}>
        <h1>Futsalin</h1>
        <p className="muted">Pesan lapangan futsal tanpa antre.</p>

        <div className="tabs small">
          <button type="button" className={mode === 'login' ? 'active' : ''} onClick={() => setMode('login')}>
            Masuk
          </button>
          <button type="button" className={mode === 'register' ? 'active' : ''} onClick={() => setMode('register')}>
            Daftar
          </button>
        </div>

        {mode === 'register' && (
          <label>
            Nama
            <input value={form.name} onChange={set('name')} required autoComplete="name" />
            {fieldError('name')}
          </label>
        )}
        <label>
          Email
          <input type="email" value={form.email} onChange={set('email')} required autoComplete="email" />
          {fieldError('email')}
        </label>
        <label>
          Kata sandi
          <input
            type="password"
            value={form.password}
            onChange={set('password')}
            required
            minLength={mode === 'register' ? 8 : undefined}
            autoComplete={mode === 'login' ? 'current-password' : 'new-password'}
          />
          {fieldError('password')}
        </label>
        {mode === 'register' && (
          <label>
            Nomor telepon (opsional)
            <input value={form.phone} onChange={set('phone')} inputMode="tel" autoComplete="tel" />
            {fieldError('phone')}
          </label>
        )}

        {error && <p className="error">{error}</p>}
        <button className="primary" disabled={busy}>
          {busy ? 'Memproses...' : mode === 'login' ? 'Masuk' : 'Buat akun'}
        </button>
      </form>
    </div>
  )
}
