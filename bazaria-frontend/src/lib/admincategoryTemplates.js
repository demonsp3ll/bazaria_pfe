import api from '@/lib/api'

export const adminCategoryTemplates = {
  list(params = {}) {
    return api.get('/admin/category-templates', { params }).then(r => r.data)
  },
  get(id) {
    return api.get(`/admin/category-templates/${id}`).then(r => r.data)
  },
  create(payload) {
    return api.post('/admin/category-templates', payload).then(r => r.data)
  },
  update(id, payload) {
    return api.put(`/admin/category-templates/${id}`, payload).then(r => r.data)
  },
  destroy(id) {
    return api.delete(`/admin/category-templates/${id}`).then(r => r.data)
  },
}
