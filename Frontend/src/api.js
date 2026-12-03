const API_BASE = (import.meta.env.VITE_API_URL || '/api').replace(/\/$/, '')

export function getToken() {
  return localStorage.getItem('agrisuroy.token') || ''
}

export function setToken(token) {
  if (token) localStorage.setItem('agrisuroy.token', token)
  else localStorage.removeItem('agrisuroy.token')
}

export function notifyDataChanged() {
  const timestamp = String(Date.now())
  try {
    localStorage.setItem('agrisuroy.data-sync', timestamp)
  } catch { /* storage may be unavailable */ }

  if (typeof window !== 'undefined') {
    window.dispatchEvent(new CustomEvent('agrisuroy:data-changed'))
  }
}

async function apiRequest(path, options = {}) {
  const token = getToken()
  const headers = {
    'Accept': 'application/json',
    ...(options.body ? { 'Content-Type': 'application/json' } : {}),
    ...(token ? { 'Authorization': `Bearer ${token}` } : {}),
    ...(options.headers || {}),
  }

  const response = await fetch(`${API_BASE}${path}`, { ...options, headers })
  let payload = null
  try { payload = await response.json() } catch { payload = null }

  if (!response.ok) {
    const message = payload?.message
      || (payload?.errors ? Object.values(payload.errors).flat()[0] : null)
      || 'The request could not be completed.'
    throw new Error(message)
  }

  const method = (options.method || 'GET').toUpperCase()
  if (method !== 'GET') notifyDataChanged()

  return payload
}

export const api = {
  register: (data) => apiRequest('/register', { method: 'POST', body: JSON.stringify(data) }),
  login: (data) => apiRequest('/login', { method: 'POST', body: JSON.stringify(data) }),
  me: () => apiRequest('/me'),
  updateProfile: (data) => apiRequest('/profile', { method: 'PUT', body: JSON.stringify(data) }),
  deleteAccount: () => apiRequest('/account', { method: 'DELETE' }),
  logout: () => apiRequest('/logout', { method: 'POST' }),
  destinations: () => apiRequest('/destinations'),
  storeDestination: (data) => apiRequest('/destinations', { method: 'POST', body: JSON.stringify(data) }),
  marketplace: () => apiRequest('/marketplace'),
  storeMarketplaceItem: (data) => apiRequest('/marketplace', { method: 'POST', body: JSON.stringify(data) }),
  myMarketplaceItems: () => apiRequest('/marketplace/my'),
  unlistMarketplaceItem: (itemId) => apiRequest(`/marketplace/${String(itemId).replace(/\D/g, '')}`, { method: 'DELETE' }),
  cart: () => apiRequest('/cart'),
  updateCart: (itemId, quantity) => apiRequest('/cart', { method: 'PUT', body: JSON.stringify({ itemId, quantity }) }),
  removeCart: (itemId) => apiRequest(`/cart/${String(itemId).replace(/\D/g, '')}`, { method: 'DELETE' }),
  checkout: (receiver) => apiRequest('/checkout', { method: 'POST', body: JSON.stringify({ receiver }) }),
  saved: () => apiRequest('/saved'),
  toggleSaved: (destinationId) => apiRequest(`/saved/${destinationId}`, { method: 'POST' }),
  bookings: () => apiRequest('/bookings'),
  storeBooking: (data) => apiRequest('/bookings', { method: 'POST', body: JSON.stringify(data) }),
}
