import { useState } from 'react'
import { api } from './api.js'

// Zoznam knižníc (záložky) a vytvorenie novej.
export default function Libraries({ libraries, currentId, onSelect, onCreated }) {
  const [adding, setAdding] = useState(libraries.length === 0)
  const [name, setName] = useState('')
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  async function create(e) {
    e.preventDefault()
    setBusy(true)
    setError('')
    try {
      const library = await api('/libraries', { method: 'POST', body: { name } })
      setName('')
      setAdding(false)
      onCreated(library)
    } catch (err) {
      setError(err.errors?.name?.[0] || err.message)
    } finally {
      setBusy(false)
    }
  }

  return (
    <nav className="libraries" aria-label="Knižnice">
      <ul className="library-tabs">
        {libraries.map((l) => (
          <li key={l.id}>
            <button
              type="button"
              className={`library-tab${l.id === currentId ? ' is-current' : ''}`}
              aria-current={l.id === currentId ? 'true' : undefined}
              onClick={() => onSelect(l.id)}
            >
              {l.name} <span className="library-count">{l.books_count}</span>
            </button>
          </li>
        ))}
        {!adding && (
          <li>
            <button type="button" className="btn btn-quiet" onClick={() => setAdding(true)}>
              Nová knižnica
            </button>
          </li>
        )}
      </ul>

      {adding && (
        <form className="library-form" onSubmit={create} noValidate>
          <label className="sr-only" htmlFor="library-name">Názov knižnice</label>
          <input
            id="library-name"
            value={name}
            maxLength={100}
            placeholder="Názov novej knižnice, napr. Doma"
            onChange={(e) => setName(e.target.value)}
            autoFocus
          />
          <button type="submit" className="btn btn-primary" disabled={busy}>Vytvoriť</button>
          {libraries.length > 0 && (
            <button type="button" className="btn btn-quiet" onClick={() => { setAdding(false); setError('') }}>Zrušiť</button>
          )}
          {error && <span className="field-error" role="alert">{error}</span>}
        </form>
      )}
    </nav>
  )
}
