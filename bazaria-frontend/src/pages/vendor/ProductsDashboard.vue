<template>
  <section class="max-w-6xl mx-auto p-6 space-y-6">
    <header class="flex items-center justify-between">
      <h1 class="text-2xl font-semibold">Overview</h1>
      <div class="text-xs text-neutral-500">Refreshed {{ now }}</div>
    </header>

    <!-- KPI cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <div class="card-3d p-4">
        <div class="text-xs text-neutral-500">Revenue (30d)</div>
        <div class="text-2xl font-semibold mt-1">{{ money(kpi.revenue30d, currency) }}</div>
        <div class="text-xs text-neutral-500 mt-1">{{ kpi.orders30d }} orders</div>
      </div>

      <div class="card-3d p-4">
        <div class="text-xs text-neutral-500">Open returns</div>
        <div class="text-2xl font-semibold mt-1">{{ kpi.openReturns }}</div>
        <div class="text-xs text-neutral-500 mt-1">Approved: {{ kpi.approvedReturns }} • Received: {{ kpi.receivedReturns }}</div>
      </div>

      <div class="card-3d p-4">
        <div class="text-xs text-neutral-500">Open disputes</div>
        <div class="text-2xl font-semibold mt-1">{{ kpi.openDisputes }}</div>
        <div class="text-xs text-neutral-500 mt-1">Resolve quickly to keep CSAT high</div>
      </div>

      <div class="card-3d p-4">
        <div class="text-xs text-neutral-500">Avg rating</div>
        <div class="text-2xl font-semibold mt-1">
          {{ avgRating > 0 ? avgRating.toFixed(2) : '—' }}
        </div>
        <div class="text-xs text-neutral-500 mt-1">{{ reviews.length }} reviews</div>
      </div>
    </div>

    <!-- Top selling products -->
    <div class="card-3d p-0">
      <div class="p-4 border-b flex items-center justify-between">
        <h2 class="font-semibold">Top selling products (30d)</h2>
        <router-link class="btn-3d px-3 py-1.5" :to="{ name:'vendor.products' }">Manage products</router-link>
      </div>
      <table class="min-w-full text-sm">
        <thead class="text-neutral-600 border-b">
          <tr>
            <th class="py-2 px-3 text-left">Product</th>
            <th class="py-2 px-3 text-left">Units</th>
            <th class="py-2 px-3 text-left">Revenue</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="p in topProducts" :key="p.product_id" class="border-b">
            <td class="py-2 px-3">
              <div class="font-medium truncate max-w-[420px]">{{ p.product_name || ('#'+p.product_id) }}</div>
            </td>
            <td class="py-2 px-3">{{ p.units ?? '—' }}</td>
            <td class="py-2 px-3">{{ money(p.revenue ?? 0, currency) }}</td>
          </tr>
          <tr v-if="!topProducts.length">
            <td colspan="3" class="py-6 text-center text-neutral-600">No sales data.</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Activity glance -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
      <div class="card-3d p-4">
        <h3 class="font-semibold mb-3">Sales by day (last 14)</h3>
        <ul class="text-sm space-y-1 max-h-64 overflow-auto pr-1">
          <li v-for="pt in salesByDay" :key="pt.date" class="flex justify-between">
            <span class="text-neutral-500">{{ pt.date }}</span>
            <span class="font-medium">{{ money(pt.amount, currency) }}</span>
          </li>
        </ul>
      </div>

      <div class="card-3d p-4">
        <h3 class="font-semibold mb-3">Views vs Purchases (last 14)</h3>
        <ul class="text-sm space-y-1 max-h-64 overflow-auto pr-1">
          <li v-for="pt in vvp" :key="pt.date" class="flex justify-between">
            <span class="text-neutral-500">{{ pt.date }}</span>
            <span>
              <b>{{ pt.purchases }}</b> orders
              <span class="text-neutral-500"> • {{ pt.views }} views</span>
            </span>
          </li>
        </ul>
      </div>
    </div>

    <div class="text-xs text-neutral-500">
      * Refund execution is handled by admins after you mark returns as <b>received</b>.
    </div>
  </section>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import api from '@/lib/api'

const now = new Date().toLocaleString()
const currency = ref('MAD')


const kpi = ref({
  revenue30d: 0,
  orders30d: 0,
  openReturns: 0,
  approvedReturns: 0,
  receivedReturns: 0,
  openDisputes: 0,
})


const topProducts = ref([])
const salesByDay = ref([])
const vvp = ref([])
const reviews = ref([])

const avgRating = computed(() => {
  if (!reviews.value.length) return 0
  const sum = reviews.value.reduce((s, r) => s + Number(r.rating || 0), 0)
  return sum / reviews.value.length
})

function money(n, ccy='MAD') {
  const v = Number(n || 0)
  try { return new Intl.NumberFormat(undefined, { style:'currency', currency:(ccy||'MAD').toUpperCase() }).format(v) }
  catch { return `${v.toFixed(2)} ${ccy||''}`.trim() }
}

async function loadKPIs() {

  try {
    const { data } = await api.get('/vendor/dashboard/order-stats')

    currency.value = (data?.currency || 'MAD').toUpperCase()
    kpi.value.revenue30d = Number(data?.revenue_30d ?? data?.revenue ?? 0)
    kpi.value.orders30d  = Number(data?.orders_30d ?? data?.orders ?? 0)
  } catch {}


  try {
    const { data } = await api.get('/vendor/threads')
    const rows = Array.isArray(data) ? data : (Array.isArray(data?.data) ? data.data : [])
    const isReturn = (t) => String(t?.return_status ?? 'none').toLowerCase() !== 'none'
    const isDisputeOpen = (t) => {
      const s = String(t?.dispute_status ?? 'none').toLowerCase()
      return s !== 'none' && !['resolved','resolved_buyer','resolved_seller','refunded','closed'].includes(s)
    }
    const r = rows.filter(isReturn)
    kpi.value.openReturns     = r.filter(x => ['requested','approved'].includes(String(x.return_status).toLowerCase())).length
    kpi.value.approvedReturns = r.filter(x => String(x.return_status).toLowerCase() === 'approved').length
    kpi.value.receivedReturns = r.filter(x => String(x.return_status).toLowerCase() === 'received').length
    kpi.value.openDisputes    = rows.filter(isDisputeOpen).length
  } catch {}


  try {
    const { data } = await api.get('/vendor/reviews')
    reviews.value = Array.isArray(data?.data) ? data.data : (Array.isArray(data) ? data : [])
  } catch {}
}

async function loadTopProducts() {
  try {
    const { data } = await api.get('/vendor/dashboard/top-selling-products')

    const arr = Array.isArray(data?.data) ? data.data : (Array.isArray(data) ? data : [])
    topProducts.value = arr.map(x => ({
      product_id: x.product_id ?? x.id,
      product_name: x.product_name ?? x.name,
      units: Number(x.units ?? x.qty ?? x.count ?? 0),
      revenue: Number(x.revenue ?? x.total ?? 0),
    }))
  } catch {}
}

async function loadSalesAndVVP() {
  try {
    const { data } = await api.get('/vendor/dashboard/sales-by-day')
    const rows = Array.isArray(data?.data) ? data.data : (Array.isArray(data) ? data : [])
    salesByDay.value = rows.map(r => ({
      date: r.date || r.day || r.label || '',
      amount: Number(r.amount ?? r.total ?? 0),
    }))
  } catch {}

  try {
    const { data } = await api.get('/vendor/dashboard/views-vs-purchases')
    const rows = Array.isArray(data?.data) ? data.data : (Array.isArray(data) ? data : [])
    vvp.value = rows.map(r => ({
      date: r.date || r.day || r.label || '',
      views: Number(r.views ?? 0),
      purchases: Number(r.purchases ?? r.orders ?? 0),
    }))
  } catch {}
}

onMounted(async () => {
  await Promise.all([loadKPIs(), loadTopProducts(), loadSalesAndVVP()])
})
</script>

<style scoped>
.card-3d { background: #fff; border: 1px solid rgba(0,0,0,.08); border-radius: 1rem; }
.btn-3d { background: white; border: 1px solid rgba(0,0,0,.1); border-radius: .5rem; }
.btn-3d-primary { background: #111827; color: #fff; border-radius: .5rem; }
</style>
