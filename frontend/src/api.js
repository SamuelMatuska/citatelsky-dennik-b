// Tenký obal nad fetch: JSON dnu aj von, chyby ako výnimka so správou a chybami polí.
// Session je v cookie (rovnaký pôvod), CSRF token sa posiela z cookie XSRF-TOKEN v hlavičke X-XSRF-TOKEN.
function xsrfToken() {
  const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/)
  return match ? decodeURIComponent(match[1]) : null
}

export async function api(path, { method = 'GET', body } = {}) {
  const headers = { Accept: 'application/json' }
  if (body) headers['Content-Type'] = 'application/json'
  const token = xsrfToken()
  if (token && method !== 'GET') headers['X-XSRF-TOKEN'] = token

  const res = await fetch(`/api${path}`, {
    method,
    headers,
    credentials: 'same-origin',
    body: body ? JSON.stringify(body) : undefined,
  })
  if (res.status === 204) return null
  const data = await res.json().catch(() => ({}))
  if (!res.ok) {
    const error = new Error(data.message || 'Niečo sa pokazilo. Skúste to znova.')
    error.status = res.status
    error.errors = data.errors || {}
    throw error
  }
  return data
}
