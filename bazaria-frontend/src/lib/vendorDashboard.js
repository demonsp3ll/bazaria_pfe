import api from './api'

export async function getVendorReferrers() {
  const { data } = await api.get('/vendor/dashboard/referrers')
  return data
}

export async function getViewsVsPurchases() {
  const { data } = await api.get('/vendor/dashboard/views-vs-purchases')
  return data
}

export async function getLowViewed() {
  const { data } = await api.get('/vendor/dashboard/low-views')
  return data
}

export async function getViewsByDay(days = 7) {
  const { data } = await api.get('/vendor/dashboard/views-by-day', { params: { days } })
  return data
}
export async function getOrderByDay () {
  const { data } = await api.get('/vendor/dashboard/orders-by-day')
  console.log('API response for orders by day:', data) // Log the response
  return data
}

export async function getMostViewed() {
  const { data } = await api.get('/vendor/dashboard/most-viewed')
  return data
}

export async function getOrderStats() {
  const { data } = await api.get('/vendor/dashboard/order-stats')
  console.log(data)
  return data
}

export async function getSalesByDay(days = 30) {
  const { data } = await api.get('/vendor/dashboard/sales-by-day', { params: { days } })
  return data
}

export async function getTopSellingProducts() {
  const { data } = await api.get('/vendor/dashboard/top-selling-products')
  return data
}
