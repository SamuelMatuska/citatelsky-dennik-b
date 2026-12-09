import { useState } from 'react'
import { api } from './api.js'

// Prihlásenie a registrácia (e-mail + heslo, heslo aspoň 8 znakov).
export default function Auth({ onAuthenticated }) {
  const [mode, setMode] = useState('login')
  const [form, setForm] = useState({ email: '', password: '' })
  const [errors, setErrors] = useState({})
  const [message, setMessage] = useState('')
  const [busy, setBusy] = useState(false)
  const registering = mode === 'register'

  async function submit(e) {
    e.preventDefault()
    setBusy(true)
    setErrors({})
    setMessage('')
    try {
      const data = await api(`/auth/${mode}`, { method: 'POST', body: form })
      onAuthenticated(data.user, registering)
    } catch (err) {
      setErrors(err.errors)
      setMessage(Object.keys(err.errors).length ? '' : err.message)
    } finally {
      setBusy(false)
    }
  }

  function switchMode() {
    setMode(registering ? 'login' : 'register')
    setErrors({})
    setMessage('')
  }

  return (
    <div className="page auth-page">
      <header className="masthead">
        <div className="masthead-text">
          <h1>Čitateľský denník B</h1>
          <p className="lede">Prihláste sa, aby ste videli svoje knižnice a knihy.</p>
        </div>
      </header>

      <section className="panel auth-panel" aria-labelledby="auth-heading">
        <h2 id="auth-heading">{registering ? 'Registrácia' : 'Prihlásenie'}</h2>
        <form onSubmit={submit} noValidate>
          <div className="grid auth-grid">
            <Field label="E-mail" error={errors.email}>
              <input
                type="email"
                autoComplete="email"
                value={form.email}
                onChange={(e) => setForm({ ...form, email: e.target.value })}
                required
              />
            </Field>
            <Field label={registering ? 'Heslo (aspoň 8 znakov)' : 'Heslo'} error={errors.password}>
              <input
                type="password"
                autoComplete={registering ? 'new-password' : 'current-password'}
                minLength={registering ? 8 : undefined}
                value={form.password}
                onChange={(e) => setForm({ ...form, password: e.target.value })}
                required
              />
            </Field>
          </div>
          {message && <p className="alert" role="alert">{message}</p>}
          <div className="form-actions">
            <button type="submit" className="btn btn-primary" disabled={busy}>
              {busy ? 'Chvíľku…' : registering ? 'Zaregistrovať sa' : 'Prihlásiť sa'}
            </button>
            <button type="button" className="btn btn-quiet" onClick={switchMode}>
              {registering ? 'Už mám účet' : 'Vytvoriť účet'}
            </button>
          </div>
        </form>
      </section>
    </div>
  )
}

function Field({ label, error, children }) {
  const message = error?.[0]
  return (
    <label className={`field${message ? ' has-error' : ''}`}>
      <span className="field-label">{label}</span>
      {children}
      {message && <span className="field-error">{message}</span>}
    </label>
  )
}
