import api from './api'

export async function listVendorProducts(params = {}) {
  const { data } = await api.get('/vendor/products', { params })
  return data
}

export async function getVendorProduct(id) {
  const { data } = await api.get(`/vendor/products/${id}`)
  return data
}

export async function createVendorProduct(payload) {
  const { data } = await api.post('/vendor/products', payload)
  return data
}

export async function updateVendorProduct(id, payload) {
  const { data } = await api.put(`/vendor/products/${id}`, payload)
  return data
}

export async function updateProductStatus(id, status) {
  const { data } = await api.patch(`/vendor/products/${id}/status`, { status })
  return data
}

export async function deleteVendorProduct(id) {
  const { data } = await api.delete(`/vendor/products/${id}`)
  return data
}

export async function restoreVendorProduct(id) {
  const { data } = await api.patch(`/vendor/products/${id}/restore`)
  return data
}
export async function listVendorVariants(productId, params = {}) {
  const { data } = await api.get(`/vendor/products/${productId}/variants`, {
    params: { per_page: 100, ...params },
  })
  return Array.isArray(data) ? { data } : data
}
export async function listVendorProductImages(productId) {
  const { data } = await api.get(`/vendor/products/${productId}/images`)
  return Array.isArray(data) ? { data } : data
}
