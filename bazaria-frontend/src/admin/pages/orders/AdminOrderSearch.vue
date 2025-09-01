<template>
  <div class="p-6 bg-white rounded-lg shadow-sm">
    <div class="mb-6">
      <h2 class="text-2xl font-bold text-gray-900 mb-2">Orders Management</h2>
      <p class="text-gray-600">Search and manage all platform orders and disputes</p>
    </div>

    <div v-if="error" class="mb-4 p-3 rounded border border-red-200 bg-red-50 text-red-700 text-sm">
      {{ error }}
    </div>
    <div v-if="success" class="mb-4 p-3 rounded border border-green-200 bg-green-50 text-green-700 text-sm">
      {{ success }}
    </div>

    <!-- Filters -->
    <div class="bg-gray-50 p-4 rounded-lg mb-6">
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Search Orders</label>
          <input
            v-model.trim="filters.search"
            type="text"
            placeholder="Order number, customer email…"
            @keyup.enter="onSearchClick"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
          <select
            v-model="filters.status"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          >
            <option value="">All Statuses</option>
            <option value="pending">Pending</option>
            <option value="processing">Processing</option>
            <option value="shipped">Shipped</option>
            <option value="delivered">Delivered</option>
            <option value="canceled">Canceled</option>
            <option value="completed">Completed</option>
            <option value="refunded">Refunded</option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Payment Status</label>
          <select
            v-model="filters.payment_status"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          >
            <option value="">All Payment</option>
            <option value="unpaid">Unpaid</option>
            <option value="pending">Pending</option>
            <option value="paid">Paid</option>
            <option value="failed">Failed</option>
            <option value="refunded">Refunded</option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Dispute Status</label>
          <select
            v-model="filters.dispute_status"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          >
            <option value="">No Filter</option>
            <option value="none">No Disputes</option>
            <option value="open">Open Disputes</option>
            <option value="investigating">Investigating</option>
            <option value="resolved">Resolved</option>
          </select>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Vendor</label>
          <input
            v-model.trim="filters.vendor_name"
            type="text"
            placeholder="Shop name…"
            @keyup.enter="onSearchClick"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Min Amount</label>
          <input
            v-model.number="filters.min_amount"
            type="number"
            placeholder="0"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Max Amount</label>
          <input
            v-model.number="filters.max_amount"
            type="number"
            placeholder="10000"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Order Date (from)</label>
          <input
            v-model="filters.date_from"
            type="date"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Sort By</label>
          <select
            v-model="filters.sortBy"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          >
            <option value="created_desc">Newest First</option>
            <option value="created_asc">Oldest First</option>
            <option value="amount_desc">Highest Amount</option>
            <option value="amount_asc">Lowest Amount</option>
            <option value="status">Status</option>
          </select>
        </div>
      </div>

      <div class="flex flex-wrap gap-3 items-center">
        <button @click="onSearchClick" :disabled="loading" class="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700 disabled:opacity-50">
          {{ loading ? 'Searching…' : 'Search Orders' }}
        </button>
        <button @click="clearFilters" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-300">
          Clear Filters
        </button>
        <button @click="exportResults" :disabled="!hasResults" class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700 disabled:opacity-50">
          Export Results
        </button>

        <div class="ml-auto flex items-center gap-2">
          <label class="text-sm text-gray-600">Per page</label>
          <select v-model.number="perPage" class="px-2 py-1 border border-gray-300 rounded-md">
            <option :value="10">10</option>
            <option :value="20">20</option>
            <option :value="50">50</option>
            <option :value="100">100</option>
          </select>
        </div>
      </div>
    </div>

    <!-- Quick Stats -->
    <div v-if="hasResults" class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
      <div class="bg-blue-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-blue-600">{{ summary.total }}</div>
        <div class="text-sm text-blue-800">Total Orders</div>
      </div>
      <div class="bg-green-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-green-600">{{ summary.paid }}</div>
        <div class="text-sm text-green-800">Paid</div>
      </div>
      <div class="bg-yellow-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-yellow-600">{{ summary.pending }}</div>
        <div class="text-sm text-yellow-800">Pending</div>
      </div>
      <div class="bg-red-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-red-600">{{ summary.disputes }}</div>
        <div class="text-sm text-red-800">Disputes</div>
      </div>
      <div class="bg-gray-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-gray-600">{{ summary.canceled }}</div>
        <div class="text-sm text-gray-800">Canceled</div>
      </div>
    </div>

    <!-- Results Table -->
    <div v-if="rows.length" class="bg-white rounded-lg border overflow-x-auto">
      <div class="p-4 border-b flex items-center justify-between">
        <h3 class="text-lg font-medium text-gray-900">Results ({{ pagination.total }})</h3>
        <div class="text-sm text-gray-500">Page {{ pagination.current_page }} of {{ pagination.last_page }}</div>
      </div>

      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">ID</th>
            <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Order #</th>
            <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Customer</th>
            <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Status</th>
            <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Payment</th>
            <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Total</th>
            <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Created</th>
            <th class="px-4 py-2 text-right text-xs font-semibold text-gray-600 uppercase">Actions</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-100">
          <tr v-for="o in rows" :key="o.id" class="hover:bg-gray-50">
            <td class="px-4 py-2 text-sm text-gray-700">{{ o.id }}</td>
            <td class="px-4 py-2 text-sm font-medium text-gray-900">{{ o.order_number || '—' }}</td>
            <td class="px-4 py-2">
              <div class="text-sm text-gray-900">{{ o.customer_name || '—' }}</div>
              <div class="text-xs text-gray-500">{{ o.customer_email || '—' }}</div>
            </td>
            <td class="px-4 py-2">
              <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium" :class="statusClass(o.status)">
                {{ o.status || '—' }}
              </span>
            </td>
            <td class="px-4 py-2">
              <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium" :class="payStatusClass(o.payment_status)">
                {{ o.payment_status || '—' }}
              </span>
            </td>
            <td class="px-4 py-2 text-sm text-gray-700">{{ formatMoney(o.total_amount, o.currency) }}</td>
            <td class="px-4 py-2 text-sm text-gray-700">{{ fmtDateTime(o.created_at) }}</td>
            <td class="px-4 py-2 text-right">
              <button class="px-3 py-1.5 text-sm rounded border hover:bg-gray-50" @click="openView(o)">
                View
              </button>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Pagination -->
      <div class="p-4 border-t flex items-center justify-between">
        <button class="px-3 py-1.5 border rounded-md text-sm" :disabled="pagination.current_page<=1 || loading" @click="go(pagination.current_page-1)">
          ‹ Prev
        </button>
        <div class="text-sm text-gray-600">
          Page {{ pagination.current_page }} / {{ pagination.last_page }}
        </div>
        <button class="px-3 py-1.5 border rounded-md text-sm" :disabled="pagination.current_page>=pagination.last_page || loading" @click="go(pagination.current_page+1)">
          Next ›
        </button>
      </div>
    </div>

    <!-- Empty -->
    <div v-if="hasSearched && !loading && rows.length===0" class="text-gray-600 py-12 text-center">
      No orders match your filters.
    </div>

    <!-- View modal -->
    <div v-if="view.open" class="fixed inset-0 bg-black/40 flex items-center justify-center z-50">
      <div class="bg-white rounded-lg shadow-xl w-full max-w-3xl p-5">
        <div class="flex items-center justify-between mb-3">
          <h3 class="text-lg font-semibold">Order #{{ view.data?.order_number || view.data?.id }}</h3>
          <button @click="closeView" class="text-gray-500 hover:text-gray-700">✕</button>
        </div>

        <div v-if="view.loading" class="text-gray-600 py-6">Loading…</div>
        <div v-else-if="view.error" class="text-red-600 text-sm py-2">{{ view.error }}</div>
        <div v-else-if="view.data" class="space-y-4">
          <div class="grid grid-cols-2 gap-4">
            <div><span class="text-xs text-gray-500">Status</span><div class="font-medium">{{ view.data.status }}</div></div>
            <div><span class="text-xs text-gray-500">Payment</span><div class="font-medium">{{ view.data.payment_status || view.data.payment?.status || '—' }}</div></div>
            <div><span class="text-xs text-gray-500">Total</span><div class="font-medium">{{ formatMoney(view.data.total_amount, view.data.currency) }}</div></div>
            <div><span class="text-xs text-gray-500">Created</span><div class="font-medium">{{ fmtDateTime(view.data.created_at) }}</div></div>
          </div>

          <div class="border-t pt-3">
            <div class="text-sm text-gray-500">Customer</div>
            <div class="text-sm">
              {{ view.data.user?.first_name }} {{ view.data.user?.last_name }} — {{ view.data.user?.email }}
            </div>
          </div>

          <!-- Replaced items block with wired buttons -->
          <div class="border-t pt-3">
            <div class="text-sm text-gray-500 mb-1">Items</div>
            <ul class="text-sm space-y-2">
              <li
                v-for="it in (view.data.items || [])"
                :key="it.id"
                class="flex items-start justify-between gap-3 border rounded px-3 py-2"
              >
                <div class="min-w-0">
                  <div class="font-medium text-gray-900 truncate">
                    {{ it.product?.name || 'Product' }}
                  </div>
                  <div class="text-gray-600">
                    Qty: {{ it.quantity }} ·
                    {{ formatMoney(it.total ?? it.unit_price, view.data.currency) }}
                  </div>
                </div>

                <div class="shrink-0 flex items-center gap-2">
                  <button
                    class="px-2 py-1 text-xs border rounded hover:bg-gray-50"
                    @click="openProduct((it.product_id ?? it.product?.id), 'panel')"
                    :disabled="!(it.product_id ?? it.product?.id)"
                    title="Open products page with slide-over panel"
                  >
                    View (panel)
                  </button>
                  <button
                    class="px-2 py-1 text-xs border rounded hover:bg-gray-50"
                    @click="openProduct((it.product_id ?? it.product?.id), 'page')"
                    :disabled="!(it.product_id ?? it.product?.id)"
                    title="Open full product page"
                  >
                    Open page
                  </button>
                </div>
              </li>
            </ul>
          </div>

          <div class="border-t pt-3 flex justify-end">
            <button class="px-3 py-2 border rounded" @click="closeView">Close</button>
          </div>
        </div>
      </div>
    </div>

  </div>
</template>

<script>
import api from '@/lib/api'

export default {
  name: 'AdminOrdersSearch',
  data() {
    return {
      loading: false,
      hasSearched: false,
      error: '',
      success: '',
      rows: [],
      perPage: 20,
      pagination: { current_page: 1, last_page: 1, total: 0, per_page: 20 },
      filters: {
        search: '',
        status: '',
        payment_status: '',
        dispute_status: '',
        vendor_name: '',
        min_amount: '',
        max_amount: '',
        date_from: '',
        sortBy: 'created_desc'
      },
      summary: { total: 0, paid: 0, pending: 0, disputes: 0, canceled: 0 },
      view: { open: false, loading: false, error: '', data: null }
    }
  },
  computed: {
    hasResults() { return this.pagination.total > 0 }
  },
  watch: {
    perPage() {
      this.pagination.per_page = this.perPage
      this.searchOrders(1)
    }
  },
  methods: {
    fmtDateTime(s){ return s ? new Date(s).toLocaleString() : '' },
    formatMoney(n, c = 'MAD') {
      if (n === null || n === undefined || n === '') return '—'
      const x = Number(n)
      if (!Number.isFinite(x)) return String(n)
      try { return new Intl.NumberFormat(undefined, { style:'currency', currency:c }).format(x) }
      catch { return `${x.toFixed(2)} ${c}` }
    },
    openProduct(id, mode = 'panel') {
      if (!id) return
      const base = `${window.location.origin}/admin/products`
      const url = mode === 'panel'
        ? `${base}?show=${encodeURIComponent(id)}`
        : `${base}/${encodeURIComponent(id)}`
      window.open(url, '_blank')
    },
    statusClass(s){
      const v=(s||'').toLowerCase()
      if (['delivered','completed','shipped','processing'].includes(v)) return 'bg-green-100 text-green-800'
      if (v==='pending') return 'bg-yellow-100 text-yellow-800'
      if (['canceled','refunded','failed'].includes(v)) return 'bg-red-100 text-red-800'
      return 'bg-gray-100 text-gray-700'
    },
    payStatusClass(s){
      const v=(s||'').toLowerCase()
      if (v==='paid') return 'bg-green-100 text-green-800'
      if (v==='pending') return 'bg-yellow-100 text-yellow-800'
      if (['failed','refunded','unpaid'].includes(v)) return 'bg-red-100 text-red-800'
      return 'bg-gray-100 text-gray-700'
    },

    buildParams(page=1){
      const p = {
        page,
        per_page: this.pagination.per_page,
        sortBy: this.filters.sortBy || 'created_desc'
      }
      if (this.filters.search) p.search = this.filters.search
      if (this.filters.status) p.status = this.filters.status
      if (this.filters.payment_status) p.payment_status = this.filters.payment_status
      if (this.filters.dispute_status) p.dispute_status = this.filters.dispute_status
      if (this.filters.vendor_name) p.vendor_name = this.filters.vendor_name
      if (this.filters.min_amount !== '' && this.filters.min_amount !== null) p.min_amount = this.filters.min_amount
      if (this.filters.max_amount !== '' && this.filters.max_amount !== null) p.max_amount = this.filters.max_amount
      if (this.filters.date_from) p.date_from = this.filters.date_from
      return p
    },

    async searchOrders(page=1){
      this.loading = true
      this.error = ''
      this.hasSearched = true
      try {
        const { data } = await api.get('/admin/orders', { params: this.buildParams(page) })
        const items = Array.isArray(data?.data) ? data.data : []
        this.rows = items
        this.pagination = {
          current_page: data.current_page || 1,
          last_page: data.last_page || 1,
          per_page: data.per_page || this.pagination.per_page,
          total: data.total || 0
        }
        this.summary = data.summary || { total: 0, paid: 0, pending: 0, disputes: 0, canceled: 0 }
      } catch (e) {
        this.error = e?.response?.data?.message || e.message || 'Failed to load orders'
        this.rows = []
        this.pagination = { current_page: 1, last_page: 1, total: 0, per_page: this.perPage }
        this.summary = { total: 0, paid: 0, pending: 0, disputes: 0, canceled: 0 }
      } finally {
        this.loading = false
      }
    },

    onSearchClick(){ this.searchOrders(1) },
    go(p){ this.searchOrders(Math.max(1, Math.min(p, this.pagination.last_page))) },

    clearFilters(){
      this.filters = {
        search: '',
        status: '',
        payment_status: '',
        dispute_status: '',
        vendor_name: '',
        min_amount: '',
        max_amount: '',
        date_from: '',
        sortBy: 'created_desc'
      }
      this.rows = []
      this.pagination = { current_page: 1, last_page: 1, total: 0, per_page: this.perPage }
      this.summary = { total: 0, paid: 0, pending: 0, disputes: 0, canceled: 0 }
      this.error = ''
      this.success = ''
      this.hasSearched = false
    },

    exportResults(){
      const params = new URLSearchParams(this.buildParams(1))
      params.delete('page'); params.delete('per_page')
      window.open(`/api/admin/orders/export?${params.toString()}`, '_blank')
    },

    async openView(row){
      this.view.open = true
      this.view.loading = true
      this.view.error = ''
      this.view.data = null
      try {
        const { data } = await api.get(`/admin/orders/${row.id}`)
        const total = data.total_amount ?? data.total ?? null
        const currency = data.currency ?? (data.payment?.currency || 'MAD')
        this.view.data = { ...data, total_amount: total, currency }
      } catch (e) {
        this.view.error = e?.response?.data?.message || e.message || 'Failed to load order'
      } finally {
        this.view.loading = false
      }
    },
    closeView(){ this.view = { open:false, loading:false, error:'', data:null } }
  },
  mounted(){


  }
}
</script>
