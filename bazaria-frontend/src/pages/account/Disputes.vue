<template>
  <section class="max-w-5xl mx-auto p-6">
    <div class="card-3d p-6">
      <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold">Disputes & Returns</h1>
        <button class="btn-3d px-3 py-1.5" @click="$router.push({ name:'buyer.orders' })">My Orders</button>
      </div>

      <div v-if="loading" class="mt-4 text-sm text-neutral-600">Loading…</div>

      <div v-else>
        <div v-if="err" class="mt-3 text-red-700 bg-red-50 border border-red-200 rounded p-3 text-sm whitespace-pre-wrap">{{ err }}</div>

        <div v-if="!rows.length && !err" class="mt-4 text-sm text-neutral-700">
          You have no disputes or returns yet.
        </div>

        <ul v-else class="mt-4 divide-y">
          <li v-for="it in rows" :key="it.id" class="py-4 flex items-start justify-between gap-4">
            <div class="min-w-0">
              <div class="text-sm font-medium">
                {{ it.product_name || ('Product #' + it.product_id) }}
                <span class="ml-1 text-xs text-neutral-500"> • Order {{ it.order_number }}</span>
              </div>
              <div class="text-xs text-neutral-600">
                {{ it.variant_sku ? `SKU: ${it.variant_sku}` : 'SKU: —' }}
                <span class="ml-2">× {{ it.quantity }}</span>
                <span class="ml-2">Line: <b>{{ it.status }}</b></span>
                <span v-if="it.dispute_status && it.dispute_status!=='none'" class="ml-2">Dispute: <b>{{ it.dispute_status }}</b></span>
                <span v-if="it.return_status && it.return_status!=='none'" class="ml-2">Return: <b>{{ it.return_status }}</b></span>
             
              </div>
            </div>

            <div class="shrink-0 text-right">
              <div class="text-sm font-medium">{{ money(it.total_price, it.currency || 'MAD') }}</div>

              <div class="mt-2 flex flex-wrap gap-2 justify-end">
                <button class="btn-3d px-2 py-1 text-xs" @click="openThread(it)">
                  Open thread
                </button>

                <!-- Escalate (hidden if resolved OR already escalated) -->
                <!-- Escalate (hidden if resolved OR already escalated) -->
<button
  v-if="it.dispute_status && it.dispute_status !== 'none' && !isResolved(it.dispute_status) && !it.is_escalated"
  class="btn-3d btn-3d--danger px-2 py-1 text-xs"
  :disabled="escalatingId===it.id"
  @click="escalate(it)"
>
  <span v-if="escalatingId===it.id">Escalating…</span>
  <span v-else>Escalate</span>
</button>

<!-- Hint shown in the same spot when already escalated -->
<span
  v-else-if="it.is_escalated"
  class="inline-flex items-center gap-1 rounded-full border border-amber-300 bg-amber-50 text-amber-700 px-2 py-1 text-xs cursor-not-allowed"
  :title="`Already escalated on ${formatDate(it.escalated_at)}`"
>
  ⏫ Already escalated
</span>


               <!-- Mark resolved (disabled if escalated or while closing) -->
<button
  v-if="it.dispute_status && it.dispute_status !== 'none' && !isResolved(it.dispute_status)"
  class="btn-3d btn-3d--success px-2 py-1 text-xs"
  :class="(closingId===it.id || it.is_escalated) ? 'opacity-60 cursor-not-allowed' : ''"
  :disabled="closingId===it.id || it.is_escalated"
  :title="it.is_escalated ? `Awaiting admin review since ${formatDate(it.escalated_at)} — you can’t mark this resolved yet.` : 'Mark this thread resolved'"
  @click="!it.is_escalated && closeDispute(it)"
  aria-disabled="true"
>
  <span v-if="closingId===it.id">Closing…</span>
  <span v-else-if="it.is_escalated">Awaiting admin</span>
  <span v-else>Mark resolved</span>
</button>
<!-- Status chip when already resolved -->
<span
  v-if="isResolved(it.dispute_status)"
  class="inline-flex items-center gap-1 rounded-full border border-emerald-300 bg-emerald-50 text-emerald-700 px-2 py-1 text-xs cursor-default"
  :title="`Resolved (${it.dispute_status})`"
>
  ✅ Resolved
</span>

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
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/lib/api'

const router = useRouter()

const loading = ref(true)
const err = ref('')
const rows = ref([])
const meta = reactive({
  current_page: 1,
  last_page: 1,
  per_page: 10,
  total: 0,
})
const closingId = ref(null)
const escalatingId = ref(null)

function money(n, ccy='MAD') {
  const v = Number(n || 0)
  try { return new Intl.NumberFormat(undefined, { style:'currency', currency: (ccy||'MAD').toUpperCase() }).format(v) }
  catch { return `${v.toFixed(2)} ${ccy||''}`.trim() }
}
function isResolved(status) {
  const s = String(status||'').toLowerCase()
  return ['resolved','resolved_buyer','resolved_seller','refunded','closed'].includes(s)
}
function formatDate(s) {
  if (!s) return ''
  try { return new Date(s).toLocaleString() } catch { return s }
}

async function load(page = 1) {
  loading.value = true; err.value = ''
  try {
    const { data } = await api.get('/buyer/disputes', { params: { page } })
    // Laravel paginator shape (+ extra fields from controller)
    rows.value = data?.data || []
    meta.current_page = data?.current_page || page
    meta.last_page    = data?.last_page || 1
    meta.per_page     = data?.per_page || 10
    meta.total        = data?.total || rows.value.length
  } catch (e) {
    err.value = e?.response?.data?.message || e?.message || 'Failed to load'
  } finally {
    loading.value = false
  }
}

function go(p) {
  if (p < 1 || p > meta.last_page) return
  load(p)
}

function openThread(it) {
  router.push({
    name: 'buyer.orders.show',
    params: { id: it.order_id },
    query: { thread: it.id, from: 'disputes' },
  })
}

async function closeDispute(it) {
  if (!confirm('Mark this dispute as resolved?')) return
  closingId.value = it.id
  try {
    await api.post(`/buyer/disputes/${it.id}/close`, { reason: 'Buyer marked resolved' })
    await load(meta.current_page)
  } catch (e) {
    err.value = e?.response?.data?.message || e?.message || 'Failed to close dispute'
  } finally {
    closingId.value = null
  }
}

async function escalate(it) {
  if (!confirm('Escalate this thread to support?')) return
  escalatingId.value = it.id
  try {
    await api.post(`/buyer/disputes/${it.id}/escalate`, { reason: '' })
    await load(meta.current_page)
  } catch (e) {
    err.value = e?.response?.data?.message || e?.message || 'Failed to escalate'
  } finally {
    escalatingId.value = null
  }
}

onMounted(() => load(1))
</script>
