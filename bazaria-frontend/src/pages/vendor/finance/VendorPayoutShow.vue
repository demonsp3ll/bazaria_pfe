<!-- src/pages/vendor/finance/VendorPayoutShow.vue -->
<template>
  <section class="max-w-[900px] mx-auto p-4 space-y-4">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-semibold">
        Payout <span class="text-neutral-500">#{{ payout?.id }}</span>
      </h1>
      <div class="flex gap-2">
        <router-link to="/vendor/finance/payouts" class="btn-3d px-3 py-2">Back</router-link>
        <router-link
          v-if="payout?.statement_id"
          :to="`/vendor/finance/statements/${payout.statement_id}`"
          class="btn-3d px-3 py-2"
        >Open Statement</router-link>
      </div>
    </div>

    <div v-if="payout" class="grid md:grid-cols-3 gap-4">
      <div class="card-3d p-3">
        <div class="text-xs text-neutral-600">Amount</div>
        <div class="font-semibold">{{ money(payout.amount, payout.currency) }}</div>
      </div>
      <div class="card-3d p-3">
        <div class="text-xs text-neutral-600">Status</div>
        <div><span class="badge-3d">{{ payout.status }}</span></div>
      </div>
      <div class="card-3d p-3">
        <div class="text-xs text-neutral-600">Method</div>
        <div class="font-medium">{{ payout.method || '—' }}</div>
      </div>
      <div class="card-3d p-3">
        <div class="text-xs text-neutral-600">Requested</div>
        <div class="font-medium">{{ fmtDateTime(payout.requested_at) || '—' }}</div>
      </div>
      <div class="card-3d p-3">
        <div class="text-xs text-neutral-600">Scheduled</div>
        <div class="font-medium">{{ fmtDateTime(payout.scheduled_at) || '—' }}</div>
      </div>
      <div class="card-3d p-3">
        <div class="text-xs text-neutral-600">Paid at</div>
        <div class="font-medium">{{ fmtDateTime(payout.paid_at) || '—' }}</div>
      </div>
    </div>

    <div class="card-3d p-3 space-y-1" v-if="payout">
      <div class="text-xs text-neutral-600">Reference</div>
      <div class="font-mono">{{ payout.reference || '—' }}</div>
      <div class="text-xs text-neutral-600 mt-2">Notes</div>
      <div class="text-sm">{{ payout.notes || '—' }}</div>
    </div>

    <div v-if="payout?.statement && payout.statement.id" class="card-3d p-3">
      <div class="text-sm text-neutral-600">Statement</div>
      <div class="flex items-center justify-between">
        <div class="font-medium">
          #{{ payout.statement.id }} • {{ fmtRange(payout.statement.period_start, payout.statement.period_end) }}
        </div>
        <router-link :to="`/vendor/finance/statements/${payout.statement.id}`" class="btn-3d px-3 py-2">Open</router-link>
      </div>
      <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-3 text-sm">
        <div>
          <div class="text-xs text-neutral-600">Net</div>
          <div class="font-semibold">{{ money(payout.statement.net_sales, payout.statement.currency) }}</div>
        </div>
        <div>
          <div class="text-xs text-neutral-600">Commission</div>
          <div class="font-semibold">
            {{ payout.statement.commission_rate }}% ({{ money(payout.statement.commission_amount, payout.statement.currency) }})
          </div>
        </div>
        <div>
          <div class="text-xs text-neutral-600">Payout due</div>
          <div class="font-semibold">{{ money(payout.statement.payout_due, payout.statement.currency) }}</div>
        </div>
        <div>
          <div class="text-xs text-neutral-600">Status</div>
          <div><span class="badge-3d">{{ payout.statement.status }}</span></div>
        </div>
      </div>
    </div>

    <div v-if="loading" class="p-3 text-neutral-600">Loading…</div>
    <div v-if="error" class="p-3 text-red-600 text-sm">{{ error }}</div>
  </section>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/lib/api'

const route = useRoute()
const loading = ref(false)
const error = ref(null)
const payout = ref(null)

function fmtDateTime(s){ return s ? new Date(s).toLocaleString() : '' }
function fmtRange(a,b){ return `${new Date(a).toLocaleDateString()} → ${new Date(b).toLocaleDateString()}` }
function money(n, ccy='MAD'){
  const v = Number(n||0)
  try { return new Intl.NumberFormat(undefined,{style:'currency',currency:ccy,maximumFractionDigits:2}).format(v) }
  catch{ return new Intl.NumberFormat(undefined,{minimumFractionDigits:2,maximumFractionDigits:2}).format(v)+` ${ccy}` }
}

async function load(id){
  try{
    loading.value = true; error.value = null
    const res = await api.get(`/vendor/payouts/${id}`)
    payout.value = res.data
  }catch(e){
    error.value = e?.response?.data?.message || e?.message || 'Error loading'
  } finally{
    loading.value = false
  }
}

onMounted(()=>load(route.params.id))
watch(() => route.params.id, (id)=>{ if(id) load(id) })
</script>

<style scoped>
.card-3d { background:white; border:1px solid rgba(0,0,0,.08); border-radius:1rem; }
.btn-3d { background:white; border:1px solid rgba(0,0,0,.1); border-radius:.5rem; }
.badge-3d { background:rgba(0,0,0,.05); padding:.125rem .5rem; border-radius:.5rem; }
</style>
