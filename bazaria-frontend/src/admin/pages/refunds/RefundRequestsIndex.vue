<template>
  <div class="p-6 bg-white rounded-lg shadow-sm">
    <div class="mb-6">
      <h2 class="text-2xl font-bold text-gray-900 mb-2">Refund Requests</h2>
      <p class="text-gray-600">Search, review, and take action on buyer refund requests</p>
    </div>

    <!-- Filters -->
    <div class="bg-gray-50 p-4 rounded-lg mb-6">
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
          <input
            v-model="filters.search"
            type="text"
            placeholder="Refund ID, order #, buyer/vendor name…"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            @keyup.enter="searchRefunds(1)"
          />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
          <select
            v-model="filters.status"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          >
            <option value="">All statuses</option>
            <option value="pending">Pending</option>
            <option value="approved">Approved</option>
            <option value="rejected">Rejected</option>
            <option value="canceled">Canceled</option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Currency</label>
          <select
            v-model="filters.currency"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          >
            <option value="">All</option>
            <option value="MAD">MAD</option>
            <option value="USD">USD</option>
            <option value="EUR">EUR</option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Sort By</label>
          <select
            v-model="filters.sortBy"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          >
            <option value="created_desc">Newest first</option>
            <option value="created_asc">Oldest first</option>
            <option value="amount_desc">Highest amount</option>
            <option value="amount_asc">Lowest amount</option>
            <option value="status">Status</option>
            <option value="updated_desc">Recently processed</option>
          </select>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Order ID</label>
          <input
            v-model.number="filters.order_id"
            type="number"
            min="1"
            placeholder="e.g. 1234"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            @keyup.enter="searchRefunds(1)"
          />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Order Item ID</label>
          <input
            v-model.number="filters.order_item_id"
            type="number"
            min="1"
            placeholder="e.g. 5678"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            @keyup.enter="searchRefunds(1)"
          />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Vendor ID</label>
          <input
            v-model.number="filters.vendor_id"
            type="number"
            min="1"
            placeholder="e.g. 42"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            @keyup.enter="searchRefunds(1)"
          />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Min Amount</label>
          <input
            v-model="filters.min_amount"
            type="number"
            step="0.01"
            placeholder="0.00"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Max Amount</label>
          <input
            v-model="filters.max_amount"
            type="number"
            step="0.01"
            placeholder="1000.00"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Created From</label>
          <input
            v-model="filters.created_from"
            type="date"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Created To</label>
          <input
            v-model="filters.created_to"
            type="date"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Processed From</label>
          <input
            v-model="filters.processed_from"
            type="date"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Processed To</label>
          <input
            v-model="filters.processed_to"
            type="date"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
        </div>
      </div>

      <div class="flex flex-wrap gap-3">
        <button @click="searchRefunds(1)" :disabled="loading" class="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700">
          {{ loading ? 'Searching…' : 'Search' }}
        </button>
        <button @click="clearFilters" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-300">
          Clear
        </button>
        <button @click="exportResults" :disabled="!rows.length" class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700">
          Export CSV
        </button>
      </div>
    </div>

    <!-- Summary -->
    <div v-if="rows.length" class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
      <div class="bg-blue-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-blue-600">{{ summary.total }}</div>
        <div class="text-sm text-blue-800">Total</div>
      </div>
      <div class="bg-yellow-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-yellow-600">{{ summary.pending }}</div>
        <div class="text-sm text-yellow-800">Pending</div>
      </div>
      <div class="bg-green-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-green-600">{{ summary.approved }}</div>
        <div class="text-sm text-green-800">Approved</div>
      </div>
      <div class="bg-red-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-red-600">{{ summary.rejected }}</div>
        <div class="text-sm text-red-800">Rejected</div>
      </div>
      <div class="bg-purple-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-purple-600">{{ summary.canceled }}</div>
        <div class="text-sm text-purple-800">Canceled</div>
      </div>
    </div>

    <!-- Results -->
    <div class="overflow-x-auto border rounded">
      <table class="min-w-full text-sm">
        <thead class="text-gray-600 bg-gray-50 border-b">
          <tr class="text-left">
            <th class="py-2 px-3">ID</th>
            <th class="py-2 px-3">Order</th>
            <th class="py-2 px-3">Item</th>
            <th class="py-2 px-3">Amount</th>
            <th class="py-2 px-3">Status</th>
            <th class="py-2 px-3">Created</th>
            <th class="py-2 px-3">Updated</th>
            <th class="py-2 px-3 text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="r in rows" :key="r.id" class="border-b hover:bg-gray-50">
            <td class="py-2 px-3">{{ r.id }}</td>
            <td class="py-2 px-3">
              <div class="font-medium">#{{ r.order_id ?? '—' }}</div>
            </td>
            <td class="py-2 px-3">{{ r.order_item_id ?? '—' }}</td>
            <td class="py-2 px-3">{{ money(r.amount, r.currency || 'MAD') }}</td>
            <td class="py-2 px-3">
              <span class="px-2 py-0.5 rounded bg-gray-100 capitalize">{{ r.status }}</span>
            </td>
            <td class="py-2 px-3">{{ fmtDateTime(r.created_at) }}</td>
            <td class="py-2 px-3">{{ fmtDateTime(r.updated_at || r.processed_at) }}</td>
            <td class="py-2 px-3 text-right space-x-2">
              <button class="px-2 py-1 border rounded hover:bg-gray-50" @click="openRefund(r.id)">Open</button>
              <button v-if="r.status==='pending'" class="px-2 py-1 border rounded hover:bg-gray-50" :disabled="actingId===r.id" @click="setStatus(r.id,'approved')">Approve</button>
              <button v-if="r.status==='pending'" class="px-2 py-1 border rounded hover:bg-gray-50" :disabled="actingId===r.id" @click="setStatus(r.id,'rejected')">Reject</button>
              <button v-if="r.status==='pending'" class="px-2 py-1 border rounded hover:bg-gray-50" :disabled="actingId===r.id" @click="setStatus(r.id,'canceled')">Cancel</button>
              <button class="px-2 py-1 border rounded hover:bg-gray-50" :disabled="!r.order_id" @click="openOrder(r.order_id)">Order</button>
            </td>
          </tr>
          <tr v-if="!loading && rows.length===0">
            <td colspan="8" class="py-4 text-gray-600">No refund requests.</td>
          </tr>
        </tbody>
      </table>

      <!-- Pagination -->
      <div class="p-3 flex items-center justify-between text-sm text-gray-600">
        <div>
          Page {{ pagination.current_page }} / {{ pagination.last_page }} —
          Showing {{ rows.length }} of {{ pagination.total }}
        </div>
        <div class="space-x-2">
          <button class="px-3 py-1 border rounded" :disabled="pagination.current_page<=1 || loading" @click="searchRefunds(pagination.current_page-1)">Prev</button>
          <button class="px-3 py-1 border rounded" :disabled="pagination.current_page>=pagination.last_page || loading" @click="searchRefunds(pagination.current_page+1)">Next</button>
        </div>
      </div>
    </div>

    <div v-if="error" class="mt-3 text-sm text-red-600">{{ error }}</div>
  </div>
</template>

<script>
import api from '@/lib/api'

export default {
  name: 'AdminRefundRequests',
  data() {
    return {
      loading: false,
      actingId: null,
      error: null,
      rows: [],
      pagination: { current_page: 1, last_page: 1, per_page: 20, total: 0 },
      filters: {
        search: '',
        status: '',
        currency: '',
        order_id: '',
        order_item_id: '',
        vendor_id: '',
        min_amount: '',
        max_amount: '',
        created_from: '',
        created_to: '',
        processed_from: '',
        processed_to: '',
        sortBy: 'created_desc'
      },
      summary: { total: 0, pending: 0, approved: 0, rejected: 0, canceled: 0 }
    }
  },
  methods: {
    fmtDateTime(s){ return s ? new Date(s).toLocaleString() : '—' },
    money(n, ccy='MAD'){
      const v = Number(n||0)
      try { return new Intl.NumberFormat(undefined,{style:'currency',currency:ccy,maximumFractionDigits:2}).format(v) }
      catch { return `${v.toFixed(2)} ${ccy}` }
    },
    buildParams(page=1){
      const p = { page, per_page: this.pagination.per_page, sortBy: this.filters.sortBy }
      if (this.filters.search)          p.q = this.filters.search
      if (this.filters.status)          p.status = this.filters.status
      if (this.filters.currency)        p.currency = this.filters.currency
      if (this.filters.order_id)        p.order_id = this.filters.order_id
      if (this.filters.order_item_id)   p.order_item_id = this.filters.order_item_id
      if (this.filters.vendor_id)       p.vendor_id = this.filters.vendor_id
      if (this.filters.min_amount)      p.min_amount = this.filters.min_amount
      if (this.filters.max_amount)      p.max_amount = this.filters.max_amount
      if (this.filters.created_from)    p.created_from = this.filters.created_from
      if (this.filters.created_to)      p.created_to   = this.filters.created_to
      if (this.filters.processed_from)  p.processed_from = this.filters.processed_from
      if (this.filters.processed_to)    p.processed_to   = this.filters.processed_to
      return p
    },
    async searchRefunds(page = 1){
      this.loading = true; this.error = null
      try{
        const { data } = await api.get('/admin/refund-requests', { params: this.buildParams(page) })
        const list = Array.isArray(data?.data) ? data.data : (Array.isArray(data) ? data : [])
        this.rows = list.map(r => ({
          id: r.id,
          order_id: r.order_id ?? null,
          order_item_id: r.order_item_id ?? null,
          amount: r.amount ?? 0,
          currency: r.currency || 'MAD',
          status: r.status || 'pending',
          created_at: r.created_at,
          updated_at: r.updated_at || r.processed_at || null
        }))
        this.pagination = {
          current_page: Number(data?.current_page ?? 1),
          last_page:    Number(data?.last_page ?? 1),
          per_page:     Number(data?.per_page ?? this.pagination.per_page),
          total:        Number(data?.total ?? this.rows.length),
        }
        const s = this.rows.reduce((acc, r) => {
          acc.total++
          if (r.status==='pending')  acc.pending++
          if (r.status==='approved') acc.approved++
          if (r.status==='rejected') acc.rejected++
          if (r.status==='canceled') acc.canceled++
          return acc
        }, { total:0, pending:0, approved:0, rejected:0, canceled:0 })
        this.summary = s
      }catch(e){
        this.error = e?.response?.data?.message || e.message || 'Failed to load refund requests'
        this.rows = []
        this.pagination = { current_page:1, last_page:1, per_page:20, total:0 }
        this.summary = { total:0, pending:0, approved:0, rejected:0, canceled:0 }
      }finally{
        this.loading = false
      }
    },
    clearFilters(){
      this.filters = {
        search: '', status: '', currency: '', order_id: '', order_item_id: '',
        vendor_id: '', min_amount: '', max_amount: '', created_from: '', created_to: '',
        processed_from: '', processed_to: '', sortBy: 'created_desc'
      }
      this.rows = []
      this.pagination = { current_page: 1, last_page: 1, per_page: 20, total: 0 }
      this.summary = { total: 0, pending: 0, approved: 0, rejected: 0, canceled: 0 }
    },
    exportResults(){
      if (!this.rows.length) return
      const headers = ['ID','Order','Item','Amount','Currency','Status','Created','Updated']
      const body = this.rows.map(r => ([
        r.id, r.order_id || '', r.order_item_id || '',
        r.amount, r.currency, r.status, r.created_at || '', r.updated_at || ''
      ]))
      const csv = [headers, ...body].map(row => row.map(v => {
        const s = String(v ?? '')
        return /[",\n]/.test(s) ? `"${s.replace(/"/g,'""')}"` : s
      }).join(',')).join('\r\n')
      const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' })
      const a = document.createElement('a')
      a.href = URL.createObjectURL(blob)
      a.download = `refund_requests_${new Date().toISOString().slice(0,16).replace(/[:T]/g,'-')}.csv`
      document.body.appendChild(a); a.click(); a.remove(); URL.revokeObjectURL(a.href)
    },
    openRefund(id){
      const url = `${window.location.origin}/admin/refunds/${encodeURIComponent(id)}`
      window.open(url, '_blank')
    },
    openOrder(orderId){
      if (!orderId) return
      const url = `${window.location.origin}/admin/orders/${encodeURIComponent(orderId)}`
      window.open(url, '_blank')
    },
    async setStatus(id, status){
      try{
        this.actingId = id
        await api.patch(`/admin/refund-requests/${id}`, { status })
        await this.searchRefunds(this.pagination.current_page)
        alert(`Refund ${status}.`)
      }catch(e){
        alert(e?.response?.data?.message || e.message || `Failed to set status: ${status}`)
      }finally{
        this.actingId = null
      }
    }
  },
  mounted(){ this.searchRefunds(1) }
}
</script>

<style scoped>

</style>
