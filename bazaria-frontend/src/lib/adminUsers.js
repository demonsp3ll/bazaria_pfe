import api from '@/lib/api'

export const adminUsers = {
  async list(params = {}) {
    const { data } = await api.get('/admin/users', { params })
    return data
  },
  async show(id) {
    const { data } = await api.get(`/admin/users/${id}`)
    return data
  },
  async updateStatus(id, payload) {
    const { data } = await api.patch(`/admin/users/${id}/status`, payload)
    return data
  },
  async notify(id, payload) {
    const { data } = await api.post(`/admin/users/${id}/notify`, payload)
    return data
  },
}
