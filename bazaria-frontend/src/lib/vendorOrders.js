
import api from './api'


export async function listVendorOrders({
  page = 1,
  per_page = 10,
  q = '',
  status = '',
  sort = 'created_at',
  dir = 'desc',
} = {}) {
  const { data } = await api.get('/vendor/orders', {
    params: { page, per_page, q, status, sort, dir },
  })
  return data
}

export async function getVendorOrder(id) {
  const { data } = await api.get(`/vendor/orders/${id}`)
  console.log('getVendorOrder', data)
  return data
}


export async function updateOrderItemStatus(itemId, statusOrPayload) {
  const payload =
    typeof statusOrPayload === 'string'
      ? { status: statusOrPayload }
      : statusOrPayload

  const { data } = await api.patch(
    `/vendor/order-items/${itemId}/status`,
    payload
  )
  return data
}


export async function bulkUpdateOrderItemsStatus(itemIds = [], status) {
  const uniqueIds = [...new Set(itemIds)]
    .map((x) => parseInt(x, 10))
    .filter((x) => Number.isInteger(x))

  const { data } = await api.patch('/vendor/order-items/bulk-status', {
    item_ids: uniqueIds,
    status,
  })
  return data
}


export async function bulkUpdateBySellerOrder(orderId, status, filterFn = () => true) {
  const detail = await getVendorOrder(orderId)
  const ids = (detail.items || [])
    .filter(filterFn)
    .map((it) => it.id)
  if (ids.length === 0) {
    return { updated: [], unchanged: [], invalid: [], not_found: [], stock_blocked: [], counts: { requested: 0, updated: 0, unchanged: 0, invalid: 0, not_found: 0, blocked: 0 } }
  }
  return bulkUpdateOrderItemsStatus(ids, status)
}



export async function getVendorProduct(productId) {
  const { data } = await api.get(`/vendor/products/${productId}`)
  return data
}

