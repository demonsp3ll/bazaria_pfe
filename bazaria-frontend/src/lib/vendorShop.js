import api from '@/lib/api'

export async function fetchShop() {
  const { data } = await api.get('/vendor/shop')
  return data
}

export async function updateShop(payload = {}) {
  const { data } = await api.patch('/vendor/shop', payload)
  return data
}

export async function uploadLogo(file) {
  const fd = new FormData()
  fd.append('logo', file)
  const { data } = await api.post('/vendor/shop/logo', fd, {
    headers: { 'Content-Type': 'multipart/form-data' },
  })
  return data
}

export async function uploadBanner(file) {
  const fd = new FormData()
  fd.append('banner', file)
  const { data } = await api.post('/vendor/shop/banner', fd, {
    headers: { 'Content-Type': 'multipart/form-data' },
  })
  return data
}

export async function updatePolicies({ shipping_policy, return_policy } = {}) {
  const payload = {}
  if (shipping_policy !== undefined) payload.shipping_policy = shipping_policy
  if (return_policy !== undefined) payload.return_policy = return_policy
  const { data } = await api.patch('/vendor/shop/policies', payload)
  return data
}

export async function updateSeo({ seo_title, seo_description } = {}) {
  const payload = {}
  if (seo_title !== undefined) payload.seo_title = seo_title
  if (seo_description !== undefined) payload.seo_description = seo_description
  const { data } = await api.patch('/vendor/shop/seo', payload)
  return data
}


