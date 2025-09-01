import { defineStore } from 'pinia'
import api from '@/lib/api'

export const useWishlistStore = defineStore('wishlist', {
  state: () => ({
    items: [],
    loading: false,
    error: null,
  }),

  getters: {
    // if items are wishlist rows or products, count still works
    count: (s) => s.items.length,
    // normalize to pure products for UI
    products: (s) =>
      s.items
        .map((x) => x?.product ?? x)
        .filter(Boolean)
        .map((p) => {
          // make sure images exist (ProductCard friendly)
          if (!Array.isArray(p.images) && (p.image_url || p.image_path)) {
            p = {
              ...p,
              images: [{
                id: 'primary',
                image_url: p.image_url || null,
                image_path: p.image_path || null,
                is_primary: 1,
                sort_order: 0,
              }],
            }
          }
          return p
        }),
  },

  actions: {
    async fetch({ withProducts = true } = {}) {
      this.loading = true; this.error = null
      try {
        const { data } = await api.get('/buyer/wishlist', {
          params: { with_products: withProducts ? 1 : 0 },
        })
        const items =
          Array.isArray(data?.items) ? data.items :
          Array.isArray(data?.data)  ? data.data  :
          Array.isArray(data?.products) ? data.products :
          Array.isArray(data)        ? data       : []
        this.items = items
      } catch (e) {
        if (e?.response?.status === 401) this.items = []
        else this.error = e.response?.data?.message || e.message || 'Failed to load wishlist'
      } finally {
        this.loading = false
      }
    },

    async add(productId) {
      await api.post(`/buyer/wishlist/${productId}`)
      await this.fetch()
    },

    async remove(productId) {
      await api.delete(`/buyer/wishlist/${productId}`)
      await this.fetch()
    },

    reset() { this.items = []; this.loading = false; this.error = null },
  },
})
