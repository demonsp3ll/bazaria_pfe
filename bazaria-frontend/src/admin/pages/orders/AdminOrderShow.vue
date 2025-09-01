<template>
  <div class="p-6 bg-white rounded-lg shadow-sm">
    <!-- Header -->
    <div class="flex items-start justify-between">
      <div>
        <h2 class="text-2xl font-bold text-gray-900">
          Order #{{ order?.id }} <span v-if="order?.order_number" class="text-gray-500 font-normal">• {{ order.order_number }}</span>
        </h2>
        <p class="text-gray-600">Placed {{ fmtDateTime(order?.created_at) }}</p>
      </div>
      <div class="flex items-center gap-2">
        <span class="px-2 py-1 rounded text-xs" :class="badgeClass(order?.status)">{{ order?.status || '—' }}</span>
        <span class="px-2 py-1 rounded text-xs" :class="badgeClass(order?.payment?.status)">{{ order?.payment?.status || '—' }}</span>
        <button class="px-3 py-1.5 border rounded hover:bg-gray-50" @click="reload" :disabled="loading">Refresh</button>
      </div>
    </div>

    <!-- Loading / Error -->
    <div v-if="loading" class="mt-6 text-gray-600">Loading…</div>
    <div v-else-if="error" class="mt-6 p-3 rounded border border-red-200 bg-red-50 text-red-700 text-sm">
      {{ error }}
    </div>

    <div v-else-if="order" class="mt-6 space-y-6">
      <!-- Top stats -->
      <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
        <div class="bg-blue-50 p-4 rounded-lg">
          <div class="text-2xl font-bold text-blue-600">{{ currency(order.total_amount) }}</div>
          <div class="text-sm text-blue-800">Total</div>
        </div>
        <div class="bg-green-50 p-4 rounded-lg">
          <div class="text-2xl font-bold text-green-600">{{ currency(order.paid_amount ?? (order.payment?.amount || 0)) }}</div>
          <div class="text-sm text-green-800">Paid</div>
        </div>
        <div class="bg-yellow-50 p-4 rounded-lg">
          <div class="text-2xl font-bold text-yellow-600">{{ itemsCount }}</div>
          <div class="text-sm text-yellow-800">Items</div>
        </div>
        <div class="bg-gray-50 p-4 rounded-lg">
          <div class="text-2xl font-bold text-gray-600">{{ order.currency || '—' }}</div>
          <div class="text-sm text-gray-800">Currency</div>
        </div>
        <div class="bg-purple-50 p-4 rounded-lg">
          <div class="text-2xl font-bold text-purple-600">{{ orderStatusPretty }}</div>
          <div class="text-sm text-purple-800">Status</div>
        </div>
      </div>

      <!-- Two-column layout -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left: items -->
        <div class="lg:col-span-2 space-y-6">
          <!-- Items table -->
          <div class="border rounded">
            <div class="p-3 border-b font-semibold">Items</div>
            <div class="overflow-x-auto">
              <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-gray-600">
                  <tr class="text-left">
                    <th class="px-3 py-2">Product</th>
                    <th class="px-3 py-2">Variant</th>
                    <th class="px-3 py-2">Qty</th>
                    <th class="px-3 py-2">Unit</th>
                    <th class="px-3 py-2">Total</th>
                    <th class="px-3 py-2 text-right">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="it in items" :key="it.id" class="border-t">
                    <td class="px-3 py-2">
                      <div class="font-medium text-gray-900">{{ it.product?.name || '—' }}</div>
                      <div class="text-xs text-gray-500">#{{ it.product_id }}</div>
                    </td>
                    <td class="px-3 py-2">
                      <div>{{ it.variant_name || '—' }}</div>
                      <div v-if="it.variant_sku" class="text-xs text-gray-500 font-mono">{{ it.variant_sku }}</div>
                    </td>
                    <td class="px-3 py-2">{{ it.quantity }}</td>
                    <td class="px-3 py-2">{{ currency(it.unit_price) }}</td>
                    <td class="px-3 py-2">{{ currency(it.total_price) }}</td>
                    <td class="px-3 py-2 text-right space-x-2 whitespace-nowrap">
                      <button class="px-2 py-1 border rounded hover:bg-gray-50" @click="openProduct(it.product_id, 'panel')" :disabled="!it.product_id">View (panel)</button>
                      <button class="px-2 py-1 border rounded hover:bg-gray-50" @click="openProduct(it.product_id, 'page')"  :disabled="!it.product_id">Open page</button>
                    </td>
                  </tr>
                  <tr v-if="!items.length">
                    <td colspan="6" class="px-3 py-3 text-gray-600">No items.</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Seller splits (optional if present) -->
          <div v-if="sellerOrders.length" class="border rounded">
            <div class="p-3 border-b font-semibold">Vendors</div>
            <div class="overflow-x-auto">
              <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-gray-600">
                  <tr class="text-left">
                    <th class="px-3 py-2">Shop</th>
                    <th class="px-3 py-2">Vendor ID</th>
                    <th class="px-3 py-2">Subtotal</th>
                    <th class="px-3 py-2">Commission</th>
                    <th class="px-3 py-2">Payout</th>
                    <th class="px-3 py-2 text-right">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="so in sellerOrders" :key="so.id" class="border-t">
                    <td class="px-3 py-2">{{ so.vendor?.shop_name || so.vendor_name || '—' }}</td>
                    <td class="px-3 py-2">#{{ so.vendor_id ?? so.vendor?.id ?? '—' }}</td>
                    <td class="px-3 py-2">{{ currency(so.subtotal_amount ?? so.subtotal) }}</td>
                    <td class="px-3 py-2">{{ currency(so.commission_amount ?? 0) }}</td>
                    <td class="px-3 py-2">{{ currency(so.payout_amount ?? 0) }}</td>
                    <td class="px-3 py-2 text-right">
                      <button class="px-2 py-1 border rounded hover:bg-gray-50" @click="openVendor(so.vendor_id || so.vendor?.id)" :disabled="!(so.vendor_id || so.vendor?.id)">Open vendor</button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Right: Buyer & Payment -->
        <div class="space-y-6">
          <!-- Buyer -->
          <div class="border rounded">
            <div class="p-3 border-b font-semibold">Buyer</div>
            <div class="p-3 text-sm">
              <div class="font-medium text-gray-900">
                {{ buyerName || '—' }}
              </div>
              <div class="text-gray-600">{{ order.user?.email || '—' }}</div>
              <div class="mt-2">
                <button class="px-2 py-1 border rounded hover:bg-gray-50" @click="openUser(order.user?.id)" :disabled="!order.user?.id">
                  Open user
                </button>
              </div>
            </div>
          </div>

          <!-- Payment -->
          <div class="border rounded">
            <div class="p-3 border-b font-semibold">Payment</div>
            <div class="p-3 text-sm space-y-1">
              <div class="flex justify-between"><span class="text-gray-600">Status</span><span class="font-medium">{{ order.payment?.status || '—' }}</span></div>
              <div class="flex justify-between"><span class="text-gray-600">Method</span><span class="font-medium">{{ order.payment?.method || '—' }}</span></div>
              <div class="flex justify-between"><span class="text-gray-600">Amount</span><span class="font-medium">{{ currency(order.payment?.amount || 0) }}</span></div>
              <div class="flex justify-between"><span class="text-gray-600">Created</span><span class="font-medium">{{ fmtDateTime(order.payment?.created_at) }}</span></div>
              <div class="flex justify-between" v-if="order.payment?.transaction_id"><span class="text-gray-600">Txn</span><span class="font-mono">{{ order.payment.transaction_id }}</span></div>
            </div>
          </div>

          <!-- Meta -->
          <div class="border rounded">
            <div class="p-3 border-b font-semibold">Meta</div>
            <div class="p-3 text-sm space-y-1">
              <div class="flex justify-between"><span class="text-gray-600">Order Status</span><span class="font-medium">{{ order.status || '—' }}</span></div>
              <div class="flex justify-between"><span class="text-gray-600">Created</span><span class="font-medium">{{ fmtDateTime(order.created_at) }}</span></div>
              <div class="flex justify-between"><span class="text-gray-600">Updated</span><span class="font-medium">{{ fmtDateTime(order.updated_at) }}</span></div>
            </div>
          </div>
        </div>
      </div> <!-- /grid -->
    </div>
  </div>
</template>

<script>
import api from '@/lib/api'

export default {
  name: 'AdminOrderShow',
  props: { id: { type: [String, Number], required: true } },
  data() {
    return {
      loading: false,
      error: null,
      order: null,
    }
  },
  computed: {
    items() {
      return Array.isArray(this.order?.items) ? this.order.items : []
    },
    itemsCount() { return this.items.reduce((n, it) => n + Number(it.quantity || 0), 0) },
    sellerOrders() {
      return Array.isArray(this.order?.sellerOrders) ? this.order.sellerOrders
           : Array.isArray(this.order?.seller_orders) ? this.order.seller_orders
           : []
    },
    buyerName() {
      const u = this.order?.user || {}
      const full = [u.first_name, u.last_name].filter(Boolean).join(' ').trim()
      return full || u.email || null
    },
    orderStatusPretty() {
      return (this.order?.status || '—').replace(/_/g, ' ')
    }
  },
  methods: {
    async fetchOrder() {
      this.loading = true
      this.error = null
      try {
        const { data } = await api.get(`/admin/orders/${encodeURIComponent(this.id)}`)
        this.order = {
          ...data,
          total_amount: Number(data.total_amount ?? data.total ?? 0),
          currency: data.currency || 'MAD',
        }
      } catch (e) {
        this.error = e?.response?.data?.message || e.message || 'Failed to load order'
      } finally {
        this.loading = false
      }
    },
    reload(){ this.fetchOrder() },
    fmtDateTime(s){ if(!s) return '—'; const d = new Date(s); return isNaN(d) ? String(s) : d.toLocaleString() },
    currency(n){
      const amount = Number(n||0)
      try {
        return new Intl.NumberFormat(undefined, { style: 'currency', currency: this.order?.currency || 'MAD', maximumFractionDigits: 2 }).format(amount)
      } catch { return `${amount.toFixed(2)} ${(this.order?.currency || 'MAD')}` }
    },
    badgeClass(s){
      const val = String(s||'').toLowerCase()
      if (['paid','delivered','completed','shipped'].includes(val)) return 'bg-green-100 text-green-800'
      if (['pending','processing'].includes(val)) return 'bg-yellow-100 text-yellow-800'
      if (['canceled','refunded','failed','rejected','suspended'].includes(val)) return 'bg-red-100 text-red-800'
      return 'bg-gray-100 text-gray-700'
    },

    openProduct(id, mode='panel'){
      if(!id) return
      const base = `${window.location.origin}/admin/products`
      const url  = mode==='panel' ? `${base}?show=${encodeURIComponent(id)}` : `${base}/${encodeURIComponent(id)}`
      window.open(url, '_blank')
    },
    openUser(id){
      if(!id) return
      const url = `${window.location.origin}/admin/users/${encodeURIComponent(id)}`
      window.open(url, '_blank')
    },
    openVendor(id){
      if(!id) return
      const url = `${window.location.origin}/admin/vendors/${encodeURIComponent(id)}`
      window.open(url, '_blank')
    },
  },
  mounted(){ this.fetchOrder() }
}
</script>
