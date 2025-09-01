import api from '@/lib/api'

const clean = (obj) =>
  Object.fromEntries(
    Object.entries(obj).filter(([, v]) => v !== '' && v !== null && v !== undefined)
  )

export const adminProducts = {
  async list(params = {}) {
    const { data } = await api.get('/admin/products', { params: clean(params) })
    return data
  },
  async search(params = {}) {

    const { data } = await api.get('/admin/products/search', { params: clean(params) })
    return data
  },
  async show(id) {
    const { data } = await api.get(`/admin/products/${id}`)
    return data
  },
  async moderate(id, payload) {
    const { data } = await api.patch(`/admin/products/${id}/moderate`, payload)
    return data
  },
}
