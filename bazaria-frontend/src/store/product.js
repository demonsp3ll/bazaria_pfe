
import { defineStore } from 'pinia'
import api from '@/lib/api'


export async function fetchTrending({ days = 7, limit = 12, category_id } = {}) {
  const params = { days, limit }
  if (category_id) params.category_id = category_id
  const { data } = await api.get('/products/views/top', { params })

  return Array.isArray(data) ? data : []
}

export async function fetchBestSellers({ days = 7, limit = 12, category_id } = {}) {
  const params = { days, limit }
  if (category_id) params.category_id = category_id
  const { data } = await api.get('/products/sales/top', { params })

  return Array.isArray(data) ? data : []
}

export const useProductStore = defineStore('products', {
  state: () => ({
    items: [],
    loading: false,
    error: null,
  }),
  actions: {
    async fetchAll() {
      this.loading = true; this.error = null
      try {
        const { data } = await api.get('/vendor/products')
        this.items = (Array.isArray(data) ? data : []).map(p => {

          const variants = Array.isArray(p.variants)
            ? p.variants.map(v => ({
                ...v,
                stock_quantity: Number(v?.stock_quantity ?? 0),
              }))
            : []

          const backendTotal = p.total_stock
          const computedTotal = variants.reduce((s, v) => s + (Number(v.stock_quantity) || 0), 0)

          return {
            ...p,
            variants,

            total_stock: backendTotal != null ? Number(backendTotal) : computedTotal,
          }
        })
      } catch (e) {
        this.error = e.response?.data?.message || e.message
        throw e
      } finally {
        this.loading = false
      }
    },

    async remove(id) {
      await api.delete(`/vendor/products/${id}`)
      this.items = this.items.filter(p => p.id !== id)
    },

    async updateStatus(id, status) {
      const { data } = await api.patch(`/vendor/products/${id}/status`, { status })
      const i = this.items.findIndex(p => p.id === id)
      if (i > -1) this.items[i].status = data.status
    },

    async publish(id) {
      const { data } = await api.post(`/vendor/products/${id}/publish`)
      const i = this.items.findIndex(p => p.id === id)
      if (i > -1) this.items[i] = { ...this.items[i], ...data.product }
      return data.product
    },

    async getOne(id) {
      const { data } = await api.get(`/vendor/products/${id}`)
      return data
    },
  }

})
