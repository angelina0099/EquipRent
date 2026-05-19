import { currentApiRootUrl } from './apiBase'

function apiBaseUrl() {
  return currentApiRootUrl()
}

export function imageUrl(path) {
  if (!path) return ''
  if (/^https?:\/\//i.test(path)) return path
  const cleanPath = String(path).replace(/^\/+/, '')
  return `${apiBaseUrl()}/storage/${cleanPath}`
}
