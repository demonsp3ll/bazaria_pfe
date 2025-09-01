import api from '@/lib/api'

export const adminTags = {
  list(params = {}) {
    return api.get('/admin/tags', { params }).then(r => r.data)
  },
  get(id) {
    return api.get(`/admin/tags/${id}`).then(r => r.data)
  },
  create(payload) {
    return api.post('/admin/tags', payload).then(r => r.data)
  },
  update(id, payload) {
    return api.put(`/admin/tags/${id}`, payload).then(r => r.data)
  },
  destroy(id) {
    return api.delete(`/admin/tags/${id}`).then(r => r.data)
  },
}
