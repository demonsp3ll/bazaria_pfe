<template>
  <div class="p-6 bg-white rounded-lg shadow-sm">
    <div class="mb-6">
      <h2 class="text-2xl font-bold text-gray-900 mb-2">Conversations & Messages</h2>
      <p class="text-gray-600">Search and manage conversations between buyers and vendors</p>
    </div>

    <!-- Filters -->
    <div class="bg-gray-50 p-4 rounded-lg mb-6">
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
          <input
            v-model="filters.search"
            type="text"
            placeholder="Subject, buyer, vendor name..."
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            @keyup.enter="searchConversations(1)"
          />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
          <select
            v-model="filters.status"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          >
            <option value="">All Conversations</option>
            <option value="open">Open</option>
            <option value="closed">Closed</option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Escalated</label>
          <select
            v-model="filters.escalated"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          >
            <option value="">All Conversations</option>
            <option value="1">Escalated Only</option>
            <option value="0">Not Escalated</option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Assigned Admin</label>
          <select
            v-model="filters.assigned_admin"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          >
            <option value="">Any Admin</option>
            <option value="unassigned">Unassigned</option>
            <option value="me">Assigned to Me</option>
          </select>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Vendor Shop</label>
          <input
            v-model="filters.vendor_name"
            type="text"
            placeholder="Shop name..."
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            @keyup.enter="searchConversations(1)"
          />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Created Since</label>
          <input
            v-model="filters.created_since"
            type="date"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Last Activity</label>
          <select
            v-model="filters.last_activity"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          >
            <option value="">Any Time</option>
            <option value="today">Today</option>
            <option value="week">This Week</option>
            <option value="month">This Month</option>
            <option value="stale">Stale (30+ days)</option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Sort By</label>
          <select
            v-model="filters.sortBy"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          >
            <option value="last_message_desc">Recent Activity</option>
            <option value="created_desc">Newest First</option>
            <option value="escalated_desc">Escalated First</option>
            <option value="status">Status</option>
          </select>
        </div>
      </div>

      <div class="flex flex-wrap gap-3">
        <button @click="searchConversations(1)" :disabled="loading" class="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700">
          {{ loading ? 'Searching…' : 'Search Conversations' }}
        </button>
        <button @click="clearFilters" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-300">
          Clear Filters
        </button>
        <button @click="exportResults" :disabled="!hasResults" class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700">
          Export Results
        </button>
      </div>
    </div>

    <div v-if="hasResults" class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
      <div class="bg-blue-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-blue-600">{{ summary.total }}</div>
        <div class="text-sm text-blue-800">Total Conversations</div>
      </div>
      <div class="bg-green-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-green-600">{{ summary.open }}</div>
        <div class="text-sm text-green-800">Open</div>
      </div>
      <div class="bg-red-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-red-600">{{ summary.escalated }}</div>
        <div class="text-sm text-red-800">Escalated</div>
      </div>
      <div class="bg-gray-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-gray-600">{{ summary.closed }}</div>
        <div class="text-sm text-gray-800">Closed</div>
      </div>
    </div>

    <!-- Results table -->
    <div v-if="rows.length" class="overflow-x-auto border rounded">
      <table class="min-w-full text-sm">
        <thead class="text-gray-600 bg-gray-50 border-b">
          <tr class="text-left">
            <th class="py-2 px-3">ID</th>
            <th class="py-2 px-3">Subject</th>
            <th class="py-2 px-3">Vendor</th>
            <th class="py-2 px-3">Order</th>
            <th class="py-2 px-3">Status</th>
            <th class="py-2 px-3">Escalated</th>
            <th class="py-2 px-3">Last Message</th>
            <th class="py-2 px-3 text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="c in rows" :key="c.id" class="border-b hover:bg-gray-50">
            <td class="py-2 px-3">{{ c.id }}</td>
            <td class="py-2 px-3">
              <div class="font-medium text-gray-900">{{ c.subject || '—' }}</div>
              <div class="text-xs text-gray-500" v-if="c.product_id">product_id: {{ c.product_id }}</div>
            </td>
            <td class="py-2 px-3">{{ c.vendor_name || '—' }}</td>
            <td class="py-2 px-3">
              <span v-if="c.order_id" class="font-mono text-xs">#{{ c.order_id }}</span>
              <span v-else>—</span>
            </td>
            <td class="py-2 px-3">
              <span class="px-2 py-0.5 rounded bg-gray-100 capitalize">{{ c.status || 'open' }}</span>
            </td>
            <td class="py-2 px-3">
              <span :class="c.escalated ? 'text-red-600' : 'text-gray-600'">
                {{ c.escalated ? 'Yes' : 'No' }}
              </span>
            </td>
            <td class="py-2 px-3">{{ fmtDateTime(c.last_message_at) }}</td>
            <td class="py-2 px-3 text-right space-x-2">
              <button class="px-2 py-1 border rounded hover:bg-gray-50" @click="openThread(c.id)">Open thread</button>
              <button
                class="px-2 py-1 border rounded hover:bg-gray-50"
                @click="openOrder(c.order_id)"
                :disabled="!c.order_id"
                title="Open order page"
              >Open order</button>

              <!-- Product shortcuts -->
              <div v-if="c.product_id" class="inline-block relative">
                <button class="px-2 py-1 border rounded hover:bg-gray-50" @click="toggleMenu(c.id)">
                  Product ▾
                </button>
                <div
                  v-if="openMenuId === c.id"
                  class="absolute right-0 mt-2 w-40 bg-white border border-gray-200 rounded-md shadow-lg z-10"
                  @click.stop
                >
                  <button
                    class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50"
                    @click="openProduct(c.product_id, 'panel')"
                  >View (panel)</button>
                  <button
                    class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50"
                    @click="openProduct(c.product_id, 'page')"
                  >Open page</button>
                </div>
              </div>
            </td>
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
          <button
            class="px-3 py-1 border rounded"
            :disabled="pagination.current_page<=1 || loading"
            @click="searchConversations(pagination.current_page-1)"
          >Prev</button>
          <button
            class="px-3 py-1 border rounded"
            :disabled="pagination.current_page>=pagination.last_page || loading"
            @click="searchConversations(pagination.current_page+1)"
          >Next</button>
        </div>
      </div>
    </div>

    <!-- Empty -->
    <div v-if="hasSearched && !loading && rows.length === 0" class="text-gray-600">
      No conversations match your filters.
    </div>
  </div>
</template>

<script>
import api from '@/lib/api'

export default {
  name: 'AdminConversationsSearch',
  data() {
    return {
      loading: false,
      hasSearched: false,
      rows: [],
      openMenuId: null,
      pagination: { current_page: 1, last_page: 1, per_page: 20, total: 0 },
      filters: {
        search: '',
        status: '',
        escalated: '',
        assigned_admin: '',
        vendor_name: '',
        created_since: '',
        last_activity: '',
        sortBy: 'last_message_desc'
      },
      summary: { total: 0, open: 0, escalated: 0, closed: 0 }
    }
  },
  computed: {
    hasResults() { return this.summary.total > 0 }
  },
  methods: {
    fmtDateTime(s){ return s ? new Date(s).toLocaleString() : '—' },

    buildParams(page = 1) {
      const p = {
        page,
        per_page: this.pagination.per_page,
        sortBy: this.filters.sortBy || 'last_message_desc'
      }
      if (this.filters.search)         p.q = this.filters.search
      if (this.filters.status)         p.status = this.filters.status
      if (this.filters.escalated !== '') p.escalated = this.filters.escalated
      if (this.filters.assigned_admin) p.assigned_admin = this.filters.assigned_admin
      if (this.filters.vendor_name)    p.vendor_name = this.filters.vendor_name
      if (this.filters.created_since)  p.created_since = this.filters.created_since
      if (this.filters.last_activity)  p.last_activity = this.filters.last_activity
      return p
    },

    async searchConversations(page = 1) {
      this.loading = true
      this.hasSearched = true
      this.openMenuId = null
      try {

        const { data } = await api.get('/admin/threads', { params: this.buildParams(page) })

        const list = Array.isArray(data?.data) ? data.data : (Array.isArray(data) ? data : [])
        this.rows = list.map(r => ({
          id: r.id,
          subject: r.subject,
          status: r.status || 'open',
          escalated: !!r.escalated,
          last_message_at: r.last_message_at || r.updated_at || r.created_at,
          order_id: r.order_id || null,
          order_number: r.order_number || null,
          product_id: r.product_id || null,
          vendor_name: r.vendor_name || null,
        }))


        this.pagination = {
          current_page: Number(data?.current_page ?? 1),
          last_page:    Number(data?.last_page ?? 1),
          per_page:     Number(data?.per_page ?? this.pagination.per_page),
          total:        Number(data?.total ?? this.rows.length),
        }


        const s = this.rows.reduce((acc, c) => {
          acc.total++
          if (c.status === 'open') acc.open++
          if (c.status === 'closed') acc.closed++
          if (c.escalated) acc.escalated++
          return acc
        }, { total: 0, open: 0, escalated: 0, closed: 0 })
        this.summary = s
      } catch (e) {
        console.error(e)
        this.rows = []
        this.pagination = { current_page: 1, last_page: 1, per_page: 20, total: 0 }
        this.summary = { total: 0, open: 0, escalated: 0, closed: 0 }

        alert(e?.response?.data?.message || e.message || 'Failed to load conversations')
      } finally {
        this.loading = false
        document.addEventListener('click', this.onDocClick, { once: true })
      }
    },

    clearFilters() {
      this.filters = {
        search: '',
        status: '',
        escalated: '',
        assigned_admin: '',
        vendor_name: '',
        created_since: '',
        last_activity: '',
        sortBy: 'last_message_desc'
      }
      this.rows = []
      this.pagination = { current_page: 1, last_page: 1, per_page: 20, total: 0 }
      this.summary = { total: 0, open: 0, escalated: 0, closed: 0 }
      this.hasSearched = false
      this.openMenuId = null
    },

    exportResults() {

      if (!this.rows.length) return
      const headers = ['ID','Subject','Vendor','Order','Status','Escalated','Last message','Product ID']
      const body = this.rows.map(r => ([
        r.id, r.subject || '', r.vendor_name || '', r.order_id || '',
        r.status || '', r.escalated ? 'Yes' : 'No', r.last_message_at || '', r.product_id || ''
      ]))
      const csv = [headers, ...body].map(row => row.map(v => {
        const s = String(v ?? '')
        return /[",\n]/.test(s) ? `"${s.replace(/"/g,'""')}"` : s
      }).join(',')).join('\r\n')
      const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' })
      const a = document.createElement('a')
      a.href = URL.createObjectURL(blob)
      a.download = `conversations_${new Date().toISOString().slice(0,16).replace(/[:T]/g,'-')}.csv`
      document.body.appendChild(a); a.click(); a.remove(); URL.revokeObjectURL(a.href)
    },


    openProduct(id, mode = 'panel') {
      if (!id) return
      const base = `${window.location.origin}/admin/products`
      const url  = mode === 'panel' ? `${base}?show=${encodeURIComponent(id)}` : `${base}/${encodeURIComponent(id)}`
      window.open(url, '_blank')
      this.openMenuId = null
    },
    openOrder(orderId) {
      if (!orderId) return
      const base = `${window.location.origin}/admin/orders`

      const url = `${base}/${encodeURIComponent(orderId)}`
      window.open(url, '_blank')
    },
    openThread(id) {
      if (!id) return
      const url = `${window.location.origin}/admin/threads/${encodeURIComponent(id)}`
      window.open(url, '_blank')
    },


    toggleMenu(id) { this.openMenuId = this.openMenuId === id ? null : id },
    onDocClick() { this.openMenuId = null },
  },
  mounted() {

    this.filters.escalated = '1'
    this.searchConversations(1)
  },
  beforeUnmount() {
    document.removeEventListener('click', this.onDocClick)
  }
}
</script>
