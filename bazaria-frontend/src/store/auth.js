import { defineStore } from 'pinia'
import api from '@/lib/api'
import { authApi } from '@/lib/auth'
import * as guestCart from '@/lib/guestCart'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    token: localStorage.getItem('token') || sessionStorage.getItem('token') || null,
    loading: false,
    error: null,
  }),

  actions: {
    initFromStorage() {
      const t = localStorage.getItem('token') || sessionStorage.getItem('token')
      if (t) {
        this.token = t
        api.defaults.headers.common.Authorization = `Bearer ${t}`
      } else {
        this.token = null
        delete api.defaults.headers.common.Authorization
      }
    },

    async fetchUser() {
      if (!this.token) return null

      this.loading = true
      this.error = null
      try {
        const { data } = await api.get('user')
        this.user = data
        return data
      } catch (e) {
        if (e?.response?.status === 401) {
          this.user = null
          this.token = null
          localStorage.removeItem('token')
          sessionStorage.removeItem('token')
          delete api.defaults.headers.common.Authorization
        } else {
          this.error = e.response?.data?.message || e.message || 'Failed to fetch user'
        }
        return null
      } finally {
        this.loading = false
      }
    },

    async register(form) {
      this.loading = true; this.error = null
      try {
        const { token, user } = await authApi.register(form)
        this.token = token; this.user = user
        localStorage.setItem('token', token)
        api.defaults.headers.common.Authorization = `Bearer ${token}`
        await this.mergeGuestCartAfterLogin()
      } catch (e) {
        this.error = e.response?.data?.message || 'Registration failed'
        throw e
      } finally {
        this.loading = false
      }
    },

 async login(form, remember = true) {
  this.loading = true; this.error = null
  try {
    const { token, user } = await authApi.login(form)
    this.token = token
    this.user  = user

    if (remember) {
      localStorage.setItem('token', token)
      sessionStorage.removeItem('token')
    } else {
      sessionStorage.setItem('token', token)
      localStorage.removeItem('token')
    }

    api.defaults.headers.common.Authorization = `Bearer ${token}`
    await this.mergeGuestCartAfterLogin()
  } catch (e) {
    this.error = e?.response?.data?.message || 'Login failed'
    throw e
  } finally {
    this.loading = false
  }
}
,

async logout({ localOnly = false } = {}) {
  try {
    if (this.token && !localOnly) await authApi.logout()
  } catch {}

  this.$patch({ token: null, user: null, loading: false, error: null })

  try { delete api.defaults.headers.common.Authorization } catch {}

  const keys = ['token', 'user', 'auth.token', 'auth.user', 'auth', 'pinia']
  for (const k of keys) {
    try { localStorage.removeItem(k) } catch {}
    try { sessionStorage.removeItem(k) } catch {}
  }

  if (typeof this.$reset === 'function') this.$reset()
}
,

    async mergeGuestCartAfterLogin() {
      try {
        if (!this.token || !this.user) return
        const items = guestCart.getItems()
        if (!items.length) return
        for (const it of items) {
          await api.post('/buyer/cart/items', {
            product_id: it.product_id,
            variant_id: it.variant_id ?? null,
            quantity: it.quantity || 1,
          })
        }
        guestCart.clear()
      } catch (e) {
        console.warn('Guest cart merge failed:', e?.response?.data || e.message)
      }
    },
  },
})
