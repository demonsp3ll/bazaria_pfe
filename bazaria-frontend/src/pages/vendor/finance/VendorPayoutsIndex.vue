<!-- src/pages/vendor/finance/VendorPayoutsIndex.vue -->
<template>
  <section class="max-w-[1100px] mx-auto p-4 space-y-4">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-semibold">Payouts</h1>
      <div class="flex items-center gap-2">
        <select v-model="status" class="input-3d px-3 py-2">
          <option value="">All</option>
          <option value="pending">Pending</option>
          <option value="processing">Processing</option>
          <option value="paid">Paid</option>
          <option value="failed">Failed</option>
          <option value="canceled">Canceled</option>
        </select>
      </div>
    </div>

    <div class="card-3d overflow-x-auto">
      <table class="min-w-full text-sm table-3d">
        <thead class="text-neutral-600">
          <tr class="text-left border-b">
            <th class="py-2 pr-4">ID</th>
            <th class="py-2 pr-4">Amount</th>
            <th class="py-2 pr-4">Status</th>
            <th class="py-2 pr-4">Requested</th>
            <th class="py-2 pr-4">Scheduled</th>
            <th class="py-2 pr-4">Paid</th>
            <th class="py-2 pr-4">Reference</th>
            <th class="py-2 pr-4">Action</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="p in rows" :key="p.id" class="border-b">
            <td class="py-2 pr-4">{{ p.id }}</td>
            <td class="py-2 pr-4 font-medium">{{ money(p.amount, p.currency) }}</td>
            <td class="py-2 pr-4"><span class="badge-3d">{{ p.status }}</span></td>
            <td class="py-2 pr-4">{{ fmtDateTime(p.requested_at) || '—' }}</td>
            <td class="py-2 pr-4">{{ fmtDateTime(p.scheduled_at) || '—' }}</td>
            <td class="py-2 pr-4">{{ fmtDateTime(p.paid_at) || '—' }}</td>
            <td class="py-2 pr-4">{{ p.reference || '—' }}</td>
            <td class="py-2 pr-4">
              <router-link :to="`/vendor/finance/payouts/${p.id}`" class="btn-3d px-2 py-1">Open</router-link>
            </td>
          </tr>
          <tr v-if="!loading && rows.length===0">
            <td class="py-4 text-neutral-600" colspan="8">No payouts.</td>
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
import { ref, onMounted, watch } from 'vue'
import api from '@/lib/api'

const loading = ref(false)
const error = ref(null)
const page = ref(1)
const lastPage = ref(1)
const status = ref('')
const rows = ref([])

function fmtDateTime(s){ return s ? new Date(s).toLocaleString() : '' }
function money(n, ccy='MAD'){
  const v = Number(n||0)
  try { return new Intl.NumberFormat(undefined,{style:'currency',currency:ccy,maximumFractionDigits:2}).format(v) }
  catch{ return new Intl.NumberFormat(undefined,{minimumFractionDigits:2,maximumFractionDigits:2}).format(v)+` ${ccy}` }
}

async function fetchPage(){
  try{
    loading.value = true; error.value = null
    const res = await api.get('/vendor/payouts', {
      params: { page: page.value, ...(status.value ? { status: status.value } : {}) }
    })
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
