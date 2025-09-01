import { defineStore } from 'pinia'
import api from '@/lib/api'
import * as guestCart from '@/lib/guestCart'

export const useCartStore = defineStore('cart', {
  state: () => ({
    items: [],
    loading: false,
    error: null,
  }),

  getters: {
    count: (s) => s.items.reduce((sum, it) => {
      const q = Number(it.quantity ?? it.qty ?? it.pivot?.quantity ?? 1)
      return sum + (Number.isFinite(q) ? q : 1)
    }, 0),
  },

  actions: {
    async fetch() {
      this.loading = true; this.error = null
      try {
        const { data } = await api.get('/buyer/cart')

        const payload = data?.cart ?? data
        const items =
          Array.isArray(payload?.items) ? payload.items :
          Array.isArray(payload?.data)  ? payload.data  :
          Array.isArray(payload)        ? payload       : []

        this.items = items
      } catch (e) {
        if (e?.response?.status === 401) {
          try {
            const items = guestCart.getItems?.() ?? []
            this.items = Array.isArray(items) ? items : []
          } catch { this.items = [] }
        } else {
          this.error = e?.response?.data?.message || e.message || 'Failed to load cart'
        }
      } finally {
        this.loading = false
      }
    },

    async add(payload) {
      await api.post('/buyer/cart/items', payload)
      await this.fetch()
    },
    async update(id, payload) {
      await api.patch(`/buyer/cart/items/${id}`, payload)
      await this.fetch()
    },
    async remove(id) {
      await api.delete(`/buyer/cart/items/${id}`)
      await this.fetch()
    },
    async clear() {
      await api.delete('/buyer/cart/clear')
      await this.fetch()
    },

    reset() { this.items = []; this.loading = false; this.error = null },
  },
})
