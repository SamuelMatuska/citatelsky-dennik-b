import { useEffect, useState } from 'react'
import { api } from './api.js'
import Auth from './Auth.jsx'
import Libraries from './Libraries.jsx'
import Shelf from './Shelf.jsx'
import BookForm from './BookForm.jsx'
import BookTable from './BookTable.jsx'
import ReadingList from './ReadingList.jsx'

export default function App() {
  const [user, setUser] = useState(undefined) // undefined = zisťujem, null = neprihlásený
  const [notice, setNotice] = useState('')

  useEffect(() => {
    api('/auth/me').then((d) => setUser(d.user)).catch(() => setUser(null))
  }, [])

  if (user === undefined) return <div className="page"><p className="lede">Načítavam…</p></div>
  if (user === null) {
    return (
      <Auth
        onAuthenticated={(u, registered) => {
          setNotice(registered ? 'Účet bol vytvorený.' : '')
          setUser(u)
        }}
      />
    )
  }
  return <Diary user={user} notice={notice} onDismissNotice={() => setNotice('')} onLogout={() => setUser(null)} />
}

function Diary({ user, notice, onDismissNotice, onLogout }) {
  const [view, setView] = useState('library') // 'library' | 'reading-list'
  const [libraries, setLibraries] = useState(null)
  const [libraryId, setLibraryId] = useState(null)
  const [books, setBooks] = useState(null)
  const [loadError, setLoadError] = useState('')
  const [editing, setEditing] = useState(null) // null = zavretý formulár, {} = nová kniha, kniha = úprava

  useEffect(() => {
    api('/libraries')
      .then((list) => {
        setLibraries(list)
        setLibraryId((id) => id ?? list[0]?.id ?? null)
      })
      .catch((e) => setLoadError(e.message))
  }, [])

  useEffect(() => {
    if (libraryId == null) return
    let current = true
    api(`/libraries/${libraryId}/books`)
      .then((list) => current && setBooks(list))
      .catch((e) => current && setLoadError(e.message))
    return () => {
      current = false
    }
  }, [libraryId])

  function selectLibrary(id) {
    setBooks(null)
    setEditing(null)
    setLoadError('')
    setLibraryId(id)
  }

  function bumpCount(delta) {
    setLibraries((list) => list.map((l) => (l.id === libraryId ? { ...l, books_count: l.books_count + delta } : l)))
  }

  // Po zmene stavu sa môžu zmeniť priority ostatných kníh zo zoznamu, preto po každej zmene načítame knihy znova.
  async function reload() {
    setBooks(await api(`/libraries/${libraryId}/books`))
  }

  async function updateBook(id, changes) {
    const book = await api(`/books/${id}`, { method: 'PUT', body: changes })
    setBooks((list) => list.map((b) => (b.id === id ? book : b)))
    reload().catch(() => {}) // stav alebo strany môžu zmeniť priority ostatných kníh zo zoznamu
    return book
  }

  async function deleteBook(book) {
    if (!window.confirm(`Naozaj zmazať knihu „${book.title}“?`)) return
    await api(`/books/${book.id}`, { method: 'DELETE' })
    setBooks((list) => list.filter((b) => b.id !== book.id))
    bumpCount(-1)
    reload().catch(() => {})
  }

  async function logout() {
    await api('/auth/logout', { method: 'POST' }).catch(() => {})
    onLogout()
  }

  const library = libraries?.find((l) => l.id === libraryId)

  return (
    <div className="page">
      <header className="masthead">
        <div className="masthead-text">
          <h1>Čitateľský denník B</h1>
          <p className="lede">{books && library ? `${library.name}: ${summary(books)}` : 'Načítavam…'}</p>
        </div>
        <div className="masthead-actions">
          <span className="user-email">{user.email}</span>
          <button type="button" className="btn btn-quiet" onClick={logout}>Odhlásiť sa</button>
          <button type="button" className="btn btn-quiet" onClick={() => setView(view === 'library' ? 'reading-list' : 'library')}>
            {view === 'library' ? 'Zoznam na prečítanie' : 'Späť do knižníc'}
          </button>
          {view === 'library' && library && !editing && (
            <button type="button" className="btn btn-primary" onClick={() => setEditing({})}>
              Pridať knihu
            </button>
          )}
        </div>
      </header>

      {notice && (
        <p className="notice" role="status">
          {notice}
          <button type="button" className="btn btn-quiet" onClick={onDismissNotice}>Zavrieť</button>
        </p>
      )}

      {view === 'reading-list' && <ReadingList />}

      {view === 'library' && <>
      {loadError && <p className="alert" role="alert">{loadError}</p>}

      {libraries && (
        <Libraries
          libraries={libraries}
          currentId={libraryId}
          onSelect={selectLibrary}
          onCreated={(l) => {
            setLibraries((list) => [...list, l])
            selectLibrary(l.id)
          }}
        />
      )}

      {books && books.length > 0 && <Shelf books={books} />}

      {editing && library && (
        <BookForm
          key={editing.id ?? 'new'}
          libraryId={libraryId}
          book={editing.id ? editing : null}
          onSaved={(book) => {
            if (!editing.id) bumpCount(1)
            setEditing(null)
            reload().catch(() => {})
          }}
          onCancel={() => setEditing(null)}
        />
      )}

      <main>
        {library && books && (
          <BookTable books={books} onUpdate={updateBook} onEdit={setEditing} onDelete={deleteBook} />
        )}
        {libraries && libraries.length === 0 && (
          <p className="empty">Vytvorte si prvú knižnicu a potom do nej pridajte knihy.</p>
        )}
      </main>
      </>}

      <footer className="footer">Laravel · React · MariaDB · Docker</footer>
    </div>
  )
}

function summary(books) {
  if (books.length === 0) return 'zatiaľ tu nie je žiadna kniha.'
  const reading = books.filter((b) => b.status === 'reading').length
  const read = books.filter((b) => b.status === 'read').length
  return `${books.length} ${plural(books.length, 'kniha', 'knihy', 'kníh')}, ${reading} práve čítate, ${read} máte prečítané.`
}

function plural(n, one, few, many) {
  if (n === 1) return one
  if (n >= 2 && n <= 4) return few
  return many
}
