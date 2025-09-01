import api from './api'

export const getProfile = () => api.get('/buyer/profile').then(r => r.data)
export const updateProfile = (data) => api.patch('/buyer/profile', data).then(r => r.data)
export const uploadAvatar = (file) => {
  const fd = new FormData(); fd.append('avatar', file)
  return api.post('/buyer/profile/avatar', fd).then(r => r.data)
}

export const listAddresses = () => api.get('/buyer/addresses').then(r => r.data)
export const createAddress = (d) => api.post('/buyer/addresses', d).then(r => r.data)
export const updateAddress = (id,d) => api.patch(`/buyer/addresses/${id}`, d).then(r => r.data)
export const deleteAddress = (id) => api.delete(`/buyer/addresses/${id}`).then(r => r.data)
export const makeDefault = (id) => api.patch(`/buyer/addresses/${id}/default`).then(r => r.data)

export const listFollows = () => api.get('/buyer/follows').then(r => r.data)
export const followShop = (vendorId) => api.post(`/buyer/follows/${vendorId}`).then(r => r.data)
export const unfollowShop = (vendorId) => api.delete(`/buyer/follows/${vendorId}`).then(r => r.data)
