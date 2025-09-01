<template>
  <div class="p-6 bg-white rounded-lg shadow-sm">
    <div class="mb-6">
      <h2 class="text-2xl font-bold text-gray-900 mb-2">Vendor Statements & Payouts</h2>
      <p class="text-gray-600">Search statements and settle payouts from platform → vendor</p>
    </div>

    <div class="bg-gray-50 p-4 rounded-lg mb-6">
      <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Vendor ID</label>
          <input v-model.number="filters.vendor_id" type="number" min="0" placeholder="e.g. 42"
                 class="w-full px-3 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                 @keyup.enter="fetchStatements(1)"/>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
          <select v-model="filters.status"
                  class="w-full px-3 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            <option value="">All</option>
            <option value="open">Open</option>
            <option value="closed">Closed</option>
            <option value="paid">Paid</option>
          </select>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">From</label>
          <input v-model="filters.from" type="date"
                 class="w-full px-3 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"/>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">To</label>
          <input v-model="filters.to" type="date"
                 class="w-full px-3 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"/>
        </div>
        <div class="flex items-end">
          <button @click="fetchStatements(1)" :disabled="loading"
                  class="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700 w-full">
            {{ loading ? 'Loading…' : 'Search' }}
          </button>
        </div>
      </div>

      <div class="flex flex-wrap gap-3">
        <button @click="clearFilters" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-300">Clear</button>
        <button @click="exportResults" :disabled="!rows.length" class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700">Export CSV</button>
      </div>
    </div>

    <div v-if="rows.length" class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
      <div class="bg-blue-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-blue-600">{{ summary.total }}</div>
        <div class="text-sm text-blue-800">Total Statements</div>
      </div>
      <div class="bg-yellow-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-yellow-600">{{ summary.open }}</div>
        <div class="text-sm text-yellow-800">Open</div>
      </div>
      <div class="bg-purple-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-purple-600">{{ summary.closed }}</div>
        <div class="text-sm text-purple-800">Closed</div>
      </div>
      <div class="bg-green-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-green-600">{{ summary.paid }}</div>
        <div class="text-sm text-green-800">Paid</div>
      </div>
    </div>

    <div class="overflow-x-auto border rounded">
      <table class="min-w-full text-sm">
        <thead class="text-gray-600 bg-gray-50 border-b">
          <tr class="text-left">
            <th class="py-2 px-3">Vendor</th>
            <th class="py-2 px-3">Period</th>
            <th class="py-2 px-3">Net</th>
            <th class="py-2 px-3">Commission</th>
            <th class="py-2 px-3">Payout Due</th>
            <th class="py-2 px-3">Status</th>
            <th class="py-2 px-3 text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="s in rows" :key="s.id" class="border-b hover:bg-gray-50">
            <td class="py-2 px-3">
              <div class="font-medium text-gray-900">{{ s.vendor?.shop_name || '—' }}</div>
              <div class="text-xs text-gray-500">#{{ s.vendor_id }}</div>
            </td>
            <td class="py-2 px-3">{{ fmtRange(s.period_start, s.period_end) }}</td>
            <td class="py-2 px-3">{{ money(s.net_sales, s.currency) }}</td>
            <td class="py-2 px-3">{{ s.commission_rate }}% ({{ money(s.commission_amount, s.currency) }})</td>
            <td class="py-2 px-3 font-medium">{{ money(s.payout_due, s.currency) }}</td>
            <td class="py-2 px-3"><span class="px-2 py-0.5 rounded bg-gray-100 capitalize">{{ s.status }}</span></td>
            <td class="py-2 px-3 text-right space-x-2">
              <button class="px-2 py-1 border rounded hover:bg-gray-50" @click="openStatementPage(s.id)">Open</button>
              <button v-if="s.status==='open'" class="px-2 py-1 border rounded hover:bg-gray-50" :disabled="actingId===s.id" @click="closeStatement(s.id)">Close</button>
              <button v-if="s.status==='closed'" class="px-2 py-1 border rounded hover:bg-gray-50" :disabled="actingId===s.id" @click="createPayout(s.id)">Create payout</button>
              <button v-if="s.status==='closed'" class="px-2 py-1 border rounded hover:bg-gray-50" :disabled="actingId===s.id" @click="markPaid(s.id)">Mark paid</button>
              <button class="px-2 py-1 border rounded hover:bg-gray-50" @click="openVendor(s.vendor_id)">Vendor</button>
            </td>
          </tr>
          <tr v-if="!loading && rows.length===0">
            <td colspan="7" class="py-4 text-gray-600">No statements.</td>
          </tr>
        </tbody>
      </table>

      <div class="p-3 flex items-center justify-between text-sm text-gray-600">
        <div>Page {{ pagination.current_page }} / {{ pagination.last_page }} — Showing {{ rows.length }} of {{ pagination.total }}</div>
        <div class="space-x-2">
          <button class="px-3 py-1 border rounded" :disabled="pagination.current_page<=1 || loading" @click="fetchStatements(pagination.current_page-1)">Prev</button>
          <button class="px-3 py-1 border rounded" :disabled="pagination.current_page>=pagination.last_page || loading" @click="fetchStatements(pagination.current_page+1)">Next</button>
        </div>
      </div>
    </div>

    <div v-if="error" class="mt-3 text-sm text-red-600">{{ error }}</div>
  </div>
</template>

<script>
import api from '@/lib/api'

export default {
  name: 'AdminVendorStatements',
  data() {
    return {
      loading: false,
      actingId: null,
      error: null,
      rows: [],
      pagination: { current_page: 1, last_page: 1, per_page: 15, total: 0 },
      filters: { vendor_id: '', status: '', from: '', to: '' },
      summary: { total: 0, open: 0, closed: 0, paid: 0 }
    }
  },
  methods: {
    money(n, ccy='MAD'){
      const v = Number(n || 0)
      try { return new Intl.NumberFormat(undefined,{style:'currency',currency:ccy,maximumFractionDigits:2}).format(v) }
      catch { return `${v.toFixed(2)} ${ccy}` }
    },
    fmtRange(a,b){ return `${new Date(a).toLocaleDateString()} → ${new Date(b).toLocaleDateString()}` },

    buildParams(page=1){
      const p = { page, per_page: this.pagination.per_page }
      if (this.filters.vendor_id) p.vendor_id = this.filters.vendor_id
      if (this.filters.status)    p.status    = this.filters.status
      if (this.filters.from)      p.from      = this.filters.from
      if (this.filters.to)        p.to        = this.filters.to
      return p
    },

    async fetchStatements(page = 1){
      this.loading = true; this.error = null
      try{
        const { data } = await api.get('/admin/vendor-statements', { params: this.buildParams(page) })
        const list = Array.isArray(data?.data) ? data.data : (Array.isArray(data) ? data : [])
        this.rows = list
        this.pagination = {
          current_page: Number(data?.current_page ?? 1),
          last_page:    Number(data?.last_page ?? 1),
          per_page:     Number(data?.per_page ?? this.pagination.per_page),
          total:        Number(data?.total ?? this.rows.length),
        }
        const s = this.rows.reduce((acc, r) => {
          acc.total++
          if (r.status === 'open') acc.open++
          if (r.status === 'closed') acc.closed++
          if (r.status === 'paid') acc.paid++
          return acc
        }, { total:0, open:0, closed:0, paid:0 })
        this.summary = s
      }catch(e){
        this.error = e?.response?.data?.message || e.message || 'Failed to load statements'
        this.rows = []
        this.pagination = { current_page:1, last_page:1, per_page:15, total:0 }
        this.summary = { total:0, open:0, closed:0, paid:0 }
      }finally{
        this.loading = false
      }
    },

    clearFilters(){
      this.filters = { vendor_id:'', status:'', from:'', to:'' }
      this.rows = []; this.summary = { total:0, open:0, closed:0, paid:0 }
      this.pagination = { current_page:1, last_page:1, per_page:15, total:0 }
    },

    exportResults(){
      if (!this.rows.length) return
      const headers = ['ID','Vendor ID','Vendor','Period Start','Period End','Net','Commission %','Commission Amt','Payout Due','Currency','Status']
      const body = this.rows.map(r => ([
        r.id, r.vendor_id, r.vendor?.shop_name || '',
        r.period_start, r.period_end, r.net_sales, r.commission_rate, r.commission_amount,
        r.payout_due, r.currency, r.status
      ]))
      const csv = [headers, ...body].map(row => row.map(v => {
        const s = String(v ?? '')
        return /[",\n]/.test(s) ? `"${s.replace(/"/g,'""')}"` : s
      }).join(',')).join('\r\n')
      const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' })
      const a = document.createElement('a')
      a.href = URL.createObjectURL(blob)
      a.download = `vendor_statements_${new Date().toISOString().slice(0,16).replace(/[:T]/g,'-')}.csv`
      document.body.appendChild(a); a.click(); a.remove(); URL.revokeObjectURL(a.href)
    },

    openStatementPage(id){

      const url = `${window.location.origin}/admin/statements/${encodeURIComponent(id)}`
      window.open(url, '_blank')
    },
    openVendor(id){
      if (!id) return
      const url = `${window.location.origin}/admin/vendors/${encodeURIComponent(id)}`
      window.open(url, '_blank')
    },

    async closeStatement(id){
      try{
        this.actingId = id
        await api.post(`/admin/vendor-statements/${id}/close`)
        await this.fetchStatements(this.pagination.current_page)
        alert('Statement closed.')
      }catch(e){
        alert(e?.response?.data?.message || e.message || 'Failed to close statement')
      }finally{ this.actingId = null }
    },

    async createPayout(id){
      try{
        this.actingId = id
        const { data: stmt } = await api.get(`/admin/vendor-statements/${id}`)
        const amt = Number(stmt?.remaining_due ?? stmt?.payout_due ?? 0)
        if (!amt || amt <= 0) { alert('Nothing due on this statement.'); return }
        const method = prompt(`Payment method (optional):`, 'bank_transfer')
        const reference = prompt(`Reference (optional):`, `stmt-${id}-${Date.now()}`)
        await api.post(`/admin/vendor-statements/${id}/payouts`, {
          amount: amt, method: method || null, reference: reference || null, notes: null, scheduled_at: null
        })
        await this.fetchStatements(this.pagination.current_page)
        alert('Payout created.')
      }catch(e){
        alert(e?.response?.data?.message || e.message || 'Failed to create payout')
      }finally{ this.actingId = null }
    },

    async markPaid(id){
      try{
        this.actingId = id
        const { data: stmt } = await api.get(`/admin/vendor-statements/${id}`)
        const candidate = (stmt?.payouts || []).find(p => ['pending','processing'].includes(p.status))
        if (!candidate) { alert('No pending/processing payout found for this statement.'); return }
        await api.post(`/admin/vendor-statements/${id}/payouts/${candidate.id}/mark-paid`)
        await this.fetchStatements(this.pagination.current_page)
        alert('Payout marked as paid.')
      }catch(e){
        alert(e?.response?.data?.message || e.message || 'Failed to mark paid')
      }finally{ this.actingId = null }
    },
  },
  mounted(){ this.fetchStatements(1) }
}
</script>
