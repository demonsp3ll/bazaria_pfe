<!-- src/admin/pages/products/AdminProductShow.vue -->
<template>
  <div class="max-w-7xl mx-auto p-6 space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-3xl font-bold text-gray-900">
          Product Details
          <span v-if="product" class="text-gray-500 font-normal">#{{ product.id }}</span>
        </h1>
        <p v-if="product" class="text-gray-600 mt-1">{{ product.name }}</p>
      </div>
      <div class="flex items-center gap-3">
        <RouterLink
          :to="{ name: 'admin.products.moderate', params: { id: product?.id } }"
          v-if="product"
          class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 transition-colors"
        >
          Full Moderation
        </RouterLink>
        <RouterLink
          :to="{ name: 'admin.products' }"
          class="bg-gray-200 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-300 transition-colors"
        >
          Back to Search
        </RouterLink>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="flex items-center justify-center py-12">
      <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
      <span class="ml-3 text-gray-600">Loading product details...</span>
    </div>

    <!-- Error State -->
    <div v-if="error && !loading" class="bg-red-50 border border-red-200 rounded-lg p-4">
      <div class="flex">
        <div class="flex-shrink-0">
          <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
          </svg>
        </div>
        <div class="ml-3">
          <h3 class="text-sm font-medium text-red-800">Error loading product</h3>
          <p class="mt-2 text-sm text-red-700">{{ error }}</p>
        </div>
      </div>
    </div>

    <!-- Product Content -->
    <div v-if="product && !loading" class="space-y-6">
      <!-- Quick Actions & Status -->
      <div class="bg-white rounded-lg shadow border p-6">
        <div class="flex items-center justify-between mb-4">
          <h2 class="text-xl font-semibold text-gray-900">Quick Actions</h2>
          <div class="flex items-center gap-2">
            <span class="text-sm text-gray-500">Current Status:</span>
            <span
              class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
              :class="getStatusClass(product.status)"
            >
              {{ product.status }}
            </span>
          </div>
        </div>

        <!-- Status Change Form -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div class="md:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-2">Change Status</label>
            <select
              v-model="newStatus"
              class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
              <option value="">Select new status...</option>
              <option value="draft">Draft</option>
              <option value="pending">Pending</option>
              <option value="active">Active (Approved)</option>
              <option value="rejected">Rejected</option>
              <option value="suspended">Suspended</option>
            </select>
            <textarea
              v-model="moderationNote"
              rows="3"
              class="w-full mt-2 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
              placeholder="Optional note to vendor about this status change..."
            ></textarea>
          </div>
          <div class="flex flex-col justify-end">
            <button
              @click="updateStatus"
              :disabled="!newStatus || updating"
              class="w-full bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center"
            >
              <svg v-if="updating" class="animate-spin -ml-1 mr-3 h-4 w-4" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
              </svg>
              Update Status
            </button>

            <!-- Success/Error Messages -->
            <div v-if="updateMessage" class="mt-2 text-sm text-green-600">{{ updateMessage }}</div>
            <div v-if="updateError" class="mt-2 text-sm text-red-600">{{ updateError }}</div>
          </div>
        </div>
      </div>

      <!-- Product Overview Grid -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Product Info -->
        <div class="lg:col-span-2 space-y-6">
          <!-- Basic Information -->
          <div class="bg-white rounded-lg shadow border p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Product Information</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700">Product Name</label>
                <p class="mt-1 text-sm text-gray-900">{{ product.name }}</p>
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700">Slug</label>
                <p class="mt-1 text-sm text-gray-500 font-mono">{{ product.slug }}</p>
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700">Category</label>
                <p class="mt-1 text-sm text-gray-900">{{ product.category_name || '—' }}</p>
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700">Price</label>
                <p class="mt-1 text-sm font-semibold text-gray-900">{{ priceDisplay }}</p>
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700">Featured</label>
                <span
                  class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium mt-1"
                  :class="product.is_featured ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600'"
                >
                  {{ product.is_featured ? 'Yes' : 'No' }}
                </span>
              </div>
            </div>

            <!-- Description -->
            <div v-if="product.description" class="mt-4">
              <label class="block text-sm font-medium text-gray-700">Description</label>
              <div class="mt-1 p-3 bg-gray-50 rounded-md">
                <p class="text-sm text-gray-900 whitespace-pre-wrap">{{ product.description }}</p>
              </div>
            </div>
          </div>

          <!-- Images -->
          <div class="bg-white rounded-lg shadow border p-6">
            <div class="flex items-center justify-between mb-4">
              <h3 class="text-lg font-semibold text-gray-900">Product Images</h3>
              <span class="text-xs text-gray-500" v-if="normalizedImages.length">{{ normalizedImages.length }} image(s)</span>
            </div>

            <div v-if="normalizedImages.length" class="grid grid-cols-2 md:grid-cols-4 gap-4">
              <div v-for="(img, index) in normalizedImages" :key="img.id || index" class="relative">
                <img
                  :src="img.url"
                  :alt="`Product image ${index + 1}`"
                  class="w-full h-32 object-cover rounded-lg border"
                  @error="onImgError"
                  loading="lazy"
                  decoding="async"
                />
                <div class="absolute top-2 right-2 bg-black bg-opacity-50 text-white text-xs px-2 py-1 rounded">
                  {{ index + 1 }}
                </div>
              </div>
            </div>

            <div v-else class="text-sm text-gray-600">
              No images found for this product.
            </div>
          </div>

          <!-- Variants -->
          <div v-if="Number(product.variants_count) > 0 || variants.length > 0" class="bg-white rounded-lg shadow border p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
              Variants <span class="text-gray-500 font-normal">({{ product.variants_count || variants.length }})</span>
            </h3>
            <div v-if="variants.length > 0" class="overflow-x-auto">
              <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                  <tr>
                    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">SKU</th>
                    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Name</th>
                    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Price</th>
                    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Stock</th>
                    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Status</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                  <tr v-for="variant in variants" :key="variant.id">
                    <td class="px-4 py-2 text-sm font-mono text-gray-900">{{ variant.sku || '—' }}</td>
                    <td class="px-4 py-2 text-sm text-gray-900">{{ variant.name || '—' }}</td>
                    <td class="px-4 py-2 text-sm text-gray-900">{{ formatPrice(variant.price, product.currency) }}</td>
                    <td class="px-4 py-2 text-sm text-gray-900">{{ variant.stock_quantity ?? '—' }}</td>
                    <td class="px-4 py-2">
                      <span
                        class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium"
                        :class="variant.is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600'"
                      >
                        {{ variant.is_active ? 'Active' : 'Inactive' }}
                      </span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
            <button
              v-else
              @click="loadVariants"
              :disabled="loadingVariants"
              class="text-blue-600 hover:text-blue-800 text-sm"
            >
              {{ loadingVariants ? 'Loading…' : 'Load variants…' }}
            </button>
          </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
          <!-- Vendor Information -->
          <div class="bg-white rounded-lg shadow border p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Vendor</h3>
            <div class="space-y-3">
              <div>
                <label class="block text-sm font-medium text-gray-700">Name</label>
                <p class="mt-1 text-sm text-gray-900">{{ product.vendor_name || product.shop_name || '—' }}</p>
              </div>
              <div v-if="product.shop_name">
                <label class="block text-sm font-medium text-gray-700">Shop</label>
                <p class="mt-1 text-sm text-gray-900">{{ product.shop_name }}</p>
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700">Vendor ID</label>
                <p class="mt-1 text-sm text-gray-500 font-mono">#{{ product.vendor_id }}</p>
              </div>
            </div>
          </div>

          <!-- Analytics -->
          <div class="bg-white rounded-lg shadow border p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Analytics</h3>
            <div class="space-y-4">
              <div class="flex justify-between items-center">
                <span class="text-sm text-gray-600">Views</span>
                <span class="text-sm font-semibold text-gray-900">{{ product.views_count || 0 }}</span>
              </div>
              <div class="flex justify-between items-center">
                <span class="text-sm text-gray-600">Orders</span>
                <span class="text-sm font-semibold text-gray-900">{{ product.orders_count || 0 }}</span>
              </div>
              <div class="flex justify-between items-center">
                <span class="text-sm text-gray-600">Revenue</span>
                <span class="text-sm font-semibold text-gray-900">{{ formatPrice(product.total_revenue || 0, product.currency) }}</span>
              </div>
              <div class="flex justify-between items-center">
                <span class="text-sm text-gray-600">Rating</span>
                <span class="text-sm font-semibold text-gray-900">
                  {{ product.average_rating ? Number(product.average_rating).toFixed(1) + '/5' : '—' }}
                </span>
              </div>
            </div>
          </div>

          <!-- Metadata -->
          <div class="bg-white rounded-lg shadow border p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Metadata</h3>
            <div class="space-y-3 text-sm">
              <div class="flex justify-between">
                <span class="text-gray-600">Created</span>
                <span class="text-gray-900">{{ formatDate(product.created_at) }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-gray-600">Updated</span>
                <span class="text-gray-900">{{ formatDate(product.updated_at) }}</span>
              </div>
              <div v-if="product.published_at" class="flex justify-between">
                <span class="text-gray-600">Published</span>
                <span class="text-gray-900">{{ formatDate(product.published_at) }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import api from '@/lib/api'
import { assetUrl } from '@/lib/products'

const PLACEHOLDER = '/placeholder.svg'

export default {
  name: 'AdminProductShow',
  data() {
    return {
      product: null,
      variants: [],
      loading: false,
      loadingVariants: false,
      updating: false,
      newStatus: '',
      moderationNote: '',
      updateMessage: '',
      updateError: '',
      error: null
    }
  },
  computed: {

    priceDisplay() {
      const currency = this.product?.currency || 'MAD'
      const active = (this.variants || []).filter(v => v && v.is_active)
      const nums = active.map(v => Number(v.price)).filter(n => Number.isFinite(n))
      if (!nums.length) return '—'
      const min = Math.min(...nums)
      const max = Math.max(...nums)
      if (min === max) return this.formatPrice(min, currency)
      return `${this.formatPrice(min, currency)} – ${this.formatPrice(max, currency)}`
    },
    productId() {
      return Number(this.$route.params.id)
    },

    normalizedImages() {
      const raw = Array.isArray(this.product?.images) ? this.product.images : []
      const toUrl = (im) => {
        if (!im) return null
        if (typeof im === 'string') return { id: im, url: im }

        const url =
          im.image_url ||
          im.url ||
          (im.image_path ? assetUrl(im.image_path) : null) ||
          (im.path ? assetUrl(im.path) : null) ||
          (im.image ? assetUrl(im.image) : null)
        return url ? { id: im.id || url, url } : null
      }
      return raw.map(toUrl).filter(Boolean)
    }
  },
  methods: {
    async loadProduct() {
  this.loading = true
  this.error = null
  try {
    const { data } = await api.get(`/admin/products/${this.productId}`)


    const imgRaw =
      (Array.isArray(data.images) ? data.images : null) ??
      (Array.isArray(data.product_images) ? data.product_images : []) ??
      []

    const variantsRaw = Array.isArray(data.variants) ? data.variants : []


    const vu = data.vendor?.user
    const vendorFull = [vu?.first_name, vu?.last_name].filter(Boolean).join(' ').trim()
    const vendorName = vendorFull || vu?.email || null

    this.product = {
      ...data,

      category_name: data.category?.name ?? data.category_name ?? '—',
      images: imgRaw,
      variants_count: Number(data.variants_count ?? variantsRaw.length),


      vendor_name: vendorName,
      shop_name: data.vendor?.shop_name ?? null,
      vendor_user_id: data.vendor?.user?.id ?? null,
    }

    this.variants = variantsRaw


    if (!this.product.images.length) {
      try {
        const r = await api.get(`/products/${this.productId}/images`)
        const arr = Array.isArray(r.data) ? r.data : (r.data?.data || [])
        this.product.images = arr
      } catch { /* ignore */ }
    }

    this.newStatus = data.status
  } catch (err) {
    console.error('Failed to load product:', err)
    this.error = err?.response?.data?.message || 'Failed to load product details'
  } finally {
    this.loading = false
  }
}
,

    async loadVariants() {
      if (!this.product) return
      this.loadingVariants = true
      try {
        const { data } = await api.get(`/products/${this.product.id}/variants`)
        this.variants = Array.isArray(data) ? data : (data?.data || [])
      } catch (err) {
        console.error('Failed to load variants:', err)
      } finally {
        this.loadingVariants = false
      }
    },

    async updateStatus() {
      if (!this.newStatus || this.updating) return

      const confirmed = window.confirm(
        `Change product status to "${this.newStatus}"?` +
        (this.moderationNote ? `\n\nNote: ${this.moderationNote}` : '')
      )
      if (!confirmed) return

      this.updating = true
      this.updateMessage = ''
      this.updateError = ''

      try {
        const payload = {
          status: this.newStatus,
          note: this.moderationNote || null
        }

        const { data } = await api.patch(`/admin/products/${this.productId}/moderate`, payload)

        this.product.status = this.newStatus
        this.updateMessage = data?.message || 'Status updated successfully'
        this.moderationNote = ''

        setTimeout(() => { this.updateMessage = '' }, 3000)
      } catch (err) {
        console.error('Failed to update status:', err)
        this.updateError = err?.response?.data?.message || 'Failed to update status'
      } finally {
        this.updating = false
      }
    },

    onImgError(e) {
      if (e?.target && e.target.src !== location.origin + PLACEHOLDER) {
        e.target.src = PLACEHOLDER
      }
    },

    getStatusClass(status) {
      const s = (status || '').toLowerCase()
      if (s === 'active') return 'bg-green-100 text-green-800'
      if (s === 'pending') return 'bg-yellow-100 text-yellow-800'
      if (s === 'rejected' || s === 'suspended') return 'bg-red-100 text-red-800'
      return 'bg-gray-100 text-gray-700'
    },

    formatPrice(price, currency = 'MAD') {
      if (price === null || price === undefined || price === '') return '—'
      const num = Number(price)
      if (!Number.isFinite(num)) return String(price)
      try {
        return new Intl.NumberFormat(undefined, {
          style: 'currency',
          currency,
          maximumFractionDigits: 2
        }).format(num)
      } catch {
        return `${num.toFixed(2)} ${currency}`
      }
    },

    formatDate(dateString) {
      if (!dateString) return '—'
      try {
        const date = new Date(dateString)
        if (Number.isNaN(date.getTime())) return dateString
        return date.toLocaleString()
      } catch {
        return dateString
      }
    }
  },

  mounted() {
    this.loadProduct()
  }
}
</script>
