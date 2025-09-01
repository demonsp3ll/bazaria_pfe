import api from './api'

export async function listWishlist({ withProducts = true } = {}) {
  const { data } = await api.get('/buyer/wishlist', {
    params: { with_products: withProducts ? 1 : 0 },
  })
  return data
}

export async function addToWishlist(productId) {
  const { data } = await api.post(`/buyer/wishlist/${productId}`)
  return data
}

export async function removeFromWishlist(productId) {
  const { data } = await api.delete(`/buyer/wishlist/${productId}`)
  return data
}
