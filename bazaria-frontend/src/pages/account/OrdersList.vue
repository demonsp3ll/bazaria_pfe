<template>
  <section class="max-w-5xl mx-auto p-6">
    <div class="card-3d p-6">
      <div class="flex items-center justify-between mb-4">
        <h1 class="text-xl font-semibold">Your orders</h1>
        <router-link :to="{ name: 'public.shop' }" class="btn-3d px-3 py-1.5">Continue shopping</router-link>
      </div>

      <div v-if="loading" class="text-sm text-neutral-600">Loading…</div>
      <div v-else-if="!rows.length" class="text-sm text-neutral-700">No orders yet.</div>

      <ul v-else class="divide-y">
        <li v-for="o in rows" :key="o.id" class="py-3 flex items-start justify-between gap-4">
          <div class="min-w-0">
            <div class="text-sm">
              <span class="font-mono font-medium">{{ o.order_number }}</span>
              <span class="text-neutral-500"> • {{ fmtDate(o.created_at) }}</span>
            </div>
            <div class="text-xs mt-1 text-neutral-600">
              <span class="mr-3"><span class="text-neutral-500">Status:</span> <span class="font-medium">{{ o.status }}</span></span>
              <span class="mr-3"><span class="text-neutral-500">Payment:</span> <span class="font-medium">{{ o.payment_status }}</span></span>
              <span><span class="text-neutral-500">Items:</span> {{ (o.items?.length ?? 0) }}</span>
            </div>
          </div>
          <div class="flex items-center gap-3 shrink-0">
            <div class="text-sm font-medium whitespace-nowrap">{{ money(o.total_amount, o.currency) }}</div>
            <router-link :to="{ name: detailRouteName, params: { id: o.id } }" class="btn-3d px-3 py-1.5">View</router-link>
          </div>
        </li>
      </ul>

      <div v-if="links.length" class="mt-4 flex flex-wrap gap-2">
        <button v-for="l in links" :key="l.label"
                class="btn-3d px-3 py-1.5 text-sm"
                :disabled="!l.url || l.active"
                :class="[{ '!bg-neutral-800 text-white': l.active }]"
                @click="go(l.url)">
          <span v-html="cleanLabel(l.label)"></span>
        </button>
      </div>

      <div v-if="err" class="mt-4 text-red-700 bg-red-50 border border-red-200 rounded p-3 text-sm whitespace-pre-wrap">{{ err }}</div>
    </div>
  </section>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import api from '@/lib/api'

const loading = ref(true)
const err = ref('')
const rows = ref([])
const links = ref([])
const detailRouteName = 'buyer.orders.show' // we’ll add this route next step

function cleanLabel(html) {
  return String(html).replace(/&laquo;|&raquo;/g, '').trim() || '…'
}

function parsePage(url) {
  try { return new URL(url).searchParams.get('page') } catch { return null }
}

async function load(page = 1) {
  loading.value = true; err.value = ''
  try {
    const { data } = await api.get('/buyer/orders', { params: { page } })
    console.log('orders data', data)
    // Laravel paginator shape
    rows.value = data?.data ?? data?.orders?.data ?? []
    links.value = data?.links ?? data?.orders?.links ?? []
  } catch (e) {
    err.value = e?.response?.data?.message || e?.message || 'Failed to load orders'
  } finally {
    loading.value = false
  }
}

function go(url) {
  const p = parsePage(url)
  if (p) load(p)
}

function fmtDate(iso) {
  if (!iso) return '—'
  const d = new Date(iso); return isNaN(d) ? '—' : d.toLocaleString()
}

function money(n, ccy = 'MAD') {
  const v = Number(n || 0)
  try { return new Intl.NumberFormat(undefined, { style: 'currency', currency: (ccy||'MAD').toUpperCase() }).format(v) }
  catch { return `${v.toFixed(2)} ${ccy || ''}`.trim() }
}

onMounted(() => load(1))
</script>
