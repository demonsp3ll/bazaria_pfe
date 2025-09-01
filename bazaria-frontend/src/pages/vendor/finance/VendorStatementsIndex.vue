<!-- src/pages/vendor/finance/VendorStatementsIndex.vue -->
<template>
  <section class="max-w-[1100px] mx-auto p-4 space-y-4">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-semibold">Statements</h1>
      <div class="flex items-center gap-2">
        <select v-model="status" class="input-3d px-3 py-2">
          <option value="">All</option>
          <option value="open">Open</option>
          <option value="closed">Closed</option>
          <option value="paid">Paid</option>
        </select>
      </div>
    </div>

    <div class="card-3d overflow-x-auto">
      <table class="min-w-full text-sm table-3d">
        <thead class="text-neutral-600">
          <tr class="text-left border-b">
            <th class="py-2 pr-4">Period</th>
            <th class="py-2 pr-4">Gross</th>
            <th class="py-2 pr-4">Refunds</th>
            <th class="py-2 pr-4">Net</th>
            <th class="py-2 pr-4">Commission</th>
            <th class="py-2 pr-4">Payout Due</th>
            <th class="py-2 pr-4">Status</th>
            <th class="py-2 pr-4">Action</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="s in rows" :key="s.id" class="border-b">
            <td class="py-2 pr-4">
              {{ fmtRange(s.period_start, s.period_end) }}
            </td>
            <td class="py-2 pr-4">{{ money(s.gross_sales, s.currency) }}</td>
            <td class="py-2 pr-4">{{ money(s.refunds, s.currency) }}</td>
            <td class="py-2 pr-4">{{ money(s.net_sales, s.currency) }}</td>
            <td class="py-2 pr-4">{{ s.commission_rate }}% ({{ money(s.commission_amount, s.currency) }})</td>
            <td class="py-2 pr-4 font-medium">{{ money(s.payout_due, s.currency) }}</td>
            <td class="py-2 pr-4"><span class="badge-3d">{{ s.status }}</span></td>
            <td class="py-2 pr-4">
              <router-link :to="`/vendor/finance/statements/${s.id}`" class="btn-3d px-2 py-1">Open</router-link>
            </td>
          </tr>
          <tr v-if="!loading && rows.length===0">
            <td class="py-4 text-neutral-600" colspan="8">No statements.</td>
          </tr>
        </tbody>
      </table>
      <div v-if="loading" class="p-3 text-neutral-600">Loading…</div>
      <div v-if="error" class="p-3 text-red-600 text-sm">{{ error }}</div>
    </div>

    <div class="flex items-center justify-between">
      <button class="btn-3d px-3 py-2" :disabled="page<=1 || loading" @click="go(page-1)">Prev</button>
      <div class="text-sm text-neutral-600">Page {{ page }} / {{ lastPage }}</div>
      <button class="btn-3d px-3 py-2" :disabled="page>=lastPage || loading" @click="go(page+1)">Next</button>
    </div>
  </section>
</template>

<script setup>
import { ref, watch, onMounted } from 'vue'
import api from '@/lib/api'

const loading = ref(false)
const error = ref(null)
const page = ref(1)
const lastPage = ref(1)
const status = ref('')
const rows = ref([])

function fmtRange(a,b){ return `${new Date(a).toLocaleDateString()} → ${new Date(b).toLocaleDateString()}` }
function money(n, ccy='MAD'){
  const v = Number(n||0)
  try { return new Intl.NumberFormat(undefined,{style:'currency',currency:ccy,maximumFractionDigits:2}).format(v) }
  catch{ return new Intl.NumberFormat(undefined,{minimumFractionDigits:2,maximumFractionDigits:2}).format(v)+` ${ccy}` }
}

async function fetchPage(){
  try{
    loading.value = true; error.value = null
    const params = { page: page.value }
    if (status.value) params.status = status.value
    const res = await api.get('/vendor/statements', { params })
    const json = res.data || {}
    rows.value = json.data || []
    lastPage.value = json.last_page || 1
  }catch(e){
    error.value = e?.response?.data?.message || e?.message || 'Error loading'
  } finally{
    loading.value = false
  }
}
function go(p){ page.value = Math.max(1, Math.min(p, lastPage.value)); fetchPage() }

watch(status, ()=>{ page.value=1; fetchPage() })
onMounted(fetchPage)
</script>

<style scoped>
.input-3d { border:1px solid rgba(0,0,0,.1); border-radius:.5rem; }
.badge-3d { background:rgba(0,0,0,.05); padding:.125rem .5rem; border-radius:.5rem; }
.table-3d th, .table-3d td { white-space: nowrap; }
.card-3d { background:white; border:1px solid rgba(0,0,0,.08); border-radius:1rem; }
.btn-3d { background:white; border:1px solid rgba(0,0,0,.1); border-radius:.5rem; }
</style>
