<template>
  <section class="max-w-5xl mx-auto p-6">
    <div class="card-3d p-6">
      <div class="flex items-start justify-between gap-4">
        <div>
          <h1 class="text-xl font-semibold">
            Order <span class="font-mono">{{ o.order_number }}</span>
          </h1>
          <div class="text-sm text-neutral-600 mt-1">
            Placed: {{ fmtDate(o.created_at) }} • Status: <b>{{ o.status }}</b> • Payment: <b>{{ o.payment_status }}</b>
          </div>
        </div>
        <div class="flex gap-2">
          <!-- Smart back: refunds -> refunds page, disputes -> disputes, else orders list -->
          <button class="btn-3d px-3 py-1.5" @click="goBack">Back</button>
          <button class="btn-3d btn-3d--danger px-3 py-1.5"
                  :disabled="cancelBusy || !canCancel"
                  @click="cancelOrder">
            <span v-if="cancelBusy">Cancelling…</span>
            <span v-else>Cancel order</span>
          </button>
        </div>
      </div>

      <div v-if="loading" class="mt-4 text-sm text-neutral-600">Loading…</div>
      <div v-else>
        <!-- Addresses -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-6">
          <div class="rounded border p-4">
            <div class="font-medium mb-2">Billing</div>
            <div v-html="addrHtml(o.billing_address)"></div>
          </div>
          <div class="rounded border p-4">
            <div class="font-medium mb-2">Shipping</div>
            <div v-html="addrHtml(o.shipping_address || o.billing_address)"></div>
          </div>
        </div>

        <!-- Items -->
        <div class="mt-6">
          <h2 class="text-lg font-semibold mb-2">Items</h2>
          <ul class="divide-y">
            <li
              v-for="it in o.items || []"
              :key="it.id"
              :id="`item-${it.id}`"
              class="py-3 flex items-start justify-between gap-4"
            >
              <div class="min-w-0">
                <div class="text-sm font-medium">
                  {{ it.product_name || ('Product #'+it.product_id) }}
                </div>
                <div class="text-xs text-neutral-600">
                  SKU: {{ it.variant_sku || '—' }}
                  <span class="ml-2">× {{ it.quantity }}</span>
                  <span class="ml-2">Line status: <b>{{ it.status }}</b></span>
                  <span v-if="it.return_status && it.return_status!=='none'" class="ml-2">Return: <b>{{ it.return_status }}</b></span>
                  <span v-if="it.dispute_status && it.dispute_status!=='none'" class="ml-2">Dispute: <b>{{ it.dispute_status }}</b></span>

                  <!-- Refund status chip -->
                  <span
                    v-if="refundByItem[it.id]"
                    class="ml-2 inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-medium"
                    :class="refundColorClass(refundByItem[it.id].status)"
                    :title="refundTitle(it)"
                  >
                    💸 {{ refundStatusLabel(refundByItem[it.id].status) }}
                  </span>
                </div>
              </div>

              <div class="shrink-0 text-right">
                <div class="text-sm font-medium">{{ money(it.total_price, o.currency) }}</div>

                <div class="mt-2 flex flex-wrap gap-2 justify-end">
                  <button class="btn-3d px-2 py-1 text-xs"
                          :disabled="busyId===it.id || (it.return_status && it.return_status!=='none')"
                          @click="returnItem(it)">
                    Return
                  </button>
                  <button class="btn-3d px-2 py-1 text-xs"
                          :disabled="busyId===it.id || (it.dispute_status && it.dispute_status!=='none')"
                          @click="disputeItem(it)">
                    Dispute
                  </button>

                  <!-- Request refund -->
                  <button
                    class="btn-3d px-2 py-1 text-xs"
                    :disabled="busyId===it.id || refundLocked(it)"
                    :title="refundButtonTitle(it)"
                    @click="requestRefund(it)"
                  >
                    Request refund
                  </button>
<button
  class="btn-3d btn-3d--danger px-2 py-1 text-xs"
  :disabled="busyId===it.id || !canCancelItem(it)"
  :title="cancelItemTitle(it)"
  @click="cancelItem(it)"
>
  Cancel item
</button>

                  <!-- Open thread button (shows if conversation exists OR any flow active) -->
                  <button
                    v-if="it.conversation_id || (it.dispute_status && it.dispute_status !== 'none') || (it.return_status && it.return_status !== 'none')"
                    class="btn-3d px-2 py-1 text-xs"
                    :disabled="busyId===it.id"
                    @click="openThreadFor(it)"
                  >
                    Open thread
                  </button>
                </div>
              </div>
            </li>
          </ul>
        </div>

        <!-- Totals -->
        <div class="mt-6 rounded border p-4">
          <div class="flex justify-between text-sm">
            <span class="text-neutral-600">Subtotal</span><span class="font-medium">{{ money(o.subtotal, o.currency) }}</span>
          </div>
          <div class="flex justify-between text-sm">
            <span class="text-neutral-600">Shipping</span><span class="font-medium">{{ money(o.shipping_amount, o.currency) }}</span>
          </div>
          <div class="flex justify-between text-sm">
            <span class="text-neutral-600">Tax</span><span class="font-medium">{{ money(o.tax_amount, o.currency) }}</span>
          </div>
          <div class="h-px bg-neutral-200 my-2"></div>
          <div class="flex justify-between font-semibold">
            <span>Total</span><span>{{ money(o.total_amount, o.currency) }}</span>
          </div>
        </div>

        <div v-if="err" class="mt-4 text-red-700 bg-red-50 border border-red-200 rounded p-3 text-sm whitespace-pre-wrap">{{ err }}</div>
        <div v-if="ok" class="mt-4 text-green-700 bg-green-50 border border-green-200 rounded p-3 text-sm">{{ ok }}</div>
      </div>

      <!-- ===== Dispute/Return Drawer ===== -->
      <transition name="fade">
        <div v-if="thread.open" class="fixed inset-0 z-40">
          <div class="absolute inset-0 bg-black/30" @click="closeThread"></div>

          <aside class="absolute right-0 top-0 h-full w-full sm:w-[480px] bg-white shadow-2xl z-50 flex flex-col">
            <div class="p-4 border-b flex items-center justify-between">
              <div>
                <div class="text-sm text-neutral-600">Conversation</div>
                <div class="font-medium text-sm">
                  Item #{{ thread.item?.id }} — {{ thread.item?.product_name || ('Product #'+thread.item?.product_id) }}
                </div>
                <div class="text-xs text-neutral-500">
                  <span v-if="thread.kind==='disputes'">Dispute</span><span v-else>Return</span> •
                  Status: <b>{{ thread.item?.dispute_status || thread.item?.return_status || 'none' }}</b>
                </div>
              </div>
              <button class="btn-3d px-3 py-1.5" @click="closeThread">
                {{ route.query.from === 'disputes'
                    ? 'Back to disputes'
                    : route.query.from === 'refunds'
                      ? 'Back to refunds'
                      : 'Close' }}
              </button>
            </div>

            <div class="flex-1 overflow-y-auto p-4 space-y-3" ref="scrollArea">
              <div v-if="thread.loading" class="text-sm text-neutral-600">Loading messages…</div>
              <div v-else-if="!messages.length" class="text-sm text-neutral-700">No messages yet. Be the first to say something.</div>

              <div v-else v-for="m in messages" :key="m.id" class="flex items-start gap-2"
                   :class="m._me ? 'justify-end' : 'justify-start'">
                <div class="max-w-[85%] rounded-lg px-3 py-2 text-sm"
                     :class="m._me ? 'bg-neutral-800 text-white' : 'bg-neutral-100'">
                  <div class="text-[10px] opacity-70 mb-0.5">
                    {{ m._me ? 'You' : (m.sender_name || m.sender?.name || 'Support') }} • {{ fmtTime(m.created_at) }}
                  </div>
                  <div class="whitespace-pre-wrap break-words">{{ m.message }}</div>

                  <div v-if="m.attachments && m.attachments.length" class="mt-1 space-y-1">
                    <div v-for="(att, i) in m.attachments" :key="i">
                      <a :href="att.url || att" target="_blank" class="underline break-all text-xs">Attachment {{ i+1 }}</a>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <form class="p-3 border-t space-y-2" @submit.prevent="sendMessage">
              <textarea v-model.trim="composer.text" rows="3" class="w-full rounded border px-3 py-2 text-sm"
                        placeholder="Type your message…" :disabled="posting || thread.locked"></textarea>

              <div class="flex items-center justify-between">
                <div class="text-xs text-neutral-500">Attachments supported if you provide URLs.</div>
                <div class="flex items-center gap-2">
                  <span v-if="thread.locked" class="text-xs text-neutral-500">Thread is closed</span>
                  <button type="submit" class="btn-3d-primary px-3 py-1.5"
                          :disabled="posting || thread.locked || !composer.text">
                    <span v-if="posting">Sending…</span><span v-else>Send</span>
                  </button>
                </div>
              </div>

              <div v-if="thread.err" class="text-xs text-red-600">{{ thread.err }}</div>
            </form>
          </aside>
        </div>
      </transition>
      <!-- ===== /Drawer ===== -->
    </div>
  </section>
</template>

<script setup>
import { ref, reactive, onMounted, onUnmounted, computed, nextTick } from 'vue'
import api from '@/lib/api'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/store/auth'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const id = Number(route.params.id)

const loading = ref(true)
const cancelBusy = ref(false)
const busyId = ref(null)
const err = ref('')
const ok = ref('')
const refundByItem = ref({}) // { [order_item_id]: latest refund req summary }
const o = reactive({})
const initialThreadId = ref(Number(route.query.thread || 0))

const canCancel = computed(() => {
  if (!o || !o.status) return false
  if (String(o.status).toLowerCase() === 'canceled') return false
  const progressed = (o.seller_orders || []).some(so =>
    ['processing','shipped','delivered','canceled','refunded'].includes(String(so.status).toLowerCase())
  )
  return !progressed
})

function goBack() {
  const q = route.query || {}
  if (q.from === 'refunds') {
    router.push({ name: 'buyer.refunds', query: { order_id: q.order_id || id } })
    return
  }
  if (q.from === 'disputes') {
    router.push({ name: 'buyer.disputes' })
    return
  }
  router.push({ name: 'buyer.orders' })
}

/* ---- Refund status helpers (optional locking logic) ---- */
function refundLocked(it) {
  const r = refundByItem.value[it.id]
  const k = String(r?.status || '').toLowerCase()
  return ['pending','processing','approved','processed'].includes(k)
}
function refundButtonTitle(it) {
  const r = refundByItem.value[it.id]
  if (!r) return 'Refund item price only. Shipping is not refundable.'
  const k = String(r.status || '').toLowerCase()
  if (k === 'processed') return 'Already refunded'
  if (k === 'pending' || k === 'processing' || k === 'approved') return 'Refund request in progress'
  if (k === 'denied') return 'Previous request denied — you may try again if something changed'
  if (k === 'canceled') return 'Previous request canceled — you may submit a new one'
  return 'Refund item price only. Shipping is not refundable.'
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
function refundTitle(it) {
  const r = refundByItem.value[it.id]
  if (!r) return 'No refund request'
  const made = r.created_at ? new Date(r.created_at).toLocaleString() : ''
  const done = r.processed_at ? new Date(r.processed_at).toLocaleString() : ''
  const amt  = (r.amount != null) ? money(r.amount, r.currency || o.currency) : ''
  const note = r.note ? ` — ${r.note}` : ''
  const k = String(r.status || '').toLowerCase()
  if (k === 'processed') return `Refunded ${amt} on ${done}${note}`
  if (k === 'approved')  return `Approved for ${amt} on ${made}${note}`
  if (k === 'pending' || k === 'processing') return `Requested ${amt} on ${made}${note}`
  if (k === 'denied')    return `Denied on ${done || made}${note}`
  return `Status: ${refundStatusLabel(k)}${note}`
}

async function loadRefundStatuses() {
  if (!o?.id && !id) return
  try {
    const { data } = await api.get('/buyer/refund-requests', { params: { order_id: o.id || id } })
    const map = {}
    ;(data?.items || []).forEach(r => { map[r.order_item_id] = r })
    refundByItem.value = map
  } catch (e) {
    console.warn('refund status load failed', e?.response?.data || e?.message)
  }
}

async function load() {
  loading.value = true; err.value = ''; ok.value = ''
  try {
    const { data } = await api.get(`/buyer/orders/${id}`)
    Object.assign(o, data, {
      items: data.items || data.order_items || [],
      seller_orders: data.seller_orders || data.sellerOrders || [],
    })
    await loadRefundStatuses()

    if (initialThreadId.value) {
      const it = (o.items || []).find(i => Number(i.id) === initialThreadId.value)
      if (it && (it.conversation_id || it.dispute_status !== 'none' || it.return_status !== 'none')) {
        openThreadFor(it)
        await nextTick()
        document.getElementById(`item-${it.id}`)?.scrollIntoView({ behavior: 'smooth', block: 'center' })
      }
    }
  } catch (e) {
    err.value = e?.response?.data?.message || e?.message || 'Failed to load order'
  } finally {
    loading.value = false
  }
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
function fmtTime(iso) { return fmtDate(iso) }
function addrHtml(a) {
  if (!a) return '<span class="text-neutral-500">—</span>'
  const safe = (x) => (x==null ? '' : String(x))
  return [
    `<div class="font-medium">${safe(a.full_name||a.name)}</div>`,
    safe(a.phone) ? `<div class="text-neutral-600">${safe(a.phone)}</div>` : '',
    `<div>${safe(a.address_line1||a.line1||'')}</div>`,
    safe(a.address_line2||a.line2) ? `<div>${safe(a.address_line2||a.line2)}</div>` : '',
    `<div>${safe(a.city)}${a.state? ', '+safe(a.state): (a.region? ', '+safe(a.region):'')} ${safe(a.postal_code||'')}</div>`,
    `<div class="uppercase text-neutral-600">${safe(a.country||a.country_code||'')}</div>`,
  ].filter(Boolean).join('')
}
function sellerOrderFor(it) {
  return (o.seller_orders || []).find(so => Number(so.id) === Number(it.seller_order_id))
}
function canCancelItem(it) {
  const st = String(it?.status || '').toLowerCase()
  if (['canceled','refunded'].includes(st)) return false
  const hasReturn  = it?.return_status  && String(it.return_status).toLowerCase()  !== 'none'
  const hasDispute = it?.dispute_status && String(it.dispute_status).toLowerCase() !== 'none'
  if (hasReturn || hasDispute) return false
  const so = sellerOrderFor(it)
  if (!so) return true
  const s = String(so.status || '').toLowerCase()
  const progressed = ['shipped','delivered','completed'].includes(s) || !!so.shipped_at || !!so.delivered_at
  return !progressed
}
function cancelItemTitle(it) {
  if (canCancelItem(it)) return 'Cancel before shipment'
  const st = String(it?.status || '').toLowerCase()
  if (['canceled','refunded'].includes(st)) return 'Already canceled'
  const so = sellerOrderFor(it)
  if (so && (['shipped','delivered','completed'].includes(String(so.status||'').toLowerCase()) || so.shipped_at || so.delivered_at)) {
    return 'Already shipped'
  }
  if (it?.return_status && String(it.return_status).toLowerCase() !== 'none') return 'Has active return'
  if (it?.dispute_status && String(it.dispute_status).toLowerCase() !== 'none') return 'Has active dispute'
  return 'Not cancelable'
}
async function cancelItem(it) {
  if (!confirm('Cancel this item?')) return
  busyId.value = it.id; err.value=''; ok.value=''
  try {
    const { data } = await api.post(`/buyer/orders/${id}/items/${it.id}/cancel`)
    ok.value = data?.message || 'Item canceled'
    await load()
    await nextTick()
    document.getElementById(`item-${it.id}`)?.scrollIntoView({ behavior: 'smooth', block: 'center' })
  } catch (e) {
    err.value = e?.response?.data?.message || e?.message || 'Cancel item failed'
  } finally {
    busyId.value = null
  }
}


/* ---- Actions ---- */
async function cancelOrder() {
  if (!confirm('Cancel this order? If it has started processing, it will be rejected.')) return
  cancelBusy.value = true; err.value=''; ok.value=''
  try {
    const { data } = await api.post(`/buyer/orders/${id}/cancel`)
    ok.value = data?.message || 'Order canceled'
    await load()
  } catch (e) {
    err.value = e?.response?.data?.message || e?.message || 'Cancel failed'
  } finally {
    cancelBusy.value = false
  }
}

async function returnItem(it) {
  const reason = prompt('Reason for return? (keep it short)')
  if (reason === null) return
  busyId.value = it.id; err.value=''; ok.value=''
  try {
    const { data } = await api.post(`/buyer/orders/${id}/returns`, {
      order_item_id: it.id,
      reason: reason || 'N/A'
    })
    ok.value = data?.message || 'Return requested'
    const cid = data?.conversation?.id || data?.conversation_id || data?.item?.conversation_id || null
    if (cid) {
      it.conversation_id = cid
      openThreadFor(it)
    } else {
      await load()
      const fresh = (o.items || []).find(x => x.id === it.id)
      if (fresh && (fresh.conversation_id || fresh.return_status !== 'none')) openThreadFor(fresh)
    }
  } catch (e) {
    err.value = e?.response?.data?.message || e?.message || 'Return request failed'
  } finally {
    busyId.value = null
  }
}

async function disputeItem(it) {
  const reason = prompt('What went wrong? This opens a dispute thread.')
  if (reason === null) return
  busyId.value = it.id; err.value=''; ok.value=''
  try {
    const { data } = await api.post(`/buyer/orders/${id}/disputes`, {
      order_item_id: it.id,
      reason: reason || 'N/A'
    })
    ok.value = data?.message || 'Dispute opened'
    const cid = data?.conversation?.id || data?.conversation_id || data?.item?.conversation_id || null
    if (cid) {
      it.conversation_id = cid
      openThreadFor(it)
    } else {
      await load()
      const fresh = (o.items || []).find(x => x.id === it.id)
      if (fresh && (fresh.conversation_id || fresh.dispute_status !== 'none')) openThreadFor(fresh)
    }
  } catch (e) {
    err.value = e?.response?.data?.message || e?.message || 'Dispute failed'
  } finally {
    busyId.value = null
  }
}

/* ---- Thread (dispute/return chat) ---- */
const thread = reactive({
  open: false,
  item: null,   // current order item
  kind: 'disputes', // 'disputes' | 'returns'
  loading: false,
  err: '',
  locked: false,
})
const messages = ref([])
const posting = ref(false)
const composer = reactive({ text: '' })
const scrollArea = ref(null)
let pollTimer = null

function inferKindFromItem(it) {
  const hasDispute = it?.dispute_status && String(it.dispute_status).toLowerCase() !== 'none'
  const hasReturn  = it?.return_status && String(it.return_status).toLowerCase() !== 'none'
  if (hasDispute) return 'disputes'
  if (hasReturn)  return 'returns'
  return 'disputes'
}

function openThreadFor(it) {
  thread.item = it
  thread.kind = inferKindFromItem(it)
  thread.open = true
  thread.locked = ['resolved','resolved_buyer','resolved_seller','refunded','closed']
    .includes(String(it.dispute_status || it.return_status || '').toLowerCase())
  composer.text = ''; thread.err = ''
  loadThread().then(() => nextTick(scrollToBottom))
  startPolling()
}

function closeThread() {
  thread.open = false
  stopPolling()
  const q = route.query || {}
  if (q.from === 'disputes') {
    router.replace({ name: 'buyer.disputes' })
  } else if (q.from === 'refunds') {
    router.replace({ name: 'buyer.refunds', query: { order_id: q.order_id || o.id } })
  }
}

function startPolling() {
  stopPolling()
  pollTimer = setInterval(() => { if (thread.open) loadThread(true) }, 8000)
}
function stopPolling() {
  if (pollTimer) { clearInterval(pollTimer); pollTimer = null }
}

function myId() { return (auth?.user && auth.user.id) || null }

async function loadThread(silent = false) {
  const it = thread.item
  if (!it) return
  const kind = thread.kind || inferKindFromItem(it)
  if (!silent) { thread.loading = true; thread.err = '' }
  try {
    const { data } = await api.get(`/buyer/${kind}/${it.id}/messages`)
    const rows = Array.isArray(data?.messages) ? data.messages : (Array.isArray(data) ? data : [])
    const uid = myId()
    messages.value = rows.map(r => {
      let atts = r.attachments
      if (typeof atts === 'string') {
        try { atts = JSON.parse(atts) } catch { atts = [] }
      }
      return {
        id: r.id,
        message: r.message || r.text || '',
        attachments: Array.isArray(atts) ? atts : [],
        created_at: r.created_at || r.timestamp,
        sender_id: r.sender_id || r.sender?.id,
        sender_name: r.sender_name || r.sender?.name || null,
        _me: uid && (uid === (r.sender_id || r.sender?.id)),
      }
    })
    if (!silent) nextTick(scrollToBottom)
  } catch (e) {
    thread.err = e?.response?.data?.message || e?.message || 'Failed to load messages'
  } finally {
    if (!silent) thread.loading = false
  }
}

function scrollToBottom() {
  const el = scrollArea.value
  if (el) el.scrollTop = el.scrollHeight
}

async function sendMessage() {
  const it = thread.item
  if (!it) return
  const kind = inferKindFromItem(it)
  if (!composer.text) return
  posting.value = true; thread.err = ''
  try {
    await api.post(`/buyer/${kind}/${it.id}/messages`, { message: composer.text })
    composer.text = ''
    await loadThread(true)
    nextTick(scrollToBottom)
  } catch (e) {
    thread.err = e?.response?.data?.message || e?.message || 'Failed to send'
  } finally {
    posting.value = false
  }
}

/* ---- Refund request ---- */
async function requestRefund(it) {
  const maxHint = money(it.total_price, o.currency)
  const def = Number(it.total_price || 0)
  const input = prompt(
    `Refund amount for this item (max ${maxHint}). Shipping is NOT refundable.`,
    def ? def.toFixed(2) : ''
  )
  if (input === null) return

  let amount = parseFloat(String(input).replace(',', '.'))
  if (!isFinite(amount) || amount <= 0) {
    alert('Enter a valid positive number.'); return
  }

  busyId.value = it.id; err.value=''; ok.value=''
  try {
    await api.post('/buyer/refund-requests', {
      order_id: o.id || id,
      order_item_id: it.id,
      amount
    })
    ok.value = 'Refund request submitted'
    await loadRefundStatuses()
    if (it.conversation_id) {
      openThreadFor(it)
    } else {
      await load()
      const fresh = (o.items || []).find(x => x.id === it.id)
      if (fresh?.conversation_id) openThreadFor(fresh)
    }
  } catch (e) {
    const msg = e?.response?.data?.message || e?.message || 'Refund request failed'
    const max = e?.response?.data?.max_refundable
    alert(max != null ? `${msg}\nMax refundable: ${money(max, o.currency)}.` : msg)
    err.value = msg
  } finally {
    busyId.value = null
  }
}

onMounted(load)
onUnmounted(stopPolling)
</script>
