<!-- src/pages/account/RefundRequests.vue -->
<template>
  <section class="max-w-5xl mx-auto p-6">
    <div class="card-3d p-6">
      <div class="flex items-center justify-between gap-4">
        <h1 class="text-xl font-semibold">Refund Requests</h1>
        <div class="flex items-center gap-2">
          <input
            v-model.number="orderIdInput"
            type="number"
            min="1"
            placeholder="Filter by Order ID"
            class="rounded border px-3 py-1.5 text-sm w-44"
            @keyup.enter="load(1)"
          />
          <button class="btn-3d px-3 py-1.5" :disabled="loading" @click="load(1)">Apply</button>
          <button
            v-if="orderIdInput"
            class="btn-3d px-3 py-1.5"
            :disabled="loading"
            @click="clearFilter"
          >
            Clear
          </button>
          <button class="btn-3d px-3 py-1.5" @click="$router.push({ name:'buyer.orders' })">My Orders</button>
        </div>
      </div>

      <div v-if="loading" class="mt-4 text-sm text-neutral-600">Loading…</div>

      <div v-else-if="err" class="mt-4 text-red-700 bg-red-50 border border-red-200 rounded p-3 text-sm whitespace-pre-wrap">
        {{ err }}
      </div>

      <div v-else>
        <div class="text-sm text-neutral-600 mb-3">
          <template v-if="orderIdInput">
            Showing refunds for order #{{ orderIdInput }} • {{ meta.total }} request{{ meta.total===1?'':'s' }}
          </template>
          <template v-else>
            Showing all refunds • {{ meta.total }} request{{ meta.total===1?'':'s' }}
          </template>
        </div>

        <div v-if="!rows.length" class="text-sm text-neutral-700">
          No refund requests found.
        </div>

        <ul v-else class="divide-y">
          <li v-for="row in rows" :key="row.request_id" class="py-3 flex items-start justify-between gap-4">
            <div class="min-w-0">
              <div class="text-sm font-medium flex flex-wrap items-center gap-2">
                <span class="font-mono">REQ-{{ row.request_id }}</span>
                <span>• Order <b>{{ row.order_number || '#'+row.order_id }}</b></span>
                <span>• Item #{{ row.order_item_id }}</span>
                <span
                  class="inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-medium"
                  :class="refundColorClass(row.status)"
                  :title="chipTitle(row)"
                >
                  💸 {{ refundStatusLabel(row.status) }}
                </span>
              </div>
              <div class="text-xs text-neutral-600 mt-1">
                <span v-if="row.product_name">{{ row.product_name }}</span>
                <span v-else>Product #{{ row.product_id || '—' }}</span>
              </div>
              <div class="text-xs text-neutral-600 mt-1">
                Requested: <b>{{ money(row.amount, row.currency || 'MAD') }}</b>
                <span v-if="row.created_at" class="ml-2">on {{ fmtDate(row.created_at) }}</span>
                <span v-if="row.processed_at" class="ml-2">• processed {{ fmtDate(row.processed_at) }}</span>
                <span v-if="row.decision_note" class="ml-2">• {{ row.decision_note }}</span>
                <span v-else-if="row.reason" class="ml-2">• {{ row.reason }}</span>
              </div>
            </div>

            <div class="shrink-0 text-right">
              <div class="flex gap-2 justify-end">
                <button class="btn-3d px-2 py-1 text-xs" @click="goToOrder(row)">
                  Open order
                </button>
              </div>
            </div>
          </li>
        </ul>

        <!-- pagination -->
        <div v-if="meta.last_page > 1" class="mt-6 flex items-center justify-between text-sm">
          <button class="btn-3d px-3 py-1.5"
                  :disabled="meta.current_page<=1 || loading"
                  @click="go(meta.current_page-1)">
            ‹ Prev
          </button>
          <div class="text-neutral-600">
            Page {{ meta.current_page }} / {{ meta.last_page }}
          </div>
          <button class="btn-3d px-3 py-1.5"
                  :disabled="meta.current_page>=meta.last_page || loading"
                  @click="go(meta.current_page+1)">
            Next ›
          </button>
        </div>

        <div class="mt-4">
          <button class="btn-3d px-3 py-1.5" @click="load(meta.current_page)" :disabled="loading">Refresh</button>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '@/lib/api'

const route = useRoute()
const router = useRouter()

const loading = ref(false)
const err = ref('')

const orderIdInput = ref(Number(route.query.order_id || route.params.order_id || 0) || null)

const rows = ref([])
const meta = reactive({
  current_page: 1,
  last_page: 1,
  per_page: 20,
  total: 0,
})

function clearFilter() {
  orderIdInput.value = null
  if (route.query.order_id) {
    const { order_id, ...rest } = route.query
    router.replace({ query: { ...rest } })
  }
  load(1)
}

async function load(page = 1) {
  loading.value = true
  err.value = ''
  try {
    const params = { page, per_page: meta.per_page }
    if (orderIdInput.value) params.order_id = orderIdInput.value

    const { data } = await api.get('/buyer/refund-requests', { params })

    rows.value = data?.data || []
    meta.current_page = data?.current_page || page
    meta.last_page    = data?.last_page ?? 1
    meta.per_page     = data?.per_page ?? meta.per_page
    meta.total        = data?.total ?? rows.value.length

    const q = { ...route.query }
    if (orderIdInput.value) q.order_id = String(orderIdInput.value)
    else if ('order_id' in q) delete q.order_id
    router.replace({ query: q })
  } catch (e) {
    err.value = e?.response?.data?.message || e?.message || 'Failed to load refund requests'
  } finally {
    loading.value = false
  }
}

function go(p) {
  if (p < 1 || p > meta.last_page) return
  load(p)
}

function goToOrder(row) {
  if (!row?.order_id) return
  router.push({
    name: 'buyer.orders.show',
    params: { id: row.order_id },
    query: { thread: row.order_item_id, from: 'refunds', order_id: route.query.order_id || row.order_id },
  })
}

function money(n, ccy='MAD') {
  const v = Number(n || 0)
  try { return new Intl.NumberFormat(undefined, { style:'currency', currency:(ccy||'MAD').toUpperCase() }).format(v) }
  catch { return `${v.toFixed(2)} ${ccy||''}`.trim() }
}
function fmtDate(iso) {
  if (!iso) return '—'
  const d = new Date(iso); return isNaN(d) ? '—' : d.toLocaleString()
}

function refundStatusLabel(s) {
  const k = String(s || '').toLowerCase()
  if (k === 'pending') return 'Refund pending'
  if (k === 'processing') return 'Refund processing'
  if (k === 'approved') return 'Refund approved'
  if (k === 'processed') return 'Refunded'
  if (k === 'denied') return 'Refund denied'
  if (k === 'canceled') return 'Refund canceled'
  return k || 'Refund'
}
function refundColorClass(s) {
  const k = String(s || '').toLowerCase()
  if (k === 'pending') return 'border-amber-300 bg-amber-50 text-amber-700'
  if (k === 'processing' || k === 'approved') return 'border-blue-300 bg-blue-50 text-blue-700'
  if (k === 'processed') return 'border-emerald-300 bg-emerald-50 text-emerald-700'
  if (k === 'denied') return 'border-red-300 bg-red-50 text-red-700'
  if (k === 'canceled') return 'border-neutral-300 bg-neutral-50 text-neutral-600'
  return 'border-neutral-200 bg-neutral-50 text-neutral-700'
}
function chipTitle(row) {
  const note = row.decision_note ? ` — ${row.decision_note}` : (row.reason ? ` — ${row.reason}` : '')
  if (String(row.status).toLowerCase() === 'processed' && row.processed_at) {
    return `Refunded ${money(row.amount,row.currency)} on ${fmtDate(row.processed_at)}${note}`
  }
  return `${refundStatusLabel(row.status)} for ${money(row.amount,row.currency)} (created ${fmtDate(row.created_at)})${note}`
}

onMounted(() => load(1))
</script>
