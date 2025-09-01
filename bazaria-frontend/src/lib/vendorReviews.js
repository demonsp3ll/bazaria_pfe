import api from './api'

export async function listVendorReviews({
  page = 1,
  per_page = 20,
  q = '',
  rating = '',
  status = '',
  sort = 'created_at',
  dir = 'desc',
} = {}) {
  const { data } = await api.get('/vendor/reviews', {
    params: { page, per_page, q, rating, status, sort, dir },
  })
  return data
}

export async function updateVendorReviewStatus(id, status) {
  const { data } = await api.patch(`/vendor/reviews/${id}/status`, { status })

  return data
}

export async function deleteVendorReview(id) {
  const { data } = await api.delete(`/vendor/reviews/${id}`)
  return data
}
