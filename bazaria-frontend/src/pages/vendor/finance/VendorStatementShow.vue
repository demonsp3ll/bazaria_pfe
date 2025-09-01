<!-- src/pages/vendor/finance/VendorStatementShow.vue -->
<template>
  <section class="max-w-[1100px] mx-auto p-4 space-y-4">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-semibold">
        Statement <span class="text-neutral-500">#{{ stmt?.id }}</span>
      </h1>
      <div class="flex gap-2">
        <router-link to="/vendor/finance/statements" class="btn-3d px-3 py-2">Back</router-link>
        <router-link to="/vendor/finance/payouts" class="btn-3d px-3 py-2">Payouts</router-link>
      </div>
    </div>

    <div v-if="stmt" class="grid md:grid-cols-3 gap-4">
      <div class="card-3d p-3 space-y-1">
        <div class="text-neutral-600 text-sm">Period</div>
        <div class="font-medium">{{ fmtRange(stmt.period_start, stmt.period_end) }}</div>
      </div>
      <div class="card-3d p-3 space-y-1">
        <div class="text-neutral-600 text-sm">Status</div>
        <div><span class="badge-3d">{{ stmt.status }}</span></div>
      </div>
      <div class="card-3d p-3 space-y-1">
        <div class="text-neutral-600 text-sm">Generated</div>
        <div class="font-medium">{{ fmtDateTime(stmt.generated_at) }}</div>
      </div>
    </div>

    <div v-if="stmt" class="grid md:grid-cols-4 gap-4">
      <div class="card-3d p-3">
        <div class="text-xs text-neutral-600">Gross sales</div>
        <div class="font-semibold">{{ money(stmt.gross_sales, stmt.currency) }}</div>
      </div>
      <div class="card-3d p-3">
        <div class="text-xs text-neutral-600">Refunds</div>
        <div class="font-semibold">{{ money(stmt.refunds, stmt.currency) }}</div>
      </div>
      <div class="card-3d p-3">
        <div class="text-xs text-neutral-600">Net</div>
        <div class="font-semibold">{{ money(stmt.net_sales, stmt.currency) }}</div>
      </div>
      <div class="card-3d p-3">
        <div class="text-xs text-neutral-600">Commission</div>
        <div class="font-semibold">
          {{ stmt.commission_rate }}% ({{ money(stmt.commission_amount, stmt.currency) }})
        </div>
      </div>
      <div class="card-3d p-3">
        <div class="text-xs text-neutral-600">Adjustments</div>
        <div class="font-semibold">{{ money(stmt.adjustments, stmt.currency) }}</div>
      </div>
      <div class="card-3d p-3">
        <div class="text-xs text-neutral-600">Payout due</div>
        <div class="font-semibold">{{ money(stmt.payout_due, stmt.currency) }}</div>
      </div>
      <div class="card-3d p-3">
        <div class="text-xs text-neutral-600">Items total</div>
        <div class="font-semibold">{{ money(itemsTotal, stmt.currency) }}</div>
      </div>
      <div class="card-3d p-3">
        <div class="text-xs text-neutral-600">Remaining due</div>
        <div class="font-semibold">{{ money(remainingDue, stmt.currency) }}</div>
      </div>
    </div>

    <div class="grid md:grid-cols-3 gap-4">
      <div class="md:col-span-2 card-3d overflow-x-auto">
        <h2 class="font-semibold p-3 pb-0">Items</h2>
        <table class="min-w-full text-sm table-3d">
          <thead class="text-neutral-600">
            <tr class="text-left border-b">
              <th class="py-2 pr-4">Type</th>
              <th class="py-2 pr-4">Seller Order</th>
              <th class="py-2 pr-4">Order</th>
              <th class="py-2 pr-4">Order Item</th>
              <th class="py-2 pr-4">Occurred</th>
              <th class="py-2 pr-4">Amount</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="it in stmt?.items || []" :key="it.id" class="border-b">
              <td class="py-2 pr-4">
                <span class="badge-3d" :class="it.type==='refund' ? 'text-red-700' : ''">{{ it.type }}</span>
              </td>
              <td class="py-2 pr-4">{{ it.seller_order_id || '—' }}</td>
              <td class="py-2 pr-4">{{ it.order_id }}</td>
              <td class="py-2 pr-4">{{ it.order_item_id }}</td>
              <td class="py-2 pr-4">{{ fmtDateTime(it.occurred_at) }}</td>
              <td class="py-2 pr-4 font-medium">{{ money(it.amount, it.currency) }}</td>
            </tr>
            <tr v-if="!loading && (stmt?.items?.length||0)===0">
              <td class="py-4 text-neutral-600" colspan="6">No items.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="card-3d overflow-x-auto">
        <h2 class="font-semibold p-3 pb-0">Payouts</h2>
        <table class="min-w-full text-sm table-3d">
          <thead class="text-neutral-600">
            <tr class="text-left border-b">
              <th class="py-2 pr-4">ID</th>
              <th class="py-2 pr-4">Amount</th>
              <th class="py-2 pr-4">Status</th>
              <th class="py-2 pr-4">Requested</th>
              <th class="py-2 pr-4">Action</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="p in stmt?.payouts || []" :key="p.id" class="border-b">
              <td class="py-2 pr-4">{{ p.id }}</td>
              <td class="py-2 pr-4">{{ money(p.amount, p.currency) }}</td>
              <td class="py-2 pr-4"><span class="badge-3d">{{ p.status }}</span></td>
              <td class="py-2 pr-4">{{ fmtDateTime(p.requested_at) || '—' }}</td>
              <td class="py-2 pr-4">
                <router-link :to="`/vendor/finance/payouts/${p.id}`" class="btn-3d px-2 py-1">Open</router-link>
              </td>
            </tr>
            <tr v-if="!loading && (stmt?.payouts?.length||0)===0">
              <td class="py-4 text-neutral-600" colspan="5">No payouts yet.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div v-if="loading" class="p-3 text-neutral-600">Loading…</div>
    <div v-if="error" class="p-3 text-red-600 text-sm">{{ error }}</div>
  </section>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/lib/api'

const route = useRoute()
const loading = ref(false)
const error = ref(null)
const stmt = ref(null)
const itemsTotal = ref(0)
const remainingDue = ref(0)

function fmtRange(a,b){ return `${new Date(a).toLocaleDateString()} → ${new Date(b).toLocaleDateString()}` }
function fmtDateTime(s){ return s ? new Date(s).toLocaleString() : '' }
function money(n, ccy='MAD'){
  const v = Number(n||0)
  try { return new Intl.NumberFormat(undefined,{style:'currency',currency:ccy,maximumFractionDigits:2}).format(v) }
  catch{ return new Intl.NumberFormat(undefined,{minimumFractionDigits:2,maximumFractionDigits:2}).format(v)+` ${ccy}` }
}

async function load(){
  try{
    loading.value = true; error.value = null
    const { data } = await api.get(`/vendor/statements/${route.params.id}`)
    stmt.value = data
    itemsTotal.value = Number(data.items_total || 0)
    remainingDue.value = Number(data.remaining_due || 0)
  }catch(e){
    // keep the message useful, don’t dump HTML
    error.value = e?.response?.data?.message || e?.message || 'Failed to load statement'
  } finally{
    loading.value = false
  }
}
onMounted(load)
</script>

<style scoped>
.card-3d { background:white; border:1px solid rgba(0,0,0,.08); border-radius:1rem; }
.btn-3d { background:white; border:1px solid rgba(0,0,0,.1); border-radius:.5rem; }
.badge-3d { background:rgba(0,0,0,.05); padding:.125rem .5rem; border-radius:.5rem; }
.table-3d th, .table-3d td { white-space: nowrap; }
</style>
