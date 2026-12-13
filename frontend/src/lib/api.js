// Symfony API bilan ishlash uchun yupqa qobiq. Sessiya cookie orqali saqlanadi.
export class ApiError extends Error {
  constructor(message, status, data) {
    super(message)
    this.status = status
    this.data = data
  }
}

let onUnauthorized = () => {}
export const setUnauthorizedHandler = (fn) => (onUnauthorized = fn)

async function request(method, url, body) {
  const opts = { method, credentials: 'same-origin', headers: { Accept: 'application/json' } }
  if (body instanceof FormData) {
    opts.body = body
  } else if (body !== undefined) {
    opts.headers['Content-Type'] = 'application/json'
    opts.body = JSON.stringify(body)
  }
  let res
  try {
    res = await fetch('/api' + url, opts)
  } catch {
    throw new ApiError('Server bilan aloqa yo‘q. Internet yoki serverni tekshiring.', 0)
  }
  const data = res.headers.get('content-type')?.includes('json') ? await res.json() : null
  if (!res.ok) {
    if (res.status === 401 && !url.startsWith('/login')) onUnauthorized()
    throw new ApiError(data?.error || `Xatolik (${res.status})`, res.status, data)
  }
  return data
}

export const api = {
  get: (u) => request('GET', u),
  post: (u, b = {}) => request('POST', u, b),
  put: (u, b = {}) => request('PUT', u, b),
  del: (u) => request('DELETE', u),
}
