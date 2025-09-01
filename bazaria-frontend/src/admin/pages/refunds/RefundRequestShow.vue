<template>
  <section class="max-w-5xl mx-auto p-6 space-y-8">
    <!-- Header -->
    <div class="flex items-center justify-between">
      <div class="space-y-1">
        <h1 class="text-3xl font-bold bg-gradient-to-r from-slate-900 to-slate-700 bg-clip-text text-transparent">
          Refund Request
        </h1>
        <p class="text-slate-500 font-medium">#{{ row?.id || 'Loading...' }}</p>
      </div>
      <router-link
        to="/refunds"
        class="group flex items-center gap-2 px-6 py-3 bg-white border border-slate-200 rounded-xl hover:border-slate-300 hover:shadow-lg transition-all duration-200 font-medium text-slate-700 hover:text-slate-900"
      >
        <svg class="w-4 h-4 group-hover:-translate-x-0.5 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Back to Refunds
      </router-link>
    </div>

    <!-- Main Content -->
    <div v-if="row" class="grid lg:grid-cols-3 gap-8">
      <!-- Refund Details -->
      <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
          <div class="px-6 py-4 border-b border-slate-100 bg-slate-50">
            <h2 class="text-lg font-semibold text-slate-900">Refund Details</h2>
          </div>

          <div class="p-6 grid sm:grid-cols-2 gap-6">
            <div class="space-y-4">
              <div>
                <label class="text-xs font-medium text-slate-500 uppercase tracking-wide">Order Information</label>
                <div class="mt-1 font-mono text-slate-900 bg-slate-50 px-3 py-2 rounded-lg border">
                  {{ row.order_id || '—' }} / item {{ row.order_item_id || '—' }}
                </div>
              </div>

              <div>
                <label class="text-xs font-medium text-slate-500 uppercase tracking-wide">Amount</label>
                <div class="mt-1 text-2xl font-bold text-slate-900">
                  {{ money(row.amount, row.currency || 'MAD') }}
                </div>
              </div>
            </div>

            <div class="space-y-4">
              <div>
                <label class="text-xs font-medium text-slate-500 uppercase tracking-wide">Status</label>
                <div class="mt-1">
                  <span :class="getStatusBadge(row.status)" class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium">
                    <span :class="getStatusDot(row.status)" class="w-2 h-2 rounded-full mr-2"></span>
                    {{ row.status }}
                  </span>
                </div>
              </div>

              <div>
                <label class="text-xs font-medium text-slate-500 uppercase tracking-wide">Date Requested</label>
                <div class="mt-1 text-slate-700">
                  {{ formatDate(row.created_at) || '—' }}
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Reason Section -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
          <div class="px-6 py-4 border-b border-slate-100 bg-slate-50">
            <h3 class="text-lg font-semibold text-slate-900">Refund Reason</h3>
          </div>
          <div class="p-6">
            <div class="text-slate-700 leading-relaxed whitespace-pre-wrap">
              {{ row.reason || 'No reason provided' }}
            </div>
          </div>
        </div>
      </div>

      <!-- Actions Panel -->
      <div class="space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
          <div class="px-6 py-4 border-b border-slate-100 bg-slate-50">
            <h3 class="text-lg font-semibold text-slate-900">Update Status</h3>
          </div>

          <div class="p-6 space-y-4">
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-2">New Status</label>
              <select
                v-model="nextStatus"
                class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200 bg-white"
              >
                <option disabled value="">Choose status...</option>
                <option value="approved">✅ Approve</option>
                <option value="rejected">❌ Reject</option>
                <option value="pending">⏳ Back to pending</option>
              </select>
            </div>

            <div>
              <label class="block text-sm font-medium text-slate-700 mb-2">Internal Note</label>
              <textarea
                v-model="note"
                rows="4"
                class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200 resize-none"
                placeholder="Add an internal note about this decision..."
              ></textarea>
            </div>

            <button
              @click="save"
              :disabled="saving || !nextStatus || nextStatus === row.status"
              class="w-full flex items-center justify-center gap-2 px-6 py-3 bg-gradient-to-r from-blue-600 to-blue-700 text-white font-semibold rounded-xl hover:from-blue-700 hover:to-blue-800 focus:ring-4 focus:ring-blue-200 transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:from-blue-600 disabled:hover:to-blue-700"
            >
              <svg v-if="saving" class="w-4 h-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
              </svg>
              <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
              </svg>
              {{ saving ? 'Updating...' : 'Update Refund' }}
            </button>

            <!-- Success/Error Messages -->
            <div v-if="msg" class="flex items-center gap-2 p-4 bg-emerald-50 border border-emerald-200 rounded-xl">
              <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
              </svg>
              <span class="text-emerald-700 font-medium">{{ msg }}</span>
            </div>

            <div v-if="error" class="flex items-center gap-2 p-4 bg-red-50 border border-red-200 rounded-xl">
              <svg class="w-5 h-5 text-red-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
              </svg>
              <span class="text-red-700 font-medium">{{ error }}</span>
            </div>
          </div>
        </div>

        <!-- Quick Actions -->
        <div class="bg-gradient-to-br from-slate-50 to-slate-100 rounded-2xl border border-slate-200 p-6">
          <h3 class="text-lg font-semibold text-slate-900 mb-4">Quick Actions</h3>
          <div class="space-y-3">
            <button
              @click="quickUpdate('approved')"
              :disabled="saving || row.status === 'approved'"
              class="w-full flex items-center gap-3 px-4 py-3 bg-emerald-50 border border-emerald-200 rounded-xl hover:bg-emerald-100 transition-colors duration-200 disabled:opacity-50 disabled:cursor-not-allowed"
            >
              <span class="w-8 h-8 bg-emerald-100 rounded-full flex items-center justify-center">✅</span>
              <span class="font-medium text-emerald-700">Quick Approve</span>
            </button>

            <button
              @click="quickUpdate('rejected')"
              :disabled="saving || row.status === 'rejected'"
              class="w-full flex items-center gap-3 px-4 py-3 bg-red-50 border border-red-200 rounded-xl hover:bg-red-100 transition-colors duration-200 disabled:opacity-50 disabled:cursor-not-allowed"
            >
              <span class="w-8 h-8 bg-red-100 rounded-full flex items-center justify-center">❌</span>
              <span class="font-medium text-red-700">Quick Reject</span>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="flex items-center justify-center py-12">
      <div class="flex items-center gap-3 text-slate-600">
        <svg class="w-6 h-6 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
        </svg>
        <span class="font-medium">Loading refund details...</span>
      </div>
    </div>

    <!-- Error State -->
    <div v-if="error && !row" class="flex items-center justify-center py-12">
      <div class="text-center space-y-4">
        <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto">
          <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
          </svg>
        </div>
        <div>
          <h3 class="text-lg font-semibold text-slate-900">Failed to load refund</h3>
          <p class="text-slate-600">{{ error }}</p>
        </div>
        <button @click="load" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors duration-200">
          Try Again
        </button>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/lib/api'

const route = useRoute()
const row = ref(null)
const loading = ref(false)
const saving = ref(false)
const error = ref(null)
const msg = ref('')

const nextStatus = ref('')
const note = ref('')

function money(n, ccy='MAD'){
  const v = Number(n||0);
  try{
    return new Intl.NumberFormat(undefined,{
      style:'currency',
      currency:ccy,
      maximumFractionDigits:2
    }).format(v)
  }catch{
    return `${v.toFixed(2)} ${ccy}`
  }
}

function formatDate(dateStr) {
  if (!dateStr) return '—'
  try {
    return new Intl.DateTimeFormat(undefined, {
      year: 'numeric',
      month: 'long',
      day: 'numeric',
      hour: '2-digit',
      minute: '2-digit'
    }).format(new Date(dateStr))
  } catch {
    return dateStr
  }
}

function getStatusBadge(status) {
  const badges = {
    pending: 'bg-amber-100 text-amber-800 border-amber-200',
    approved: 'bg-emerald-100 text-emerald-800 border-emerald-200',
    rejected: 'bg-red-100 text-red-800 border-red-200'
  }
  return badges[status] || 'bg-slate-100 text-slate-800 border-slate-200'
}

function getStatusDot(status) {
  const dots = {
    pending: 'bg-amber-500',
    approved: 'bg-emerald-500',
    rejected: 'bg-red-500'
  }
  return dots[status] || 'bg-slate-500'
}

async function load(){
  try{
    loading.value = true
    error.value = null
    const { data } = await api.get(`/admin/refund-requests/${route.params.id}`)
    row.value = data
    nextStatus.value = data.status
  }catch(e){
    error.value = e?.response?.data?.message || e.message || 'Failed to load refund details'
  }
  finally{
    loading.value = false
  }
}

async function save(){
  try{
    saving.value = true
    error.value = null
    msg.value = ''

    const { data } = await api.patch(`/admin/refund-requests/${row.value.id}`, {
      status: nextStatus.value,
      note: note.value || null
    })

    row.value = data.refund ?? data
    msg.value = data.message || 'Refund status updated successfully'


    if (msg.value) {
      note.value = ''
    }
  }catch(e){
    error.value = e?.response?.data?.message || e.message || 'Failed to update refund status'
  }
  finally{
    saving.value = false
  }
}

async function quickUpdate(status) {
  nextStatus.value = status
  await save()
}

onMounted(load)
</script>

<style scoped>

select:focus, textarea:focus {
  outline: none;
  box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}


.group:hover svg {
  transform: translateX(-2px);
}


textarea::-webkit-scrollbar {
  width: 6px;
}

textarea::-webkit-scrollbar-track {
  background: #f1f5f9;
  border-radius: 3px;
}

textarea::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 3px;
}

textarea::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}


@supports not (background-clip: text) {
  .bg-clip-text {
    color: #0f172a;
  }
}
</style>
