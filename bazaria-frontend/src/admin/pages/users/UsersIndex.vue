<template>
  <div class="p-6 bg-white rounded-lg shadow-sm">
    <!-- Header -->
    <div class="mb-2">
      <h2 class="text-2xl font-bold text-gray-900 mb-2">Users Management</h2>
      <p class="text-gray-600">Search and manage buyers, vendors, and admins</p>
    </div>

    <!-- Alerts -->
    <div v-if="uiError" class="mb-4 p-3 rounded border border-red-200 bg-red-50 text-red-700 text-sm">{{ uiError }}</div>
    <div v-if="uiSuccess" class="mb-4 p-3 rounded border border-green-200 bg-green-50 text-green-700 text-sm">{{ uiSuccess }}</div>

    <!-- Filters -->
    <div class="bg-gray-50 p-4 rounded-lg mb-6">
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
        <div class="lg:col-span-2">
          <label class="block text-sm font-medium text-gray-700 mb-1">Search Users</label>
          <input v-model="filters.search" type="text" placeholder="Name, email, or phone…"
            @keyup.enter="onSearchClick"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Role</label>
          <select v-model="filters.role"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            <option value="">All Roles</option>
            <option value="buyer">Buyer</option>
            <option value="vendor">Vendor</option>
            <option value="admin">Admin</option>
          </select>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
          <select v-model="filters.status"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            <option value="">All Statuses</option>
            <option value="active">Active</option>
            <option value="suspended">Suspended</option>
            <option value="banned">Banned</option>
          </select>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-4 lg:grid-cols-6 gap-4 mb-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Email Verified</label>
          <select v-model="filters.email_verified"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            <option value="">All</option>
            <option value="1">Verified only</option>
            <option value="0">Unverified only</option>
          </select>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">From</label>
          <input v-model="filters.from" type="date" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">To</label>
          <input v-model="filters.to" type="date" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Sort By</label>
          <select v-model="filters.sort"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            <option value="created_desc">Newest</option>
            <option value="created_asc">Oldest</option>
            <option value="name_asc">Name A→Z</option>
            <option value="email_asc">Email A→Z</option>
          </select>
        </div>
        <div class="flex items-end">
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

      <div class="flex flex-wrap items-center gap-3">
        <button @click="onSearchClick" :disabled="loading"
          class="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700 disabled:opacity-50 flex items-center gap-2">
          <svg v-if="loading" class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
          </svg>
          Search Users
        </button>
        <button @click="exportCsvCurrentPage" :disabled="loading || !results.users.length"
          class="bg-emerald-600 text-white px-6 py-2 rounded-md hover:bg-emerald-700 disabled:opacity-50"
          title="Export current page to CSV">Export CSV</button>
        <button @click="clearFilters" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-300">
          Clear Filters
        </button>
      </div>
    </div>

    <!-- Quick Stats -->
    <div v-if="hasResults" class="grid grid-cols-2 md:grid-cols-6 gap-4 mb-6">
      <div class="bg-blue-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-blue-600">{{ results.total }}</div>
        <div class="text-sm text-blue-800">Total Users</div>
      </div>
      <div class="bg-green-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-green-600">{{ results.active }}</div>
        <div class="text-sm text-green-800">Active</div>
      </div>
      <div class="bg-yellow-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-yellow-600">{{ results.suspended }}</div>
        <div class="text-sm text-yellow-800">Suspended</div>
      </div>
      <div class="bg-red-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-red-600">{{ results.banned }}</div>
        <div class="text-sm text-red-800">Banned</div>
      </div>
      <div class="bg-purple-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-purple-600">{{ results.vendors }}</div>
        <div class="text-sm text-purple-800">Vendors</div>
      </div>
      <div class="bg-orange-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-orange-600">{{ results.admins }}</div>
        <div class="text-sm text-orange-800">Admins</div>
      </div>
    </div>

    <!-- Empty States -->
    <div v-if="!hasResults && !loading && !hasSearched" class="text-center py-12">
      <div class="mx-auto h-24 w-24 text-gray-400 mb-4"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg></div>
      <h3 class="text-lg font-medium text-gray-900 mb-2">Search Users</h3>
      <p class="text-gray-600">Use filters above to find and manage users</p>
    </div>
    <div v-if="!hasResults && !loading && hasSearched" class="text-center py-12">
      <div class="mx-auto h-24 w-24 text-gray-400 mb-4"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9.172 16.172a4 4 0 015.656 0M9 12h6m-6-4h6m2 5.291A7.962 7.962 0 0118 12M6 20.09A7.962 7.962 0 016 12a8 8 0 1116 0 8 8 0 01-16 0z"/></svg></div>
      <h3 class="text-lg font-medium text-gray-900 mb-2">No users found</h3>
      <p class="text-gray-600">Adjust your search criteria</p>
    </div>

    <!-- Results Table -->
    <div v-if="hasResults" class="bg-white rounded-lg border overflow-x-auto">
      <div class="p-4 border-b flex items-center justify-between">
        <h3 class="text-lg font-medium text-gray-900">Search Results ({{ results.total }})</h3>
        <div class="text-sm text-gray-500">Page {{ page }} of {{ lastPage }}</div>
      </div>
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">ID</th>
            <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Name</th>
            <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Email</th>
            <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Phone</th>
            <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Role</th>
            <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Status</th>
            <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Vendors</th>
            <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Orders</th>
            <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Joined</th>
            <th class="px-4 py-2 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Actions</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-100">
          <tr v-for="u in results.users" :key="u.id" class="hover:bg-gray-50">
            <td class="px-4 py-2 text-sm text-gray-700 font-mono">{{ u.id }}</td>
            <td class="px-4 py-2 text-sm text-gray-900">{{ (u.first_name||'') + ' ' + (u.last_name||'') }}</td>
            <td class="px-4 py-2 text-sm text-gray-700">{{ u.email }}</td>
            <td class="px-4 py-2 text-sm text-gray-700">{{ u.phone || '—' }}</td>
            <td class="px-4 py-2 text-sm text-gray-700"><span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100">{{ u.role }}</span></td>
            <td class="px-4 py-2 text-sm">
              <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium" :class="statusClass(u.status)">{{ u.status }}</span>
            </td>
            <td class="px-4 py-2 text-sm text-gray-700">{{ u.vendors_owned ?? 0 }}</td>
            <td class="px-4 py-2 text-sm text-gray-700">{{ u.orders_count ?? 0 }}</td>
            <td class="px-4 py-2 text-sm text-gray-700">{{ formatDate(u.created_at) }}</td>
            <td class="px-4 py-2 text-right">
              <div class="inline-flex items-center gap-2">
                <button class="px-3 py-1.5 text-sm rounded border border-gray-300 hover:bg-gray-50" @click.stop="goShow(u)" :disabled="loading">View</button>
                <div class="relative">
                  <button class="px-3 py-1.5 text-sm rounded border border-gray-300 hover:bg-gray-50" @click.stop="toggleMenu(u.id)" :aria-expanded="openMenuId === u.id" aria-haspopup="true">Actions ▾</button>
                  <div v-if="openMenuId === u.id" @click.stop @keydown.esc="closeMenu" class="absolute right-0 mt-2 w-56 bg-white border border-gray-200 rounded-md shadow-lg z-10">
                    <div class="py-1">
                      <button class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50" @click.stop="goShow(u)">Open details</button>
                      <div class="my-1 border-t border-gray-100"></div>
                      <button class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50" @click.stop="quickStatus(u,'active')">Mark Active</button>
                      <button class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50 text-amber-700" @click.stop="quickStatus(u,'suspended')">Suspend</button>
                      <button class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50 text-red-700" @click.stop="quickStatus(u,'banned')">Ban</button>
                    </div>
                  </div>
                </div>
              </div>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Pagination -->
      <div class="p-4 border-t flex items-center justify-between">
        <div class="text-sm text-gray-600">Showing <span class="font-medium">{{ pageFrom }}</span> to <span class="font-medium">{{ pageTo }}</span> of <span class="font-medium">{{ results.total }}</span> results</div>
        <div class="flex items-center gap-2">
          <button class="px-3 py-1.5 border rounded-md text-sm" :class="page<=1 ? 'text-gray-400 border-gray-200 cursor-not-allowed':'hover:bg-gray-50'" :disabled="page<=1 || loading" @click="goPrev">‹ Prev</button>
          <input type="number" class="w-16 px-2 py-1 border rounded-md text-sm" :min="1" :max="lastPage" v-model.number="pageInput" @keyup.enter="jumpToPage" />
          <span class="text-sm text-gray-600">/ {{ lastPage }}</span>
          <button class="px-3 py-1.5 border rounded-md text-sm" :class="page>=lastPage ? 'text-gray-400 border-gray-200 cursor-not-allowed':'hover:bg-gray-50'" :disabled="page>=lastPage || loading" @click="goNext">Next ›</button>
        </div>
      </div>
    </div>

    <!-- Slide-over User panel -->
    <div v-if="panel.open" class="fixed inset-0 z-[60] flex" aria-modal="true" role="dialog">
      <div class="flex-1 bg-black/30" @click="closePanel"></div>
      <div class="w-full max-w-[900px] h-full bg-white shadow-xl overflow-auto">
        <div class="border-b p-4 flex items-center justify-between">
          <div>
            <h3 class="text-lg font-semibold">User #{{ panel.user?.id || panel.id }}</h3>
            <div class="text-sm text-gray-500" v-if="panel.user">
              {{ panel.user.first_name }} {{ panel.user.last_name }} • {{ panel.user.email }}
            </div>
          </div>
          <div class="flex items-center gap-2">
            <button class="text-sm px-3 py-1.5 rounded border" @click="closePanel">Close</button>
          </div>
        </div>

        <div class="p-4">
          <div v-if="panel.loading" class="py-12 text-center text-gray-600">Loading…</div>
          <div v-else-if="panel.error" class="p-3 bg-red-50 border border-red-200 rounded text-red-700 text-sm">{{ panel.error }}</div>
          <div v-else-if="panel.user" class="space-y-6">
            <!-- Quick Actions -->
            <div class="bg-white rounded-lg shadow border p-4">
              <div class="flex items-center justify-between mb-4">
                <div class="text-xl font-semibold">Quick Actions</div>
                <div class="flex items-center gap-2">
                  <span class="text-sm text-gray-500">Current Status:</span>
                  <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium" :class="statusClass(panel.user.status)">{{ panel.user.status }}</span>
                </div>
              </div>
              <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2">
                  <label class="block text-sm font-medium text-gray-700 mb-2">Change Status</label>
                  <select v-model="panel.state.newStatus" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Select new status…</option>
                    <option value="active">Active</option>
                    <option value="suspended">Suspended</option>
                    <option value="banned">Banned</option>
                  </select>
                  <textarea v-model="panel.state.note" rows="3" class="w-full mt-2 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Optional note about this change…"></textarea>
                </div>
                <div class="flex flex-col justify-end">
                  <button @click="panelUpdateStatus" :disabled="!panel.state.newStatus || panel.state.updating" class="w-full bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 disabled:opacity-50 flex items-center justify-center">
                    <svg v-if="panel.state.updating" class="animate-spin -ml-1 mr-3 h-4 w-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/></svg>
                    Update Status
                  </button>
                  <div v-if="panel.state.updateMessage" class="mt-2 text-sm text-green-600">{{ panel.state.updateMessage }}</div>
                  <div v-if="panel.state.updateError" class="mt-2 text-sm text-red-600">{{ panel.state.updateError }}</div>
                </div>
              </div>
            </div>

            <!-- Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
              <div class="lg:col-span-2 space-y-6">
                <!-- Profile -->
                <div class="bg-white rounded-lg shadow border p-4">
                  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                      <label class="block text-sm font-medium text-gray-700">Name</label>
                      <p class="mt-1 text-sm text-gray-900">{{ panel.user.first_name }} {{ panel.user.last_name }}</p>
                    </div>
                    <div>
                      <label class="block text-sm font-medium text-gray-700">Email</label>
                      <p class="mt-1 text-sm text-gray-900">{{ panel.user.email }}</p>
                    </div>
                    <div>
                      <label class="block text-sm font-medium text-gray-700">Phone</label>
                      <p class="mt-1 text-sm text-gray-900">{{ panel.user.phone || '—' }}</p>
                    </div>
                    <div>
                      <label class="block text-sm font-medium text-gray-700">Role</label>
                      <p class="mt-1 text-sm text-gray-900">{{ panel.user.role }}</p>
                    </div>
                    <div>
                      <label class="block text-sm font-medium text-gray-700">Email Verified</label>
                      <p class="mt-1 text-sm text-gray-900">{{ panel.user.email_verified_at ? formatDate(panel.user.email_verified_at) : 'No' }}</p>
                    </div>
                  </div>
                </div>

                <!-- Vendors owned (shops) -->
                <div class="bg-white rounded-lg shadow border p-4">
                  <div class="flex items-center justify-between mb-3">
                    <div class="font-semibold">Vendors (shops)</div>
                    <span class="text-xs text-gray-500" v-if="(panel.user.vendors||[]).length">{{ (panel.user.vendors||[]).length }} shop(s)</span>
                  </div>
                  <div v-if="(panel.user.vendors||[]).length" class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                      <thead class="bg-gray-50">
                        <tr>
                          <th class="px-3 py-2 text-left font-semibold text-gray-600 uppercase text-xs">ID</th>
                          <th class="px-3 py-2 text-left font-semibold text-gray-600 uppercase text-xs">Shop</th>
                          <th class="px-3 py-2 text-left font-semibold text-gray-600 uppercase text-xs">Status</th>
                          <th class="px-3 py-2 text-left font-semibold text-gray-600 uppercase text-xs">Products</th>
                        </tr>
                      </thead>
                      <tbody class="divide-y divide-gray-100">
                        <tr v-for="v in panel.user.vendors" :key="v.id">
                          <td class="px-3 py-2 font-mono">{{ v.id }}</td>
                          <td class="px-3 py-2">{{ v.shop_name || '—' }}</td>
                          <td class="px-3 py-2"><span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium" :class="statusClass(v.status)">{{ v.status }}</span></td>
                          <td class="px-3 py-2">{{ v.products_count ?? '—' }}</td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                  <div v-else class="text-sm text-gray-600">No vendors owned.</div>
                </div>
              </div>

              <!-- Sidebar -->
              <div class="space-y-6">
                <div class="bg-white rounded-lg shadow border p-4">
                  <div class="font-semibold mb-2">Stats</div>
                  <div class="space-y-2 text-sm">
                    <div class="flex justify-between"><span class="text-gray-600">Orders</span><span class="font-semibold text-gray-900">{{ panel.user.orders_count || 0 }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-600">Refund requests</span><span class="font-semibold text-gray-900">{{ panel.user.refund_requests_count || 0 }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-600">Total spent</span><span class="font-semibold text-gray-900">{{ formatMoney(panel.user.total_spent || 0, panel.user.currency || 'MAD') }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-600">Joined</span><span class="font-semibold text-gray-900">{{ formatDate(panel.user.created_at) }}</span></div>
                  </div>
                </div>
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

export default {
  name: 'AdminUsersSearch',
  data(){
    return {
      loading:false,
      hasSearched:false,
      uiError:'', uiSuccess:'',
      page:1, pageInput:1, perPage:20, lastPage:1,
      resultsMeta:{from:null,to:null},
      filters:{
        search:'', role:'', status:'', email_verified:'',
        from:'', to:'', sort:'created_desc'
      },
      results:{
        total:0, active:0, suspended:0, banned:0, vendors:0, admins:0,
        users:[]
      },

      openMenuId:null,

      panel:{
        open:false, id:null, loading:false, error:'',
        user:null,
        state:{ newStatus:'', note:'', updating:false, updateMessage:'', updateError:'' }
      }
    }
  },
  computed:{
    hasResults(){ return this.results.total>0 },
    pageFrom(){ return this.resultsMeta.from ?? (this.hasResults?1:0) },
    pageTo(){ if(this.resultsMeta.to!=null) return this.resultsMeta.to; return this.hasResults?this.results.users.length:0 }
  },
  watch:{
    perPage(){ this.page=1; this.pageInput=1; this.searchUsers() },
    '$route.query.show': { immediate:true, handler(val){ const id=Number(val); if(Number.isFinite(id)&&id>0){ this.openPanel(id) } else { this.closePanel(false) } } }
  },
  methods:{

    statusClass(s){
      const k=(s||'').toLowerCase()
      if(k==='active') return 'bg-green-100 text-green-800'
      if(k==='pending') return 'bg-yellow-100 text-yellow-800'
      if(k==='suspended'||k==='banned') return 'bg-red-100 text-red-800'
      return 'bg-gray-100 text-gray-700'
    },
    formatDate(dt){ if(!dt) return '—'; try{ const d=new Date(dt); if(Number.isNaN(d.getTime())) return dt; return d.toLocaleString() } catch { return dt } },
    formatMoney(n,c='MAD'){ const v=Number(n)||0; try{ return new Intl.NumberFormat(undefined,{style:'currency',currency:c,maximumFractionDigits:2}).format(v) }catch{ return v.toFixed(2)+' '+c } },


    exportCsvCurrentPage(){
      const rows=this.results.users||[]
      if(!rows.length){ this.uiError='Nothing to export. Try a search first.'; return }
      const headers=['ID','First name','Last name','Email','Phone','Role','Status','Vendors','Orders','Refunds','Email verified','Joined']
      const body=rows.map(u=>[
        u.id, u.first_name||'', u.last_name||'', u.email||'', u.phone||'', u.role||'', u.status||'',
        u.vendors_owned??0, u.orders_count??0, u.refund_requests_count??0,
        u.email_verified_at ? 'Yes' : 'No',
        u.created_at||''
      ])
      const csv=[headers,...body].map(r=>r.map(this.csvEscape).join(',')).join('\r\n')
      const blob=new Blob([csv],{type:'text/csv;charset=utf-8;'})
      const ts=new Date().toISOString().replace(/[:T]/g,'-').slice(0,16)
      const filename=`users_page_${this.page}_${ts}.csv`
      if(window.navigator && window.navigator.msSaveOrOpenBlob){ window.navigator.msSaveOrOpenBlob(blob, filename) }
      else { const link=document.createElement('a'); link.href=URL.createObjectURL(blob); link.setAttribute('download',filename); document.body.appendChild(link); link.click(); document.body.removeChild(link); URL.revokeObjectURL(link.href) }
      this.uiSuccess=`Exported ${rows.length} row(s) to ${filename}`
    },
    csvEscape(val){ if(val===null||val===undefined) return ''; const s=String(val).replace(/\r\n/g,'\n').replace(/\r/g,'\n'); return /[",\n]/.test(s) ? '"'+s.replace(/"/g,'""')+'"' : s },


    buildParams(){
      const str=v=> (v && String(v).trim().length ? String(v).trim() : undefined)
      return {
        q: str(this.filters.search),
        role: str(this.filters.role),
        status: str(this.filters.status),
        email_verified: (this.filters.email_verified==='0'||this.filters.email_verified==='1') ? this.filters.email_verified : undefined,
        from: str(this.filters.from),
        to: str(this.filters.to),
        sort: str(this.filters.sort),
        per_page: this.perPage,
        page: this.page
      }
    },


    async searchUsers(){
      this.loading=true; this.hasSearched=true; this.uiError=''; this.uiSuccess=''
      try{
        const params=this.buildParams()
        const { data } = await api.get('/admin/users/search', { params })
        const rows = Array.isArray(data?.data) ? data.data : (Array.isArray(data)?data:[])
        const total=Number(data?.total ?? rows.length)
        const current=Number(data?.current_page ?? this.page)
        const last=Number(data?.last_page ?? 1)
        const from=data?.from ?? null
        const to=data?.to ?? null
        const counts=rows.reduce((acc,u)=>{ const s=(u?.status||'').toLowerCase(); if(s==='active') acc.active++; else if(s==='suspended') acc.suspended++; else if(s==='banned') acc.banned++; if((u?.role||'').toLowerCase()==='vendor') acc.vendors++; if((u?.role||'').toLowerCase()==='admin') acc.admins++; return acc }, {active:0,suspended:0,banned:0,vendors:0,admins:0})
        this.results={ total, ...counts, users: rows }
        this.lastPage=Math.max(1,last); this.page=Math.min(Math.max(1,current),this.lastPage); this.pageInput=this.page; this.resultsMeta={from,to}
      }catch(e){
        console.error('Users search failed:', e)
        this.uiError = e?.response?.data?.message || 'Search failed. Check server logs.'
        this.results={ total:0, active:0, suspended:0, banned:0, vendors:0, admins:0, users:[] }
        this.lastPage=1; this.resultsMeta={from:null,to:null}
      } finally { this.loading=false }
    },
    onSearchClick(){ this.page=1; this.pageInput=1; this.searchUsers() },


    goPrev(){ if(this.page<=1) return; this.page-=1; this.pageInput=this.page; this.searchUsers() },
    goNext(){ if(this.page>=this.lastPage) return; this.page+=1; this.pageInput=this.page; this.searchUsers() },
    jumpToPage(){ let p=Number(this.pageInput||1); if(Number.isNaN(p)) p=1; p=Math.min(Math.max(1,p),this.lastPage); if(p===this.page) return; this.page=p; this.searchUsers() },


    toggleMenu(id){ this.uiError=''; this.uiSuccess=''; this.openMenuId = this.openMenuId===id ? null : id },
    closeMenu(){ this.openMenuId=null },


    goShow(u){ this.$router.replace({ query: { ...this.$route.query, show: u.id } }) },
    async openPanel(id){
      if(this.panel.id===id && this.panel.open) return
      this.panel.open=true; this.panel.id=id; this.panel.loading=true; this.panel.error=''; this.panel.user=null
      this.panel.state={ newStatus:'', note:'', updating:false, updateMessage:'', updateError:'' }
      try{
        const { data } = await api.get(`/admin/users/${id}`)
        const vendors = Array.isArray(data?.vendors) ? data.vendors : []
        this.panel.user = { ...data, vendors }
        this.panel.state.newStatus = data.status
      }catch(e){
        console.error('Failed to load user:', e)
        this.panel.error = e?.response?.data?.message || 'Failed to load user'
      }finally{ this.panel.loading=false; document.addEventListener('keydown', this.onEsc, { once:false }) }
    },
    closePanel(updateRoute=true){ this.panel.open=false; this.panel.id=null; this.panel.user=null; this.panel.error=''; this.panel.loading=false; document.removeEventListener('keydown', this.onEsc); if(updateRoute){ const q={...this.$route.query}; delete q.show; this.$router.replace({ query:q }) } },
    onEsc(e){ if(e.key==='Escape') this.closePanel() },


    async quickStatus(u, status){
      if(!u?.id) return
      const pretty=status.charAt(0).toUpperCase()+status.slice(1)
      const ok=window.confirm(`Set user #${u.id} to "${pretty}"?`)
      if(!ok) return
      try{ await api.patch(`/admin/users/${u.id}/status`, { status })
        const row=this.results.users.find(r=>r.id===u.id); if(row) row.status=status
        this.uiSuccess=`User #${u.id} set to ${status}.`; this.closeMenu()
      }catch(e){ console.error('Status change failed:', e); this.uiError = e?.response?.data?.message || 'Failed to change status' }
    },

    async panelUpdateStatus(){
      const id=this.panel.user?.id; const next=this.panel.state.newStatus; if(!id||!next||this.panel.state.updating) return
      const confirmed=window.confirm(`Change user status to "${next}"?`+(this.panel.state.note?`\n\nNote: ${this.panel.state.note}`:''))
      if(!confirmed) return
      this.panel.state.updating=true; this.panel.state.updateMessage=''; this.panel.state.updateError=''
      try{
        const { data } = await api.patch(`/admin/users/${id}/status`, { status: next, note: this.panel.state.note || null })
        this.panel.user.status=next; this.panel.state.updateMessage = data?.message || 'Status updated'; this.panel.state.note=''
        const row=this.results.users.find(r=>r.id===id); if(row) row.status=next
        setTimeout(()=>{ this.panel.state.updateMessage='' }, 3000)
      }catch(err){ console.error('Failed to update status:', err); this.panel.state.updateError = err?.response?.data?.message || 'Failed to update status' }
      finally{ this.panel.state.updating=false }
    },


    clearFilters(){
      this.page=1; this.pageInput=1
      this.filters={ search:'', role:'', status:'', email_verified:'', from:'', to:'', sort:'created_desc' }
      this.results={ total:0, active:0, suspended:0, banned:0, vendors:0, admins:0, users:[] }
      this.lastPage=1; this.resultsMeta={from:null,to:null}; this.hasSearched=false; this.uiError=''; this.uiSuccess=''
      this.closePanel()
    }
  },
  async mounted(){ document.addEventListener('click', this.closeMenu); },
  beforeUnmount(){ document.removeEventListener('click', this.closeMenu); document.removeEventListener('keydown', this.onEsc) }
}
</script>
