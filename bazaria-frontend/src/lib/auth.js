import api from './api'

export const authApi = {
  async register(payload) {
    const { data } = await api.post('/register', payload)
    return data
  },
  async login(payload) {
    const { data } = await api.post('/login', payload)
    return data
  },
  async logout() {
    try { await api.post('/logout') } catch (_) {}
    return true
  },
}
