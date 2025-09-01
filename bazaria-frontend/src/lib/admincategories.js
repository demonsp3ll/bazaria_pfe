import api from '@/lib/api'

export const adminCategories = {
  list(params = {}) {
    return api.get('/admin/categories', { params }).then(r => r.data)
  },
  get(id) {
    return api.get(`/admin/categories/${id}`).then(r => r.data)
  },
  create(payload) {
    return api.post('/admin/categories', payload).then(r => r.data)
  },
  update(id, payload) {
    return api.put(`/admin/categories/${id}`, payload).then(r => r.data)
  },
  destroy(id) {
    return api.delete(`/admin/categories/${id}`).then(r => r.data)
  },
}
