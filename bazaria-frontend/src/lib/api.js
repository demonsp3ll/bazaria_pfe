import axios from 'axios'

const api = axios.create({
  baseURL:
    import.meta.env.VITE_API_BASE_URL ??
    import.meta.env.VITE_API_BASE ??
    'https://localhost:8000/api',
  headers: { Accept: 'application/json' },
})

const getToken = () =>
  localStorage.getItem('auth.token') ??
  sessionStorage.getItem('auth.token') ??
  localStorage.getItem('token') ??
  sessionStorage.getItem('token') ??
  null

const clearToken = () => {
  try {
    ;['auth.token', 'token'].forEach((k) => {
      localStorage.removeItem(k)
      sessionStorage.removeItem(k)
    })
  } catch {}
  delete api.defaults.headers.common.Authorization
}

api.interceptors.request.use((config) => {
  const token = getToken()
  if (token) config.headers.Authorization = `Bearer ${token}`
  else delete config.headers.Authorization
  return config
})

api.interceptors.response.use(
  (r) => r,
  (err) => {
    const status = err?.response?.status
    if (status === 401) {
      clearToken()
    }
    return Promise.reject(err)
  }
)

export default api
