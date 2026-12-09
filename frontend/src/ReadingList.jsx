import { useEffect, useState } from 'react'
import { api } from './api.js'

// Zoznam na prečítanie (S.31): knihy zo všetkých knižníc podľa priority, poradie sa mení tlačidlami ▲▼.
export default function ReadingList() {
  const [books, setBooks] = useState(null)
  const [error, setError] = useState('')
  const [busyId, setBusyId] = useState(null)

  useEffect(() => {
    let current = true
    api('/reading-list')
      .then((list) => current && setBooks(list))
      .catch((e) => current && setError(e.message))
    return () => {
      current = false
    }
  }, [])

  async function move(book, position) {
    setBusyId(book.id)
    setError('')
    try {
      await api(`/books/${book.id}/priority`, { method: 'POST', body: { priority: position } })
    } catch (e) {
      setError(e.errors?.priority?.[0] || e.message) // 422: správa z API
    }
    try {
      setBooks(await api('/reading-list')) // poradie vždy podľa servera
    } catch (e) {
      setError(e.message)
    } finally {
      setBusyId(null)
    }
  }

  return (
    <section className="panel reading-list" aria-labelledby="reading-list-heading">
      <h2 id="reading-list-heading">Zoznam na prečítanie</h2>
      {error && <p className="alert" role="alert">{error}</p>}
      {books === null && !error && <p className="lede">Načítavam…</p>}
      {books && books.length === 0 && (
        <p className="empty">Zoznam je prázdny. Knihe nastavte stav „Na zozname na prečítanie“ a objaví sa tu.</p>
      )}
      {books && books.length > 0 && (
        <ol className="reading-items">
          {books.map((book, i) => (
            <li key={book.id} className="reading-item">
              <span className="reading-pos" aria-hidden="true">{i + 1}</span>
              <span className="reading-text">
                <span className="book-title">{book.title}</span>
                <span className="book-author">{book.author}{book.library ? ` · ${book.library}` : ''}</span>
              </span>
              <span className="reading-moves">
                <button
                  type="button"
                  className="btn btn-quiet"
                  aria-label={`Posunúť knihu ${book.title} vyššie`}
                  disabled={i === 0 || busyId !== null}
                  onClick={() => move(book, i)}
                >
                  ▲
                </button>
                <button
                  type="button"
                  className="btn btn-quiet"
                  aria-label={`Posunúť knihu ${book.title} nižšie`}
                  disabled={i === books.length - 1 || busyId !== null}
                  onClick={() => move(book, i + 2)}
                >
                  ▼
                </button>
              </span>
            </li>
          ))}
        </ol>
      )}
    </section>
  )
}
