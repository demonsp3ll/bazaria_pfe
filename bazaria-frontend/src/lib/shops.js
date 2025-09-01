import api from './api'

export const getShops = (params = {}) =>
  api.get('/shops', { params }).then(r => r.data)

export const getShop = (slug) =>
  api.get(`/shop/${slug}`).then(r => r.data)

export const getShopProducts = (slug, params = {}) =>
  api.get(`/shop/${slug}/products`, { params }).then(r => r.data)
