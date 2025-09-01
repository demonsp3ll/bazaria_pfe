import api from './api'

const RAW_BASE =
  (api?.defaults?.baseURL ||
    import.meta.env.VITE_API_BASE_URL ||
    import.meta.env.VITE_API_BASE ||
    'http://localhost:8000/api').replace(/\/+$/, '')

const API_BASE = RAW_BASE
const APP_BASE = RAW_BASE.replace(/\/api$/i, '')

export function assetUrl(path) {
  if (!path) return ''
  if (/^https?:\/\//i.test(path)) return path
  const cleaned = String(path).replace(/^\/+/, '').replace(/^storage\//i, '')
  return `${APP_BASE}/storage/${cleaned}`
}

export async function listProducts(params = {}) {
  const { data } = await api.get('/products', { params })
  return data
}

export async function listVendorProducts() {
  const { data } = await api.get('/vendor/products')
  return Array.isArray(data) ? data : (Array.isArray(data?.data) ? data.data : [])
}

export { API_BASE, APP_BASE }
