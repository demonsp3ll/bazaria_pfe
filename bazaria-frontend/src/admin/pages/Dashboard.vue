<template>
  <section class="max-w-[1200px] mx-auto p-4 space-y-6">
    <div class="flex items-center justify-between gap-2">
      <h1 class="text-2xl font-semibold">Dashboard</h1>
      <div class="flex items-center gap-2">
        <span class="text-sm text-neutral-500">Updated {{ fmtTime(at) }}</span>
        <button class="btn-3d px-3 py-2" :disabled="loading" @click="load">Refresh</button>
      </div>
    </div>

    <!-- KPIs -->
    <div class="grid md:grid-cols-4 gap-4">
      <div class="card-3d p-4">
        <div class="text-xs text-neutral-600">GMV Today</div>
        <div class="text-xl font-semibold">{{ money(kpis.gmv.today, kpis.gmv.currency) }}</div>
      </div>
      <div class="card-3d p-4">
        <div class="text-xs text-neutral-600">GMV Last 7d</div>
        <div class="text-xl font-semibold">{{ money(kpis.gmv.last7d, kpis.gmv.currency) }}</div>
      </div>
      <div class="card-3d p-4">
        <div class="text-xs text-neutral-600">Orders Today</div>
        <div class="text-xl font-semibold">{{ kpis.orders.today }}</div>
      </div>
      <div class="card-3d p-4">
        <div class="text-xs text-neutral-600">Orders Last 7d</div>
        <div class="text-xl font-semibold">{{ kpis.orders.last7d }}</div>
      </div>

      <div class="card-3d p-4">
        <div class="text-xs text-neutral-600">Refunds Pending</div>
        <div class="text-xl font-semibold">{{ kpis.refunds.pending }}</div>
      </div>
      <div class="card-3d p-4">
        <div class="text-xs text-neutral-600">Escalated Threads</div>
        <div class="text-xl font-semibold">{{ kpis.threads.escalated }}</div>
      </div>
      <div class="card-3d p-4">
        <div class="text-xs text-neutral-600">Vendors Awaiting Approval</div>
        <div class="text-xl font-semibold">{{ kpis.vendors.awaiting_approval }}</div>
      </div>
      <div class="card-3d p-4">
        <div class="text-xs text-neutral-600">Payouts Pending</div>
        <div class="text-xl font-semibold">{{ kpis.payouts.pending }}</div>
      </div>
      <div class="card-3d p-4 md:col-span-2">
        <div class="text-xs text-neutral-600">Open Statements</div>
        <div class="text-xl font-semibold">{{ kpis.statements.open }}</div>
      </div>
    </div>

    <!-- Lists -->
    <div class="grid md:grid-cols-2 gap-4">
      <div class="card-3d overflow-x-auto">
        <div class="p-3 flex items-center justify-between">
          <h2 class="font-semibold">Pending Refunds</h2>
          <RouterLink :to="{ name:'admin.refunds' }" class="text-sm underline">View all</RouterLink>
        </div>
        <table class="min-w-full text-sm">
          <thead class="text-neutral-600">
            <tr class="text-left border-b">
              <th class="py-2 pr-4">ID</th>
              <th class="py-2 pr-4">Order</th>
              <th class="py-2 pr-4">Item</th>
              <th class="py-2 pr-4">Amount</th>
              <th class="py-2 pr-4">Vendor</th>
              <th class="py-2 pr-4"></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="r in lists.pending_refunds" :key="r.id" class="border-b">
              <td class="py-2 pr-4">{{ r.id }}</td>
              <td class="py-2 pr-4">{{ r.order_number || r.order_id }}</td>
              <td class="py-2 pr-4">{{ r.order_item_id }}</td>
              <td class="py-2 pr-4">{{ money(r.amount, r.currency || 'MAD') }}</td>
              <td class="py-2 pr-4">{{ r.vendor_name || '—' }}</td>
              <td class="py-2 pr-4">
                <RouterLink :to="{ name:'admin.refunds.show', params:{ id:r.id } }" class="btn-3d px-2 py-1">Open</RouterLink>
              </td>
            </tr>
            <tr v-if="(lists.pending_refunds?.length||0)===0">
              <td colspan="6" class="py-4 text-neutral-600">No pending refunds.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="card-3d overflow-x-auto">
        <div class="p-3 flex items-center justify-between">
          <h2 class="font-semibold">Escalated Threads</h2>
          <RouterLink :to="{ name:'admin.threads' }" class="text-sm underline">View all</RouterLink>
        </div>
        <table class="min-w-full text-sm">
          <thead class="text-neutral-600">
            <tr class="text-left border-b">
              <th class="py-2 pr-4">ID</th>
              <th class="py-2 pr-4">Subject</th>
              <th class="py-2 pr-4">Vendor</th>
              <th class="py-2 pr-4">Last message</th>
              <th class="py-2 pr-4"></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="t in lists.escalated_threads" :key="t.id" class="border-b">
              <td class="py-2 pr-4">{{ t.id }}</td>
              <td class="py-2 pr-4">{{ t.subject || '—' }}</td>
              <td class="py-2 pr-4">{{ t.vendor_name || '—' }}</td>
              <td class="py-2 pr-4">{{ fmtTime(t.last_message_at) }}</td>
              <td class="py-2 pr-4">
                <RouterLink :to="{ name:'admin.threads.show', params:{ id:t.id } }" class="btn-3d px-2 py-1">Open</RouterLink>
              </td>
            </tr>
            <tr v-if="(lists.escalated_threads?.length||0)===0">
              <td colspan="5" class="py-4 text-neutral-600">No escalations.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div v-if="loading" class="text-neutral-600">Loading…</div>
    <div v-if="error" class="text-red-600 text-sm">{{ error }}</div>
  </section>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue'
import api from '@/lib/api'

const loading = ref(false)
const error = ref('')
const at = ref(null)
const kpis = ref({
  gmv: { today: 0, last7d: 0, currency: 'MAD' },
  orders: { today: 0, last7d: 0 },
  refunds: { pending: 0 },
  threads: { escalated: 0 },
  vendors: { awaiting_approval: 0 },
  payouts: { pending: 0 },
  statements: { open: 0 },
})
const lists = ref({ pending_refunds: [], escalated_threads: [] })
let timer = null

function money(n, ccy='MAD'){
  const v = Number(n||0)
  try { return new Intl.NumberFormat(undefined,{style:'currency',currency:ccy,maximumFractionDigits:2}).format(v) }
  catch { return `${v.toFixed(2)} ${ccy}` }
}
function fmtTime(s){ return s ? new Date(s).toLocaleString() : '—' }

async function load(){
  try{
    loading.value = true; error.value = ''
    const { data } = await api.get('/admin/metrics/overview')
    at.value = data.at
    kpis.value = data.kpis || kpis.value
    lists.value = data.lists || lists.value
  }catch(e){
    error.value = e?.response?.data?.message || e.message || 'Failed to load dashboard'
  }finally{
    loading.value = false
  }
}

onMounted(async () => {
  await load()
  timer = setInterval(load, 30000)
})
onBeforeUnmount(() => { if (timer) clearInterval(timer) })
</script>

<style scoped>
.card-3d  { background:white; border:1px solid rgba(0,0,0,.08); border-radius:1rem; }
.btn-3d   { background:white; border:1px solid rgba(0,0,0,.1); border-radius:.5rem; }
</style>
