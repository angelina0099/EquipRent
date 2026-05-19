const API_BASE_STORAGE_KEY = 'equiprent_api_base_url'

export function normalizeApiUrl(url) {
  return String(url || '').trim().replace(/\/+$/, '')
}

function uniqueUrls(urls) {
  return urls
    .map(normalizeApiUrl)
    .filter((url, index, list) => url && list.indexOf(url) === index)
}

function inferApiUrlsFromCurrentLocation() {
  if (typeof window === 'undefined') return []

  const { origin, pathname } = window.location
  const segments = pathname.split('/').filter(Boolean)
  const inferred = [
    `${origin}/api`,
    `${origin}/backend/public/api`,
  ]

  const frontendIndex = segments.indexOf('frontend')
  if (frontendIndex > 0) {
    const projectRoot = segments.slice(0, frontendIndex).join('/')
    inferred.push(`${origin}/${projectRoot}/backend/public/api`)
  }

  if (segments.length > 0) {
    inferred.push(`${origin}/${segments[0]}/backend/public/api`)
  }

  if (segments.length > 1) {
    inferred.push(`${origin}/${segments[0]}/${segments[1]}/backend/public/api`)
  }

  return inferred
}

export function buildApiBaseCandidates() {
  const persistedApiUrl = typeof window !== 'undefined'
    ? window.localStorage.getItem(API_BASE_STORAGE_KEY)
    : ''

  return uniqueUrls([
    persistedApiUrl,
    import.meta.env.VITE_API_URL,
    'http://127.0.0.1:8000/api',
    'http://localhost:8000/api',
    ...inferApiUrlsFromCurrentLocation(),
    'http://localhost/EquipRent0/equiprent/backend/public/api',
    'http://127.0.0.1/EquipRent0/equiprent/backend/public/api',
  ])
}

export function persistApiBaseUrl(url) {
  if (typeof window === 'undefined') return
  const normalized = normalizeApiUrl(url)
  if (!normalized) return
  window.localStorage.setItem(API_BASE_STORAGE_KEY, normalized)
}

export function clearPersistedApiBaseUrl() {
  if (typeof window === 'undefined') return
  window.localStorage.removeItem(API_BASE_STORAGE_KEY)
}

export function currentApiRootUrl() {
  const fallback = normalizeApiUrl(import.meta.env.VITE_API_URL || 'http://localhost:8000/api')
  const apiUrl = buildApiBaseCandidates()[0] || fallback
  return apiUrl.replace(/\/api\/?$/, '')
}

