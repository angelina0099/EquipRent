import axios from 'axios'
import {
  buildApiBaseCandidates,
  clearPersistedApiBaseUrl,
  normalizeApiUrl,
  persistApiBaseUrl,
} from '@/utils/apiBase'

const fallbackApiBaseUrls = buildApiBaseCandidates()
const defaultApiBaseUrl = fallbackApiBaseUrls[0] || normalizeApiUrl(import.meta.env.VITE_API_URL || 'http://localhost:8000/api')

const api = axios.create({
  baseURL: defaultApiBaseUrl,
  headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
})

persistApiBaseUrl(api.defaults.baseURL)

// Attach token on every request
api.interceptors.request.use((config) => {
  const token = localStorage.getItem('token')
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

// Handle 401 globally
api.interceptors.response.use(
  (res) => res,
  async (err) => {
    if (!err.response && err.config) {
      const attempted = Array.isArray(err.config.__attemptedBaseUrls)
        ? err.config.__attemptedBaseUrls
        : []
      const currentBaseUrl = normalizeApiUrl(err.config.baseURL || api.defaults.baseURL)
      const knownAttempted = currentBaseUrl ? [...attempted, currentBaseUrl] : [...attempted]
      const nextBaseUrl = buildApiBaseCandidates().find((url) => !knownAttempted.includes(url))

      if (nextBaseUrl) {
        err.config.__attemptedBaseUrls = [...knownAttempted, nextBaseUrl]
        err.config.baseURL = nextBaseUrl
        api.defaults.baseURL = nextBaseUrl
        persistApiBaseUrl(nextBaseUrl)
        return api.request(err.config)
      }

      const attemptedUrls = knownAttempted.length ? knownAttempted.join(', ') : 'aucune URL'
      clearPersistedApiBaseUrl()
      err.message = `Impossible de joindre le serveur API. URLs testees: ${attemptedUrls}. Demarrez le backend Laravel (php artisan serve) ou configurez VITE_API_URL.`
    }

    if (err.response?.status === 401 && !err.config?.url?.includes('/logout')) {
      localStorage.removeItem('token')
      window.location.href = '/login'
    }
    return Promise.reject(err)
  }
)

export default api
