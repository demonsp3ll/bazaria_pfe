<template>
  <section class="min-h-screen bg-slate-50">
    <!-- Header -->
    <div class="bg-white border-b border-slate-200 sticky top-0 z-10">
      <div class="max-w-7xl mx-auto px-6 py-4">
        <div class="flex items-center justify-between">
          <div class="space-y-1">
            <h1 class="text-3xl font-bold bg-gradient-to-r from-slate-900 to-slate-700 bg-clip-text text-transparent">
              Statement #{{ stmt?.id || 'Loading...' }}
            </h1>
            <div v-if="stmt?.vendor" class="flex items-center gap-2 text-slate-600">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-4m-2 0h-4m-2 0H3m2-16h14a2 2 0 012 2v8M5 5v14h14V7H5z"/>
              </svg>
              <span class="font-medium">{{ stmt.vendor.shop_name }}</span>
              <span class="text-slate-400">•</span>
              <span class="font-mono text-sm">#{{ stmt.vendor_id }}</span>
            </div>
          </div>

          <div class="flex items-center gap-3">
            <router-link
              to="/statements"
              class="flex items-center gap-2 px-4 py-2 text-slate-600 hover:text-slate-900 border border-slate-200 rounded-xl hover:border-slate-300 hover:shadow-sm transition-all duration-200"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
              </svg>
              Back
            </router-link>

            <button
              @click="recompute"
              :disabled="loading"
              class="flex items-center gap-2 px-4 py-2 bg-blue-50 text-blue-700 border border-blue-200 rounded-xl hover:bg-blue-100 hover:border-blue-300 transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed"
            >
              <svg class="w-4 h-4" :class="{ 'animate-spin': loading }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
              </svg>
              Recompute
            </button>

            <button
              @click="closeStmt"
              :disabled="loading || stmt?.status !== 'open'"
              class="flex items-center gap-2 px-4 py-2 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-xl hover:bg-emerald-100 hover:border-emerald-300 transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
              </svg>
              Close Statement
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-6 py-8">
      <div v-if="stmt" class="space-y-8">
        <!-- Financial Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
          <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center justify-between mb-4">
              <div class="p-2 bg-blue-100 rounded-xl">
                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                </svg>
              </div>
              <span :class="getStatusBadge(stmt.status)" class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium border">
                {{ stmt.status }}
              </span>
            </div>
            <div class="space-y-1">
              <p class="text-sm text-slate-600">Period</p>
              <p class="text-lg font-semibold text-slate-900">{{ fmtRange(stmt.period_start, stmt.period_end) }}</p>
            </div>
          </div>

          <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center mb-4">
              <div class="p-2 bg-emerald-100 rounded-xl">
                <svg class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"/>
                </svg>
              </div>
            </div>
            <div class="space-y-1">
              <p class="text-sm text-slate-600">Net Sales</p>
              <p class="text-2xl font-bold text-emerald-600">{{ money(stmt.net_sales, stmt.currency) }}</p>
            </div>
          </div>

          <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center mb-4">
              <div class="p-2 bg-amber-100 rounded-xl">
                <svg class="w-6 h-6 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                </svg>
              </div>
            </div>
            <div class="space-y-1">
              <p class="text-sm text-slate-600">Commission</p>
              <div class="space-y-1">
                <p class="text-lg font-bold text-slate-900">{{ stmt.commission_rate }}%</p>
                <p class="text-sm text-slate-600">{{ money(stmt.commission_amount, stmt.currency) }}</p>
              </div>
            </div>
          </div>

          <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center mb-4">
              <div class="p-2 bg-purple-100 rounded-xl">
                <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v2a2 2 0 002 2z"/>
                </svg>
              </div>
            </div>
            <div class="space-y-2">
              <p class="text-sm text-slate-600">Payout Due</p>
              <p class="text-2xl font-bold text-purple-600">{{ money(stmt.payout_due, stmt.currency) }}</p>
              <div class="text-xs text-slate-500 space-y-1">
                <div>Items total: {{ money(itemsTotal, stmt.currency) }}</div>
                <div>Remaining: {{ money(remainingDue, stmt.currency) }}</div>
              </div>
            </div>
          </div>
        </div>

        <!-- Main Content Grid -->
        <div class="grid lg:grid-cols-3 gap-8">
          <!-- Items Table -->
          <div class="lg:col-span-2">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
              <div class="px-6 py-4 border-b border-slate-100 bg-slate-50">
                <h2 class="text-xl font-semibold text-slate-900">Statement Items</h2>
                <p class="text-sm text-slate-600 mt-1">{{ stmt.items?.length || 0 }} items in this period</p>
              </div>

              <div class="overflow-x-auto">
                <table class="w-full">
                  <thead class="bg-slate-50 border-b border-slate-200">
                    <tr>
                      <th class="px-6 py-4 text-left text-xs font-semibold text-slate-600 uppercase tracking-wide">Type</th>
                      <th class="px-6 py-4 text-left text-xs font-semibold text-slate-600 uppercase tracking-wide">Seller Order</th>
                      <th class="px-6 py-4 text-left text-xs font-semibold text-slate-600 uppercase tracking-wide">Order</th>
                      <th class="px-6 py-4 text-left text-xs font-semibold text-slate-600 uppercase tracking-wide">Item</th>
                      <th class="px-6 py-4 text-left text-xs font-semibold text-slate-600 uppercase tracking-wide">Date</th>
                      <th class="px-6 py-4 text-right text-xs font-semibold text-slate-600 uppercase tracking-wide">Amount</th>
                    </tr>
                  </thead>
                  <tbody class="divide-y divide-slate-100">
                    <tr v-for="item in stmt.items || []" :key="item.id" class="hover:bg-slate-50 transition-colors duration-150">
                      <td class="px-6 py-4">
                        <span :class="getItemTypeBadge(item.type)" class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium border">
                          {{ item.type }}
                        </span>
                      </td>
                      <td class="px-6 py-4 font-mono text-sm text-slate-700">{{ item.seller_order_id || '—' }}</td>
                      <td class="px-6 py-4 font-mono text-sm text-slate-700">{{ item.order_id }}</td>
                      <td class="px-6 py-4 font-mono text-sm text-slate-700">{{ item.order_item_id }}</td>
                      <td class="px-6 py-4 text-sm text-slate-600">{{ fmtDateTime(item.occurred_at) }}</td>
                      <td class="px-6 py-4 text-right font-semibold" :class="item.type === 'refund' ? 'text-red-600' : 'text-slate-900'">
                        {{ money(item.amount, item.currency) }}
                      </td>
                    </tr>
                    <tr v-if="(stmt.items?.length || 0) === 0">
                      <td colspan="6" class="px-6 py-8 text-center text-slate-500">
                        <div class="space-y-2">
                          <svg class="w-8 h-8 mx-auto text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                          </svg>
                          <p>No items in this statement period</p>
                        </div>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- Sidebar -->
          <div class="space-y-6">
            <!-- Payouts Section -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
              <div class="px-6 py-4 border-b border-slate-100 bg-slate-50">
                <h3 class="text-lg font-semibold text-slate-900">Payouts</h3>
                <p class="text-sm text-slate-600 mt-1">{{ stmt.payouts?.length || 0 }} payout(s)</p>
              </div>

              <div class="p-6 space-y-4">
                <div v-for="payout in stmt.payouts || []" :key="payout.id" class="p-4 border border-slate-200 rounded-xl space-y-3">
                  <div class="flex items-center justify-between">
                    <span class="font-mono text-sm text-slate-600">#{{ payout.id }}</span>
                    <span :class="getPayoutStatusBadge(payout.status)" class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium border">
                      {{ payout.status }}
                    </span>
                  </div>

                  <div class="space-y-2">
                    <div class="flex justify-between">
                      <span class="text-sm text-slate-600">Amount:</span>
                      <span class="font-semibold text-slate-900">{{ money(payout.amount, payout.currency) }}</span>
                    </div>
                    <div v-if="payout.method" class="flex justify-between">
                      <span class="text-sm text-slate-600">Method:</span>
                      <span class="text-sm text-slate-700">{{ payout.method }}</span>
                    </div>
                    <div class="flex justify-between">
                      <span class="text-sm text-slate-600">Requested:</span>
                      <span class="text-sm text-slate-700">{{ fmtDate(payout.requested_at) || '—' }}</span>
                    </div>
                  </div>

                  <button
                    @click="markPaid(payout.id)"
                    :disabled="loading || !['pending', 'processing'].includes(payout.status)"
                    class="w-full flex items-center justify-center gap-2 px-4 py-2 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-lg hover:bg-emerald-100 transition-colors duration-200 disabled:opacity-50 disabled:cursor-not-allowed text-sm font-medium"
                  >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    Mark as Paid
                  </button>
                </div>

                <div v-if="(stmt.payouts?.length || 0) === 0" class="py-8 text-center text-slate-500">
                  <svg class="w-8 h-8 mx-auto text-slate-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v2a2 2 0 002 2z"/>
                  </svg>
                  <p class="text-sm">No payouts created yet</p>
                </div>
              </div>
            </div>

            <!-- Create Payout Form -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
              <div class="px-6 py-4 border-b border-slate-100 bg-gradient-to-r from-slate-50 to-slate-100">
                <h3 class="text-lg font-semibold text-slate-900">Create New Payout</h3>
                <p class="text-sm text-slate-600 mt-1">Only available for closed statements</p>
              </div>

              <div class="p-6 space-y-4">
                <div>
                  <label class="block text-sm font-medium text-slate-700 mb-2">Amount</label>
                  <div class="relative">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-500">{{ stmt.currency || 'MAD' }}</span>
                    <input
                      v-model.number="pay.amount"
                      type="number"
                      step="0.01"
                      min="0"
                      placeholder="0.00"
                      class="w-full pl-16 pr-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200"
                    />
                  </div>
                </div>

                <div>
                  <label class="block text-sm font-medium text-slate-700 mb-2">Payment Method</label>
                  <input
                    v-model.trim="pay.method"
                    placeholder="e.g., Bank Transfer, PayPal"
                    class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200"
                  />
                </div>

                <div>
                  <label class="block text-sm font-medium text-slate-700 mb-2">Reference</label>
                  <input
                    v-model.trim="pay.reference"
                    placeholder="Transaction reference"
                    class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200"
                  />
                </div>

                <div>
                  <label class="block text-sm font-medium text-slate-700 mb-2">Scheduled Date</label>
                  <input
                    v-model="pay.scheduled_at"
                    type="datetime-local"
                    class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200"
                  />
                </div>

                <div>
                  <label class="block text-sm font-medium text-slate-700 mb-2">Notes</label>
                  <textarea
                    v-model="pay.notes"
                    rows="3"
                    placeholder="Optional notes about this payout..."
                    class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200 resize-none"
                  ></textarea>
                </div>

                <button
                  @click="createPayout"
                  :disabled="loading || stmt.status !== 'closed' || !pay.amount"
                  class="w-full flex items-center justify-center gap-2 px-6 py-3 bg-gradient-to-r from-blue-600 to-blue-700 text-white font-semibold rounded-xl hover:from-blue-700 hover:to-blue-800 focus:ring-4 focus:ring-blue-200 transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                  </svg>
                  Create Payout
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Loading State -->
      <div v-if="loading && !stmt" class="flex items-center justify-center py-16">
        <div class="text-center space-y-4">
          <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto">
            <svg class="w-8 h-8 text-blue-600 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
            </svg>
          </div>
          <div>
            <h3 class="text-lg font-semibold text-slate-900">Loading Statement</h3>
            <p class="text-slate-600">Please wait while we fetch the details...</p>
          </div>
        </div>
      </div>

      <!-- Error State -->
      <div v-if="error && !stmt" class="flex items-center justify-center py-16">
        <div class="text-center space-y-4">
          <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto">
            <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
          </div>
          <div>
            <h3 class="text-lg font-semibold text-slate-900">Failed to Load</h3>
            <p class="text-slate-600">{{ error }}</p>
          </div>
          <button @click="load" class="px-6 py-2 bg-blue-600 text-white rounded-xl hover:bg-blue-700 transition-colors duration-200">
            Try Again
          </button>
        </div>
      </div>
    </div>

    <!-- Toast Messages -->
    <div class="fixed bottom-6 right-6 z-50 space-y-2">
      <div v-if="msg" class="flex items-center gap-3 p-4 bg-emerald-50 border border-emerald-200 rounded-xl shadow-lg max-w-sm">
        <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <span class="text-emerald-700 font-medium">{{ msg }}</span>
      </div>

      <div v-if="error && stmt" class="flex items-center gap-3 p-4 bg-red-50 border border-red-200 rounded-xl shadow-lg max-w-sm">
        <svg class="w-5 h-5 text-red-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <span class="text-red-700 font-medium">{{ error }}</span>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/lib/api'

const route = useRoute()
const stmt = ref(null)
const loading = ref(false)
const error = ref(null)
const msg = ref('')

const itemsTotal = ref(0)
const remainingDue = ref(0)

const pay = ref({
  amount: null,
  method: '',
  reference: '',
  scheduled_at: '',
  notes: ''
})

function fmtRange(a, b) {
  const start = new Date(a).toLocaleDateString('en-US', { month: 'short', day: 'numeric' })
  const end = new Date(b).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
  return `${start} → ${end}`
}

function fmtDateTime(s) {
  return s ? new Date(s).toLocaleDateString('en-US', {
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  }) : '—'
}

function fmtDate(s) {
  return s ? new Date(s).toLocaleDateString('en-US', {
    month: 'short',
    day: 'numeric'
  }) : '—'
}

function money(n, ccy = 'MAD') {
  const v = Number(n || 0)
  try {
    return new Intl.NumberFormat(undefined, {
      style: 'currency',
      currency: ccy,
      maximumFractionDigits: 2
    }).format(v)
  } catch {
    return `${v.toFixed(2)} ${ccy}`
  }
}

function getStatusBadge(status) {
  const badges = {
    open: 'bg-blue-100 text-blue-800 border-blue-200',
    closed: 'bg-slate-100 text-slate-800 border-slate-200',
    paid: 'bg-emerald-100 text-emerald-800 border-emerald-200'
  }
  return badges[status] || 'bg-slate-100 text-slate-800 border-slate-200'
}

function getItemTypeBadge(type) {
  const badges = {
    sale: 'bg-emerald-100 text-emerald-800 border-emerald-200',
    refund: 'bg-red-100 text-red-800 border-red-200',
    commission: 'bg-amber-100 text-amber-800 border-amber-200'
  }
  return badges[type] || 'bg-slate-100 text-slate-800 border-slate-200'
}

function getPayoutStatusBadge(status) {
  const badges = {
    pending: 'bg-amber-100 text-amber-800 border-amber-200',
    processing: 'bg-blue-100 text-blue-800 border-blue-200',
    paid: 'bg-emerald-100 text-emerald-800 border-emerald-200',
    failed: 'bg-red-100 text-red-800 border-red-200'
  }
  return badges[status] || 'bg-slate-100 text-slate-800 border-slate-200'
}

async function load() {
  try {
    loading.value = true
    error.value = null
    msg.value = ''

    const { data } = await api.get(`/admin/vendor-statements/${route.params.id}`)
    stmt.value = data
    itemsTotal.value = Number(data.items_total || 0)
    remainingDue.value = Number(data.remaining_due || 0)
  } catch (e) {
    error.value = e?.response?.data?.message || e.message || 'Failed to load statement'
  } finally {
    loading.value = false
  }
}

async function recompute() {
  try {
    loading.value = true
    error.value = null
    msg.value = ''

    const { data } = await api.post(`/admin/vendor-statements/${stmt.value.id}/recompute`)
    msg.value = data.message || 'Statement recomputed successfully'
    await load()


    setTimeout(() => { msg.value = '' }, 5000)
  } catch (e) {
    error.value = e?.response?.data?.message || e.message || 'Failed to recompute statement'
  } finally {
    loading.value = false
  }
}

async function closeStmt() {
  try {
    loading.value = true
    error.value = null
    msg.value = ''

    const { data } = await api.post(`/admin/vendor-statements/${stmt.value.id}/close`)
    msg.value = data.message || 'Statement closed successfully'
    await load()


    setTimeout(() => { msg.value = '' }, 5000)
  } catch (e) {
    error.value = e?.response?.data?.message || e.message || 'Failed to close statement'
  } finally {
    loading.value = false
  }
}

async function createPayout() {
  try {
    loading.value = true
    error.value = null
    msg.value = ''

    await api.post(`/admin/vendor-statements/${stmt.value.id}/payouts`, {
      amount: pay.value.amount,
      method: pay.value.method || null,
      reference: pay.value.reference || null,
      scheduled_at: pay.value.scheduled_at || null,
      notes: pay.value.notes || null,
    })

    msg.value = 'Payout created successfully'
    pay.value = { amount: null, method: '', reference: '', scheduled_at: '', notes: '' }
    await load()


    setTimeout(() => { msg.value = '' }, 5000)
  } catch (e) {
    error.value = e?.response?.data?.message || e.message || 'Failed to create payout'
  } finally {
    loading.value = false
  }
}

async function markPaid(payoutId) {
  try {
    loading.value = true
    error.value = null
    msg.value = ''

    const { data } = await api.post(`/admin/vendor-statements/${stmt.value.id}/payouts/${payoutId}/mark-paid`)
    msg.value = data.message || 'Payout marked as paid'
    await load()


    setTimeout(() => { msg.value = '' }, 5000)
  } catch (e) {
    error.value = e?.response?.data?.message || e.message || 'Failed to mark payout as paid'
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>

<style scoped>

input:focus, textarea:focus, select:focus {
  outline: none;
  box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}


.hover\:shadow-lg:hover {
  box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
}


tbody tr:hover {
  background-color: rgb(248 250 252);
}


@supports not (background-clip: text) {
  .bg-clip-text {
    color: #0f172a;
  }
}


.overflow-x-auto::-webkit-scrollbar {
  height: 6px;
}

.overflow-x-auto::-webkit-scrollbar-track {
  background: #f1f5f9;
  border-radius: 3px;
}

.overflow-x-auto::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 3px;
}

.overflow-x-auto::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}


@keyframes slideInRight {
  from {
    transform: translateX(100%);
    opacity: 0;
  }
  to {
    transform: translateX(0);
    opacity: 1;
  }
}

.fixed.bottom-6.right-6 > div {
  animation: slideInRight 0.3s ease-out;
}
</style>
