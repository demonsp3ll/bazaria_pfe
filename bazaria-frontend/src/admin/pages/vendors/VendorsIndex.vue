<template>
  <div class="p-6 bg-white rounded-lg shadow-sm">
    <div class="mb-6">
      <h2 class="text-2xl font-bold text-gray-900 mb-2">Vendors Management</h2>
      <p class="text-gray-600">Search and manage vendor applications and shop statuses</p>
    </div>

    <!-- Alerts -->
    <div v-if="uiError" class="mb-4 p-3 rounded border border-red-200 bg-red-50 text-red-700 text-sm">
      {{ uiError }}
    </div>
    <div v-if="uiSuccess" class="mb-4 p-3 rounded border border-green-200 bg-green-50 text-green-700 text-sm">
      {{ uiSuccess }}
    </div>

    <!-- Filters -->
    <div class="bg-gray-50 p-4 rounded-lg mb-6">
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
        <div class="lg:col-span-2">
          <label class="block text-sm font-medium text-gray-700 mb-1">Search Vendors</label>
          <input
            v-model.trim="filters.search"
            type="text"
            placeholder="Shop name, business email…"
            @keyup.enter="searchVendors(1)"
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
            <option value="pending">Pending Review</option>
            <option value="approved">Approved</option>
            <option value="suspended">Suspended</option>
            <option value="rejected">Rejected</option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Vacation Mode</label>
          <select
            v-model="filters.is_vacation"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          >
            <option value="">All Vendors</option>
            <option value="0">Active</option>
            <option value="1">On Vacation</option>
          </select>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Min Commission</label>
          <input v-model.number="filters.min_commission" type="number" step="0.01" placeholder="0.00"
                 class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Max Commission</label>
          <input v-model.number="filters.max_commission" type="number" step="0.01" placeholder="50.00"
                 class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Min Followers</label>
          <input v-model.number="filters.min_followers" type="number" placeholder="0"
                 class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Applied Since</label>
          <input v-model="filters.created_since" type="date"
                 class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Sort By</label>
          <select v-model="filters.sortBy"
                  class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            <option value="created_desc">Newest Applications</option>
            <option value="created_asc">Oldest Applications</option>
            <option value="approved_desc">Recently Approved</option>
            <option value="followers_desc">Most Followers</option>
            <option value="shop_name_asc">Shop Name A-Z</option>
            <option value="commission_desc">Highest Commission</option>
          </select>
        </div>
      </div>

      <div class="flex flex-wrap gap-3 items-center">
        <button @click="searchVendors(1)" :disabled="loading"
                class="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700 disabled:opacity-50">
          {{ loading ? 'Searching…' : 'Search Vendors' }}
        </button>
        <button @click="clearFilters" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-300">
          Clear Filters
        </button>
        <button @click="exportResults" :disabled="!hasResults"
                class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700 disabled:opacity-50">
          Export Results
        </button>

        <div class="ml-auto flex items-center gap-2">
          <label class="text-sm text-gray-600">Per page</label>
          <select v-model.number="pagination.per_page" class="px-2 py-1 border border-gray-300 rounded-md"
                  @change="searchVendors(1)">
            <option :value="10">10</option>
            <option :value="15">15</option>
            <option :value="20">20</option>
            <option :value="50">50</option>
            <option :value="100">100</option>
          </select>
        </div>
      </div>
    </div>

    <div v-if="hasSearched && error" class="mb-4 text-sm text-red-600">{{ error }}</div>

    <!-- Stats -->
    <div v-if="hasResults" class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
      <div class="bg-blue-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-blue-600">{{ pagination.total }}</div>
        <div class="text-sm text-blue-800">Total Vendors</div>
      </div>
      <div class="bg-yellow-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-yellow-600">{{ results.pending }}</div>
        <div class="text-sm text-yellow-800">Pending Review</div>
      </div>
      <div class="bg-green-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-green-600">{{ results.approved }}</div>
        <div class="text-sm text-green-800">Approved</div>
      </div>
      <div class="bg-red-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-red-600">{{ results.suspended }}</div>
        <div class="text-sm text-red-800">Suspended</div>
      </div>
      <div class="bg-gray-50 p-4 rounded-lg md:col-span-2">
        <div class="text-2xl font-bold text-gray-700">{{ results.rejected }}</div>
        <div class="text-sm text-gray-700">Rejected</div>
      </div>
    </div>

    <!-- Results table -->
    <div class="overflow-x-auto" v-if="rows.length">
      <table class="min-w-full text-sm">
        <thead class="text-gray-600 border-b">
          <tr class="text-left">
            <th class="py-2 pr-4">ID</th>
            <th class="py-2 pr-4">Shop</th>
            <th class="py-2 pr-4">Owner</th>
            <th class="py-2 pr-4">Status</th>
            <th class="py-2 pr-4">Followers</th>
            <th class="py-2 pr-4">Products</th>
            <th class="py-2 pr-4">Commission %</th>
            <th class="py-2 pr-4">Created</th>
            <th class="py-2 pr-4">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="v in rows" :key="v.id" class="border-b hover:bg-gray-50">
            <td class="py-2 pr-4">{{ v.id }}</td>
            <td class="py-2 pr-4">{{ v.shop_name }}</td>
            <td class="py-2 pr-4">
              <div class="text-sm">{{ v.user?.first_name }} {{ v.user?.last_name }}</div>
              <div class="text-xs text-gray-600">{{ v.user?.email }}</div>
            </td>
            <td class="py-2 pr-4">
              <span class="px-2 py-0.5 rounded text-xs font-medium" :class="statusClass(v.status)">{{ v.status }}</span>
            </td>
            <td class="py-2 pr-4">{{ v.followers_count ?? 0 }}</td>
            <td class="py-2 pr-4">{{ v.products_count ?? 0 }}</td>
            <td class="py-2 pr-4">{{ v.commission_rate ?? '' }}</td>
            <td class="py-2 pr-4">{{ fmtDateTime(v.created_at) }}</td>
            <td class="py-2 pr-4 space-x-2">
              <button class="px-2 py-1 border rounded hover:bg-gray-50" @click="openView(v)">View</button>
              <button class="px-2 py-1 border rounded hover:bg-gray-50" @click="openModerate(v)">Moderate</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Empty -->
    <div v-if="hasSearched && !loading && rows.length === 0" class="text-gray-600">
      No vendors match your filters.
    </div>

    <!-- Pagination -->
    <div class="flex items-center justify-between mt-4" v-if="pagination.last_page > 1">
      <button class="px-3 py-2 border rounded" :disabled="pagination.current_page<=1 || loading"
              @click="searchVendors(pagination.current_page-1)">Prev</button>
      <div class="text-sm text-gray-600">Page {{ pagination.current_page }} / {{ pagination.last_page }}</div>
      <button class="px-3 py-2 border rounded" :disabled="pagination.current_page>=pagination.last_page || loading"
              @click="searchVendors(pagination.current_page+1)">Next</button>
    </div>

    <!-- View modal (read-only) -->
    <div v-if="showView" class="fixed inset-0 bg-black/40 flex items-center justify-center z-50" @click.self="closeView">
      <div class="bg-white rounded-lg shadow-xl w-full max-w-2xl p-5">
        <div class="flex items-center justify-between mb-3">
          <h3 class="text-lg font-semibold">Vendor #{{ viewData?.id }} — {{ viewData?.shop_name }}</h3>
          <button @click="closeView" class="text-gray-500 hover:text-gray-700">✕</button>
        </div>

        <div v-if="viewLoading" class="text-gray-600 py-6">Loading…</div>
        <div v-else-if="viewError" class="text-red-600 text-sm py-2">{{ viewError }}</div>
        <div v-else class="space-y-3">
          <div class="grid grid-cols-2 gap-3">
            <div><span class="text-gray-500 text-xs">Status</span><div class="font-medium">{{ viewData.status }}</div></div>
            <div><span class="text-gray-500 text-xs">Approved At</span><div class="font-medium">{{ fmtDateTime(viewData.approved_at) || '—' }}</div></div>
            <div><span class="text-gray-500 text-xs">Followers</span><div class="font-medium">{{ viewData.followers_count ?? 0 }}</div></div>
            <div><span class="text-gray-500 text-xs">Products</span><div class="font-medium">{{ viewData.products_count ?? 0 }}</div></div>
            <div><span class="text-gray-500 text-xs">Commission %</span><div class="font-medium">{{ viewData.commission_rate ?? '—' }}</div></div>
            <div><span class="text-gray-500 text-xs">Vacation</span><div class="font-medium">{{ viewData.is_vacation ? 'Yes' : 'No' }}</div></div>
            <div><span class="text-gray-500 text-xs">Created</span><div class="font-medium">{{ fmtDateTime(viewData.created_at) }}</div></div>
            <div><span class="text-gray-500 text-xs">Updated</span><div class="font-medium">{{ fmtDateTime(viewData.updated_at) }}</div></div>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div><span class="text-gray-500 text-xs">Business Email</span><div class="font-medium break-all">{{ viewData.business_email || '—' }}</div></div>
            <div><span class="text-gray-500 text-xs">Business Phone</span><div class="font-medium">{{ viewData.business_phone || '—' }}</div></div>
            <div class="col-span-2">
              <span class="text-gray-500 text-xs">Business Address</span>
              <div class="font-medium">{{ viewData.business_address || '—' }}</div>
            </div>
          </div>

          <div v-if="viewData.shop_description" class="border-t pt-3 text-sm whitespace-pre-line">
            <span class="text-gray-500 text-xs block mb-1">Description</span>
            {{ viewData.shop_description }}
          </div>

          <div class="border-t pt-3 flex justify-end">
            <button class="px-3 py-2 border rounded" @click="closeView">Close</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Moderate modal (status + note) -->
    <div v-if="showModerate" class="fixed inset-0 bg-black/40 flex items-center justify-center z-50" @click.self="closeModerate">
      <div class="bg-white rounded-lg shadow-xl w-full max-w-lg p-5">
        <div class="flex items-center justify-between mb-3">
          <h3 class="text-lg font-semibold">Moderate Vendor #{{ modVendor?.id }}</h3>
          <button @click="closeModerate" class="text-gray-500 hover:text-gray-700">✕</button>
        </div>

        <div class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
            <select v-model="modForm.status" class="w-full px-3 py-2 border rounded">
              <option value="pending">Pending</option>
              <option value="approved">Approved</option>
              <option value="suspended">Suspended</option>
              <option value="rejected">Rejected</option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Note (optional)</label>
            <textarea v-model.trim="modForm.note" rows="3" class="w-full px-3 py-2 border rounded" placeholder="Reason / moderator note…"></textarea>
          </div>
          <div v-if="modError" class="text-sm text-red-600">{{ modError }}</div>
        </div>

        <div class="mt-5 flex items-center justify-end gap-2">
          <button class="px-3 py-2 border rounded" @click="closeModerate" :disabled="modLoading">Cancel</button>
          <button class="px-3 py-2 bg-blue-600 text-white rounded hover:bg-blue-700" @click="submitModerate" :disabled="modLoading">
            {{ modLoading ? 'Saving…' : 'Save' }}
          </button>
        </div>
      </div>
    </div>

  </div>
</template>

<script>
import api from '@/lib/api'

export default {
  name: 'AdminVendorsSearch',
  data() {
    return {
      loading: false,
      hasSearched: false,
      uiError: '',
      uiSuccess: '',
      error: null,
      rows: [],
      pagination: { current_page: 1, last_page: 1, per_page: 15, total: 0 },
      filters: {
        search: '',
        status: '',
        is_vacation: '',
        min_commission: '',
        max_commission: '',
        min_followers: '',
        created_since: '',
        sortBy: 'created_desc'
      },
      results: { pending: 0, approved: 0, suspended: 0, rejected: 0 },


      showView: false,
      viewVendor: null,
      viewData: null,
      viewLoading: false,
      viewError: null,


      showModerate: false,
      modVendor: null,
      modForm: { status: 'pending', note: '' },
      modLoading: false,
      modError: null
    }
  },
  computed: {
    hasResults() { return this.pagination.total > 0 }
  },
  methods: {
    statusClass(s) {
      const t = String(s || '').toLowerCase()
      if (t === 'approved') return 'bg-green-100 text-green-800'
      if (t === 'pending') return 'bg-yellow-100 text-yellow-800'
      if (t === 'suspended') return 'bg-red-100 text-red-800'
      if (t === 'rejected') return 'bg-gray-200 text-gray-700'
      return 'bg-gray-100 text-gray-700'
    },
    fmtDateTime(s){ return s ? new Date(s).toLocaleString() : '' },

    buildParams(page = 1) {
      const p = {
        page,
        per_page: this.pagination.per_page,
        sortBy: this.filters.sortBy || 'created_desc'
      }
      if (this.filters.search)            p.q = this.filters.search
      if (this.filters.status)            p.status = this.filters.status
      if (this.filters.is_vacation !== '') p.is_vacation = this.filters.is_vacation
      if (this.filters.min_commission !== '' && this.filters.min_commission !== null) p.min_commission = this.filters.min_commission
      if (this.filters.max_commission !== '' && this.filters.max_commission !== null) p.max_commission = this.filters.max_commission
      if (this.filters.min_followers !== '' && this.filters.min_followers !== null)   p.min_followers  = this.filters.min_followers
      if (this.filters.created_since)    p.created_since = this.filters.created_since
      return p
    },

    async searchVendors(page = 1) {
      this.loading = true
      this.error = null
      this.hasSearched = true
      try {
        const { data } = await api.get('/admin/vendors', { params: this.buildParams(page) })
        this.rows = data.data || []
        this.pagination = {
          current_page: data.current_page || 1,
          last_page: data.last_page || 1,
          per_page: data.per_page || this.pagination.per_page,
          total: data.total || 0
        }
        const s = data.summary || {}
        this.results = {
          pending:   s.pending   ?? 0,
          approved:  s.approved  ?? 0,
          suspended: s.suspended ?? 0,
          rejected:  s.rejected  ?? 0
        }
      } catch (e) {
        this.error = e?.response?.data?.message || e.message || 'Failed to load vendors'
        this.rows = []
        this.pagination = { current_page: 1, last_page: 1, per_page: this.pagination.per_page, total: 0 }
        this.results = { pending: 0, approved: 0, suspended: 0, rejected: 0 }
      } finally {
        this.loading = false
      }
    },

    clearFilters() {
      this.filters = {
        search: '',
        status: '',
        is_vacation: '',
        min_commission: '',
        max_commission: '',
        min_followers: '',
        created_since: '',
        sortBy: 'created_desc'
      }
      this.rows = []
      this.pagination = { current_page: 1, last_page: 1, per_page: 15, total: 0 }
      this.results = { pending: 0, approved: 0, suspended: 0, rejected: 0 }
      this.error = null
      this.hasSearched = false
    },

    exportResults() {
      const params = new URLSearchParams(this.buildParams(this.pagination.current_page))
      params.delete('page'); params.delete('per_page')
      const url = `/api/admin/vendors/export?${params.toString()}`
      window.open(url, '_blank')
    },


    async openView(v) {
      this.viewVendor = v
      this.viewData = null
      this.viewError = null
      this.viewLoading = true
      this.showView = true
      try {
        const { data } = await api.get(`/admin/vendors/${v.id}`)
        this.viewData = data
      } catch (e) {
        this.viewError = e?.response?.data?.message || e.message || 'Failed to load vendor'
      } finally {
        this.viewLoading = false
      }
    },
    closeView() {
      this.showView = false
      this.viewVendor = null
      this.viewData = null
      this.viewError = null
      this.viewLoading = false
    },


    openModerate(v) {
      this.modVendor = v
      this.modForm.status = v.status || 'pending'
      this.modForm.note = ''
      this.modError = null
      this.showModerate = true
      this.modLoading = false
    },
    closeModerate() {
      this.showModerate = false
      this.modVendor = null
      this.modForm = { status: 'pending', note: '' }
      this.modError = null
      this.modLoading = false
    },
    async submitModerate() {
      if (!this.modVendor) return
      this.modLoading = true
      this.modError = null
      try {
        await api.patch(`/admin/vendors/${this.modVendor.id}/status`, {
          status: this.modForm.status,
          note: this.modForm.note || undefined
        })

        const idx = this.rows.findIndex(r => r.id === this.modVendor.id)
        if (idx !== -1) this.rows[idx].status = this.modForm.status

        if (this.hasSearched) await this.searchVendors(this.pagination.current_page)
        this.uiSuccess = `Vendor #${this.modVendor.id} set to ${this.modForm.status}.`
        this.closeModerate()
        setTimeout(() => (this.uiSuccess = ''), 2500)
      } catch (e) {
        this.modError = e?.response?.data?.message || e.message || 'Failed to update status'
      } finally {
        this.modLoading = false
      }
    }
  }
}
</script>
