<template>
  <section class="max-w-6xl mx-auto p-6 space-y-6">
    <header class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <h1 class="text-xl font-semibold">Returns Queue</h1>

      <div class="flex flex-wrap items-center gap-2">
        <select
          v-model="filters.status"
          class="input-3d px-3 py-2 text-sm"
          @change="applyFilters"
        >
          <option value="">All statuses</option>
          <option value="requested">Requested</option>
          <option value="approved">Approved</option>
          <option value="received">Received</option>
          <option value="pending_admin_refund">Pending admin refund</option>
          <option value="refunded">Refunded</option>
          <option value="rejected">Rejected</option>
        </select>

        <input
          v-model.trim="filters.q"
          placeholder="Search order # / product / buyer…"
          class="input-3d px-3 py-2 text-sm w-64"
          @input="onSearchInput"
          @keyup.enter="applyFilters"
        />

        <button class="btn-3d px-3 py-2 text-sm" @click="resetFilters">Reset</button>

        <div v-if="countsAvailable" class="hidden sm:flex items-center gap-2 text-xs text-neutral-600">
          <span>All <b>{{ counts.all }}</b></span>
          <span>• Requested <b>{{ counts.requested }}</b></span>
          <span>• Approved <b>{{ counts.approved }}</b></span>
          <span>• Received <b>{{ counts.received }}</b></span>
          <span>• Pending refund <b>{{ counts.pending_admin_refund }}</b></span>
          <span>• Refunded <b>{{ counts.refunded }}</b></span>
          <span>• Rejected <b>{{ counts.rejected }}</b></span>
        </div>
      </div>
    </header>

    <div class="card-3d p-0">
      <div v-if="loading" class="p-4 text-sm text-neutral-600">Loading…</div>

      <table v-else class="min-w-full text-sm">
        <thead class="text-neutral-600 border-b">
          <tr>
            <th class="py-2 px-3 text-left">Order</th>
            <th class="py-2 px-3 text-left">Item</th>
            <th class="py-2 px-3 text-left">Buyer</th>
            <th class="py-2 px-3 text-left">Return status</th>
            <th class="py-2 px-3 text-left">Opened</th>
            <th class="py-2 px-3 text-left">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="t in pageRows" :key="t.order_item_id ?? t.id" class="border-b align-top">
            <td class="py-2 px-3">
              <div class="font-medium">{{ t.order_number || '—' }}</div>
              <div class="text-xs text-neutral-500">
                <span v-if="t.conversation_id">Conv #{{ t.conversation_id }}</span>
                <span v-else-if="t.id">Thread #{{ t.id }}</span>
              </div>
            </td>

            <td class="py-2 px-3">
              <div class="font-medium truncate max-w-[260px]">
                {{ t.product_name || ('Item #' + (t.order_item_id ?? '—')) }}
              </div>
              <div class="text-xs text-neutral-500">
                Qty: {{ t.quantity ?? '1' }}
                <span v-if="t.variant_sku"> • SKU: {{ t.variant_sku }}</span>
              </div>
            </td>

            <td class="py-2 px-3">
              <!-- Never expose email here -->
              <div class="text-sm">{{ t.buyer_name || '—' }}</div>
            </td>

            <td class="py-2 px-3">
              <span class="badge" :class="badgeClass(t.return_status)">
                {{ normStatusForFilter(t.return_status) || 'none' }}
              </span>
            </td>

            <td class="py-2 px-3">
              <div class="text-xs">{{ fmtDate(t.created_at || t.last_message_at || t.updated_at) }}</div>
            </td>

            <td class="py-2 px-3">
              <div class="flex flex-wrap gap-2">
                <button class="btn-3d px-2 py-1 text-xs" @click="viewThread(t)">View thread</button>

                <button
                  v-if="normStatusForFilter(t.return_status)==='requested'"
                  class="btn-3d-primary px-2 py-1 text-xs"
                  :disabled="busyId===t.order_item_id"
                  @click="setReturn(t, 'approved')"
                >Approve</button>

                <button
                  v-if="normStatusForFilter(t.return_status)==='requested'"
                  class="btn-3d px-2 py-1 text-xs"
                  :disabled="busyId===t.order_item_id"
                  @click="rejectReturn(t)"
                >Reject</button>

                <button
                  v-if="normStatusForFilter(t.return_status)==='approved'"
                  class="btn-3d px-2 py-1 text-xs"
                  :disabled="busyId===t.order_item_id"
                  @click="setReturn(t, 'received')"
                >Mark received</button>

                <button
                  v-if="['approved','received'].includes(normStatusForFilter(t.return_status))"
                  class="btn-3d px-2 py-1 text-xs"
                  :disabled="busyId===t.order_item_id"
                  @click="recommendRefund(t)"
                >Recommend refund</button>

                <span v-if="normStatusForFilter(t.return_status)==='received'" class="text-xs text-neutral-500">
                  Waiting for admin refund
                </span>

                <span v-if="normStatusForFilter(t.return_status)==='pending_admin_refund'" class="text-xs text-amber-700">
                  Pending admin refund
                </span>

                <span v-if="normStatusForFilter(t.return_status)==='refunded'" class="text-xs text-emerald-600">Refunded</span>
                <span v-if="normStatusForFilter(t.return_status)==='rejected'" class="text-xs text-rose-600">Rejected</span>
              </div>
            </td>
          </tr>

          <tr v-if="!pageRows.length && !loading">
            <td colspan="6" class="py-6 text-center text-neutral-600">No return threads found.</td>
          </tr>
        </tbody>
      </table>

      <div v-if="err" class="p-3 text-sm text-red-600 border-t">{{ err }}</div>

      <div class="flex items-center justify-between p-3 border-t text-sm">
        <div class="text-neutral-600">
          Page {{ pager.current }} of {{ pager.last }}
          <span class="ml-2" v-if="pager.total !== null">• Total: {{ pager.total }}</span>
        </div>
        <div class="flex items-center gap-2">
          <button class="btn-3d px-3 py-1" :disabled="!pager.has_prev || loading" @click="goPage(pager.current - 1)">Prev</button>
          <button class="btn-3d px-3 py-1" :disabled="!pager.has_next || loading" @click="goPage(pager.current + 1)">Next</button>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import api from '@/lib/api'
import { useRouter, useRoute } from 'vue-router'

const router = useRouter()
const route  = useRoute()

const loading = ref(true)
const err = ref('')
const rows = ref([])
const summary = ref(null)
const busyId = ref(null)

const filters = ref({
  status: (route.query.status || '').toString(),
  q:      (route.query.q || '').toString(),
})

const page    = ref(parseInt(route.query.page, 10) || 1)
const perPage = ref(parseInt(route.query.per_page, 10) || 20)

const pager = ref({
  current: page.value,
  last: 1,
  total: null,
  has_next: false,
  has_prev: false,
})

/** normalize backend return_status -> stable values used by UI/filtering */
function normStatusForFilter(s) {
  const k = String(s || '').toLowerCase()
  if (k === 'approved_vendor' || k === 'approved') return 'approved'
  if (k === 'received_vendor' || k === 'received') return 'received'
  if (k === 'refunded_admin' || k === 'refunded') return 'refunded'
  if (k === 'rejected_vendor' || k === 'rejected') return 'rejected'
  if (k === 'vend_recommended' || k === 'pending_admin_refund') return 'pending_admin_refund'
  if (k === 'requested') return 'requested'
  return k || 'none'
}

/** client-side filter for status (works even if API ignores ?status=) */
const filteredRows = computed(() => {
  const s = (filters.value.status || '').toLowerCase()
  let out = (rows.value || []).filter(r => normStatusForFilter(r.return_status) !== 'none')
  if (s) out = out.filter(r => normStatusForFilter(r.return_status) === s)
  return out
})

/** show filtered set */
const pageRows = computed(() => filteredRows.value)

const counts = computed(() => {
  if (summary.value && typeof summary.value === 'object') {
    return {
      all:                  summary.value.all ?? 0,
      requested:            summary.value.requested ?? 0,
      approved:             summary.value.approved ?? 0,
      received:             summary.value.received ?? 0,
      pending_admin_refund: summary.value.pending_admin_refund ?? 0,
      refunded:             summary.value.refunded ?? 0,
      rejected:             summary.value.rejected ?? 0,
    }
  }
  const c = { all: pageRows.value.length, requested: 0, approved: 0, received: 0, pending_admin_refund: 0, refunded: 0, rejected: 0 }
  for (const r of pageRows.value) {
    const k = normStatusForFilter(r.return_status)
    if (k in c) c[k]++
  }
  return c
})
const countsAvailable = computed(() => counts.value.all > 0)

function fmtDate(iso) {
  if (!iso) return '—'
  const d = new Date(iso); return isNaN(d) ? '—' : d.toLocaleString()
}
function badgeClass(s) {
  const k = normStatusForFilter(s)
  if (k === 'requested') return 'badge-amber'
  if (k === 'approved')  return 'badge-blue'
  if (k === 'received')  return 'badge-neutral'
  if (k === 'pending_admin_refund') return 'badge-amber'
  if (k === 'refunded')  return 'badge-green'
  if (k === 'rejected')  return 'badge-gray'
  return 'badge-gray'
}

function syncQuery(push = false) {
  const query = {}
  if (filters.value.q) query.q = filters.value.q
  if (filters.value.status) query.status = filters.value.status
  if (page.value > 1) query.page = String(page.value)
  if (perPage.value !== 20) query.per_page = String(perPage.value)
  const nav = { query }
  if (push) router.push(nav); else router.replace(nav)
}

let searchTimer = null
function onSearchInput() {
  window.clearTimeout(searchTimer)
  searchTimer = window.setTimeout(() => { applyFilters() }, 300)
}
function applyFilters() {
  page.value = 1
  syncQuery()
  load()
}
function resetFilters() {
  filters.value = { status: '', q: '' }
  page.value = 1
  syncQuery()
  load()
}

async function load() {
  loading.value = true; err.value = ''
  try {
    const params = { page: page.value, per_page: perPage.value, returns: 1 }
    if (filters.value.status) params.status = filters.value.status
    if (filters.value.q) params.q = filters.value.q

    const { data } = await api.get('/vendor/threads', { params })

    let items = []
    let meta  = null
    if (Array.isArray(data)) {
      items = data
      meta  = { current_page: 1, last_page: 1, total: data.length, per_page: data.length }
    } else {
      items = Array.isArray(data?.data) ? data.data : []
      meta  = {
        current_page: Number(data?.current_page ?? page.value) || 1,
        last_page:    Number(data?.last_page ?? 1) || 1,
        total:        data?.total ?? null,
        per_page:     Number(data?.per_page ?? perPage.value) || perPage.value,
      }
      summary.value = data?.summary ?? null
    }

    rows.value = items
    pager.value = {
      current: meta.current_page,
      last: meta.last_page,
      total: meta.total,
      has_prev: meta.current_page > 1,
      has_next: meta.current_page < meta.last_page,
    }
  } catch (e) {
    err.value = e?.response?.data?.message || e?.message || 'Failed to load threads'
  } finally {
    loading.value = false
  }
}

function goPage(p) {
  if (p < 1 || (pager.value.last && p > pager.value.last) || p === page.value) return
  page.value = p
  syncQuery()
  load()
}

function viewThread(t) {
  const convo = t.conversation_id ?? t.id
  if (!convo) return router.push({ name: 'vendor.threads' })
  router.push({
    name: 'vendor.threads',
    query: {
      conversation: String(convo),
      from: 'vendor.returns',
      back: route.fullPath,
    },
  })
}

async function setReturn(t, status) {
  if (!t?.order_item_id) return
  let confirmMsg = ''
  if (status === 'approved') confirmMsg = 'Approve this return request?'
  else if (status === 'received') confirmMsg = 'Mark this returned item as received?'
  else return
  if (!confirm(confirmMsg)) return

  busyId.value = t.order_item_id; err.value = ''
  try {
    const action = status === 'approved' ? 'approve'
                 : status === 'received' ? 'mark_received'
                 : null
    if (!action) return
    await api.patch(`/vendor/returns/${t.order_item_id}`, { action })
    await load()
  } catch (e) {
    err.value = e?.response?.data?.message || e?.message || 'Update failed'
  } finally {
    busyId.value = null
  }
}

async function rejectReturn(t) {
  if (!t?.order_item_id) return
  const note = prompt('Reason (optional)')
  if (note === null) return
  busyId.value = t.order_item_id; err.value = ''
  try {
    await api.patch(`/vendor/returns/${t.order_item_id}`, { action: 'reject', note: note || undefined })
    await load()
  } catch (e) {
    err.value = e?.response?.data?.message || e?.message || 'Reject failed'
  } finally {
    busyId.value = null
  }
}

async function recommendRefund(t) {
  if (!t?.order_item_id) return
  const def = (t.suggested_refund || '').toString()
  const raw = prompt('Recommend refund amount (leave blank to recommend full remaining cap)', def)
  if (raw === null) return
  const amount = raw.trim() ? Number(raw) : undefined
  if (amount !== undefined && !(amount > 0)) return alert('Enter a valid amount')

  busyId.value = t.order_item_id; err.value = ''
  try {
    await api.patch(`/vendor/returns/${t.order_item_id}`, { action: 'recommend_refund', amount })
    await load()
  } catch (e) {
    const msg = e?.response?.data?.message || e?.message || 'Recommend refund failed'
    const cap = e?.response?.data?.max_refundable
    err.value = cap != null ? `${msg}. Max refundable now: ${Number(cap).toFixed(2)}` : msg
  } finally {
    busyId.value = null
  }
}

onMounted(() => {
  syncQuery()
  load()
})

watch(() => route.query, (q) => {
  const ns = (q.status || '').toString()
  const nq = (q.q || '').toString()
  const np = parseInt(q.page, 10) || 1
  let changed = false
  if (filters.value.status !== ns) { filters.value.status = ns; changed = true }
  if (filters.value.q !== nq)      { filters.value.q = nq;      changed = true }
  if (page.value !== np)           { page.value = np;           changed = true }
  if (changed) load()
})
</script>

<style scoped>
.input-3d { border: 1px solid rgba(0,0,0,.1); border-radius: .5rem; }
.card-3d { background: #fff; border: 1px solid rgba(0,0,0,.08); border-radius: 1rem; }
.btn-3d { background: white; border: 1px solid rgba(0,0,0,.1); border-radius: .5rem; }
.btn-3d-primary { background: #111827; color: #fff; border-radius: .5rem; }
.badge { display: inline-block; font-size: 12px; padding: 2px 8px; border-radius: 999px; border: 1px solid transparent; }
.badge-amber   { background:#FEF3C7; color:#92400E; border-color:#F59E0B; }
.badge-blue    { background:#DBEAFE; color:#1E3A8A; border-color:#60A5FA; }
.badge-neutral { background:#F3F4F6; color:#374151; border-color:#D1D5DB; }
.badge-green   { background:#DCFCE7; color:#166534; border-color:#86EFAC; }
.badge-gray    { background:#F3F4F6; color:#6B7280; border-color:#E5E7EB; }
</style>
