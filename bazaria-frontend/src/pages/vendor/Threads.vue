<!-- src/pages/vendor/Threads.vue -->
<template>
  <section class="max-w-6xl mx-auto p-6">
    <div class="flex flex-col lg:flex-row gap-6">
      <!-- Inbox -->
      <aside class="lg:w-1/2">
        <div class="flex items-center justify-between mb-3">
          <h1 class="text-xl font-semibold">Customer Threads</h1>
          <button class="btn-3d px-3 py-1.5" @click="load" :disabled="loading">
            <span v-if="loading">Refreshing…</span><span v-else>Refresh</span>
          </button>
        </div>

        <div v-if="loadErr" class="mb-3 text-xs text-red-700 bg-red-50 border border-red-200 rounded p-2">
          {{ loadErr }}
        </div>

        <div class="card-3d p-0">
          <div v-if="loading" class="p-4 text-sm text-neutral-600">Loading…</div>
          <ul v-else class="divide-y">
            <li
              v-for="t in threadList"
              :key="t.id"
              class="p-4 hover:bg-neutral-50 cursor-pointer"
              :class="current?.id === t.id ? 'bg-neutral-50 ring-1 ring-neutral-200' : ''"
              @click="open(t)"
            >
              <div class="flex items-start justify-between">
                <div class="min-w-0">
                  <div class="font-medium truncate">
                    {{ t.subject || ('Order ' + (t.order_number ?? '—')) }}
                  </div>
                  <div class="text-xs text-neutral-600">
                    <template v-if="isReturn(t)">
                      Return • <b>{{ normReturn(t.return_status) }}</b>
                    </template>
                    <template v-else>
                      Dispute • <b>{{ t.dispute_status || 'open' }}</b>
                    </template>
                    <span v-if="t.order_item_id" class="ml-2">Item #{{ t.order_item_id }}</span>
                  </div>
                </div>
                <div class="text-xs text-neutral-500">
                  {{ fmtDate(t.last_message_at || t.updated_at || t.created_at) }}
                </div>
              </div>
            </li>
          </ul>
          <div v-if="!loading && (!threadList || !threadList.length)" class="p-4 text-sm text-neutral-600">
            No threads.
          </div>
        </div>
      </aside>

      <!-- Thread -->
      <main class="lg:flex-1">
        <div v-if="current" class="card-3d p-0 h-[70vh] flex flex-col">
          <div class="p-4 border-b flex items-center justify-between gap-3 flex-wrap">
            <div class="min-w-0">
              <div class="text-sm text-neutral-600">Conversation #{{ current.id }}</div>
              <div class="font-medium truncate">
                {{ current.subject || ('Order ' + (current.order_number ?? '—')) }}
              </div>
              <div class="text-xs text-neutral-500">
                Order {{ current.order_number || '—' }}
                <span v-if="current.order_item_id">• Item #{{ current.order_item_id }}</span>
                <span v-if="isReturn(current)">• Return: <b>{{ normReturn(current.return_status) }}</b></span>
                <span v-else>• Dispute: <b>{{ current.dispute_status || 'open' }}</b></span>
                <span v-if="current.status">• Thread: <b>{{ current.status }}</b></span>
              </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
              <div v-if="isReturn(current)" class="flex items-center gap-2">
                <div class="text-xs text-neutral-600">Return actions:</div>

                <template v-if="retState === 'requested'">
                  <button class="btn-3d px-3 py-1.5" @click="setReturn('approve')">Approve</button>
                  <button class="btn-3d px-3 py-1.5" @click="setReturn('reject')">Reject</button>
                </template>

                <template v-else-if="retState === 'approved_vendor'">
                  <button class="btn-3d px-3 py-1.5" @click="setReturn('mark_received')">Mark received</button>
                </template>

                <template v-else-if="retState === 'received_vendor'">
                  <button class="btn-3d px-3 py-1.5" @click="openRecommend()">Recommend refund</button>
                </template>

                <template v-else-if="retState === 'pending_admin_refund'">
                  <span class="chip chip-warn">Awaiting admin refund</span>
                </template>

                <template v-else-if="retState === 'refunded_admin'">
                  <span class="chip chip-ok">Refunded by admin</span>
                </template>

                <template v-else>
                  <span class="chip chip-muted">{{ stateBadgeText }}</span>
                </template>
              </div>

              <button class="btn-3d px-3 py-1.5" @click="openReplacement()">Propose replacement</button>
              <button class="btn-3d px-3 py-1.5 !bg-neutral-800 text-white" @click="closeThread" :disabled="closing">
                <span v-if="closing">Closing…</span><span v-else>Close</span>
              </button>
            </div>
          </div>

          <div v-if="isReturn(current)" class="px-4 pt-3 space-y-2">
            <div v-if="retState === 'pending_admin_refund'" class="banner banner-warn">
              The return was received and a refund was recommended. An admin will review and process the refund.
            </div>
            <div v-else-if="retState === 'rejected_vendor'" class="banner banner-muted">
              Return was rejected. You can still message the buyer or propose a replacement.
            </div>
            <div v-else-if="retState === 'resolved_no_refund'" class="banner banner-muted">
              Return resolved without refund (e.g. replacement sent). Thread can be closed.
            </div>
          </div>

          <!-- Messages -->
          <div class="flex-1 overflow-y-auto p-4 space-y-3" ref="scrollArea">
            <div v-if="loadingMsgs" class="text-sm text-neutral-600">Loading…</div>
            <div v-else-if="!messages.length" class="text-sm text-neutral-700">No messages yet.</div>

            <div v-else v-for="m in messages" :key="m.id" class="flex items-start" :class="m._me ? 'justify-end' : 'justify-start'">
              <div class="max-w-[80%] rounded-lg px-3 py-2 text-sm mt-1" :class="m._me ? 'bg-neutral-800 text-white' : 'bg-neutral-100'">
                <div class="text-[10px] opacity-70 mb-0.5">
                  {{ m._me ? 'You' : (m.sender_name || 'Buyer') }} • {{ fmtDate(m.created_at) }}
                </div>
                <div class="whitespace-pre-wrap break-words">{{ m.message }}</div>

                <div v-if="m.attachments?.length" class="mt-1 space-y-1">
                  <div v-for="(att,i) in m.attachments" :key="i">
                    <a :href="att.url || att" target="_blank" class="underline break-all text-xs">Attachment {{ i+1 }}</a>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Composer -->
          <form class="p-3 border-t space-y-2" @submit.prevent="send">
            <textarea
              v-model.trim="composer.text"
              rows="3"
              class="w-full rounded border px-3 py-2 text-sm"
              placeholder="Type your message…"
              :disabled="posting"
            ></textarea>
            <div class="flex items-center justify-between">
              <input type="file" multiple @change="pickFiles" class="text-xs" :disabled="posting" />
              <button class="btn-3d-primary px-3 py-1.5" :disabled="posting || (!composer.text && !composer.files.length)">
                <span v-if="posting">Sending…</span><span v-else>Send</span>
              </button>
            </div>
            <div v-if="composer.files.length" class="text-xs text-neutral-600">
              {{ composer.files.length }} file(s) attached
            </div>
            <div v-if="err" class="text-xs text-red-600">{{ err }}</div>
          </form>
        </div>

        <div v-else class="text-sm text-neutral-600">Pick a thread on the left.</div>
      </main>
    </div>

    <!-- Replacement Proposal dialog -->
    <dialog v-if="replacementUI" open class="modal">
      <form class="modal-box space-y-3" @submit.prevent="proposeReplacement">
        <h3 class="font-semibold">Propose a replacement</h3>
        <p class="text-xs text-neutral-600">
          Send a replacement proposal to the buyer. Add details (SKU, expected ship date, differences, etc.).
        </p>
        <textarea
          v-model.trim="replacement.note"
          rows="4"
          class="w-full border rounded px-2 py-1"
          placeholder="Describe the replacement you will send…"
        ></textarea>
        <div class="flex justify-end gap-2">
          <button type="button" class="btn-3d px-3 py-1.5" @click="replacementUI=false">Cancel</button>
          <button class="btn-3d-primary px-3 py-1.5" :disabled="proposing || !replacement.note">
            <span v-if="proposing">Sending…</span><span v-else>Send proposal</span>
          </button>
        </div>
        <div v-if="err" class="text-xs text-red-600 mt-1">{{ err }}</div>
      </form>
    </dialog>

    <!-- Recommend Refund dialog -->
    <dialog v-if="recommendUI" open class="modal">
      <form class="modal-box space-y-3" @submit.prevent="recommendRefund">
        <h3 class="font-semibold">Recommend a refund to admin</h3>
        <p class="text-xs text-neutral-600">This sends a refund request to admins for approval/processing.</p>

        <div class="grid grid-cols-2 gap-2 text-xs">
          <div class="rounded border bg-neutral-50 p-2">
            <div class="text-neutral-600">Line total</div>
            <div class="font-medium">{{ money(lineTotal, currency) }}</div>
          </div>
          <div class="rounded border bg-neutral-50 p-2">
            <div class="text-neutral-600">Max refundable (est.)</div>
            <div class="font-medium">{{ money(remainingCap, currency) }}</div>
          </div>
        </div>

        <input v-model.number="recommend.amount" type="number" step="0.01" class="w-full border rounded px-2 py-1"
               :placeholder="`Amount (≤ ${money(remainingCap, currency)})`" />
        <textarea v-model.trim="recommend.note" rows="3" class="w-full border rounded px-2 py-1"
                  placeholder="Note to admin (optional)"></textarea>
        <div class="flex justify-end gap-2">
          <button type="button" class="btn-3d px-3 py-1.5" @click="recommendUI=false">Cancel</button>
          <button class="btn-3d-primary px-3 py-1.5" :disabled="recommending || remainingCap <= 0">
            <span v-if="recommending">Sending…</span><span v-else>Recommend</span>
          </button>
        </div>
        <div v-if="err" class="text-xs text-red-600 mt-1">{{ err }}</div>
      </form>
    </dialog>
  </section>
</template>

<script setup>
import { ref, reactive, onMounted, nextTick, computed, watch } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import api from '@/lib/api'

const router = useRouter()
const route  = useRoute()


const threads = reactive({ data: [] })
const loading = ref(true)
const loadErr = ref('')

const current = ref(null)
const messages = ref([])
const loadingMsgs = ref(false)
const posting = ref(false)
const closing = ref(false)
const err = ref('')
const scrollArea = ref(null)
const returnTo = ref(null)

const composer = reactive({ text: '', files: [] })


const replacementUI = ref(false)
const replacement = reactive({ note: '' })
const proposing = ref(false)


const recommendUI = ref(false)
const recommend = reactive({ amount: null, note: '' })
const recommending = ref(false)
const priorRefunds = ref(0)


function normalizeList(payload) {
  if (Array.isArray(payload)) return payload
  if (Array.isArray(payload?.data)) return payload.data
  if (Array.isArray(payload?.items)) return payload.items
  if (Array.isArray(payload?.threads)) return payload.threads
  if (Array.isArray(payload?.results)) return payload.results
  return []
}
function normalizeMessages(payload) {
  if (Array.isArray(payload?.messages)) return payload.messages
  if (Array.isArray(payload?.data)) return payload.data
  if (Array.isArray(payload?.items)) return payload.items
  if (Array.isArray(payload)) return payload
  return []
}

const threadList = computed(() => normalizeList(threads))

const isReturn = (t) => String(t?.return_status ?? 'none').toLowerCase() !== 'none'

const retStateRaw = computed(() => String(current.value?.return_status || 'none').toLowerCase())
const retState = computed(() => mapReturn(retStateRaw.value))
const stateBadgeText = computed(() => {
  if (retState.value === 'none') return 'No return'
  if (['rejected_vendor','resolved_no_refund'].includes(retState.value)) return 'Return closed'
  return retState.value
})

const currency = computed(() => String(current.value?.currency || current.value?.order_currency || 'MAD').toUpperCase())
const lineTotal = computed(() => Number(current.value?.total_price || 0))
const remainingCap = computed(() => Math.max(0, lineTotal.value - Number(priorRefunds.value || 0)))

function normReturn(s) {
  const k = String(s || 'none').toLowerCase()
  const m = mapReturn(k)
  const friendly = {
    requested: 'requested',
    approved_vendor: 'approved',
    received_vendor: 'received',
    pending_admin_refund: 'pending admin refund',
    refunded_admin: 'refunded',
    rejected_vendor: 'rejected',
    resolved_no_refund: 'resolved (no refund)',
    none: 'none',
  }
  return friendly[m] ?? m
}
function mapReturn(k) {
  if (['requested'].includes(k)) return 'requested'
  if (['approved','approved_vendor'].includes(k)) return 'approved_vendor'
  if (['received','received_vendor'].includes(k)) return 'received_vendor'
  if (['pending_admin_refund','vend_recommended'].includes(k)) return 'pending_admin_refund'
  if (['refunded','refunded_admin'].includes(k)) return 'refunded_admin'
  if (['rejected','rejected_vendor'].includes(k)) return 'rejected_vendor'
  if (['resolved_no_refund','no_refund'].includes(k)) return 'resolved_no_refund'
  return k || 'none'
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


function inferRefundHistory() {
  priorRefunds.value = 0
  const t = current.value
  if (!t) return
  const arrays = []
  if (Array.isArray(t?.refunds)) arrays.push(t.refunds)
  if (Array.isArray(t?.payment_details?.refunds)) arrays.push(t.payment_details.refunds)
  const itemId = Number(t?.order_item_id)
  let sum = 0
  for (const arr of arrays) {
    for (const r of arr) {
      const amt = Number(r.amount ?? r.amount_major ?? 0)
      const itemMatch = Number(r.order_item ?? r.order_item_id ?? 0) === itemId
      if (amt > 0 && (itemMatch || arrays.length === 1)) sum += amt
    }
  }
  priorRefunds.value = Math.max(0, sum)
}


function getConversationIdFromQuery() {
  const raw = (route.query?.conversation ?? '').toString().trim()
  const id = Number(raw)
  return Number.isFinite(id) && id > 0 ? id : null
}
async function openById(id) {
  if (!id) return
  const inList = threadList.value.find(t => Number(t.id) === Number(id))
  if (inList) { await open(inList); return }
  try {
    const { data } = await api.get(`/vendor/threads/${id}`)
    const t = data?.thread || data || null
    if (t && t.id) {
      if (!threadList.value.some(x => Number(x.id) === Number(t.id))) {
        threads.data = [t, ...threadList.value]
      }
      await open(t)
    }
  } catch {}
}


async function load() {
  loading.value = true
  loadErr.value = ''
  try {
    const { data } = await api.get('/vendor/threads')
    const list = normalizeList(data)
    threads.data = Array.isArray(list) ? list : []
  } catch (e) {
    loadErr.value = e?.response?.data?.message || e?.message || 'Failed to load threads.'
    threads.data = []
  } finally {
    loading.value = false
    const cid = getConversationIdFromQuery()
    if (cid) openById(cid)
  }
}

async function loadMessages() {
  if (!current.value) return
  loadingMsgs.value = true
  err.value = ''
  try {
    const { data } = await api.get(`/vendor/threads/${current.value.id}/messages`)
    const rows = normalizeMessages(data)
    const vendorUserId = data?.parties?.vendor_user_id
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
        _me: vendorUserId ? (r.sender_id === vendorUserId) : false,
      }
    })
  } catch (e) {
    err.value = e?.response?.data?.message || e?.message || 'Failed to load messages'
  } finally {
    loadingMsgs.value = false
  }
}


async function open(t) {
  current.value = t

  const q = { ...route.query, conversation: String(t.id) }
  router.replace({ query: q })

  replacement.note = ''
  recommend.amount = null
  recommend.note = ''
  inferRefundHistory()
  await loadMessages()
  await nextTick(() => { if (scrollArea.value) scrollArea.value.scrollTop = scrollArea.value.scrollHeight })
}

function pickFiles(ev) { composer.files = Array.from(ev?.target?.files || []) }

async function send() {
  if (!current.value) return
  if (!composer.text && !composer.files.length) return
  posting.value = true
  err.value = ''
  try {
    const fd = new FormData()
    fd.append('message', composer.text || '')
    composer.files.forEach((f, i) => fd.append('attachments[]', f, f.name || `file${i}`))
    await api.post(`/vendor/threads/${current.value.id}/messages`, fd, { headers: { 'Content-Type': 'multipart/form-data' } })
    composer.text = ''
    composer.files = []
    await loadMessages()
    nextTick(() => { if (scrollArea.value) scrollArea.value.scrollTop = scrollArea.value.scrollHeight })
  } catch (e) {
    err.value = e?.response?.data?.message || e?.message || 'Failed to send'
  } finally {
    posting.value = false
  }
}

function openReplacement() { replacement.note = ''; replacementUI.value = true }

async function proposeReplacement() {
  if (!current.value) return
  proposing.value = true
  err.value = ''
  try {
    await api.post(`/vendor/threads/${current.value.id}/propose`, { type: 'replacement', note: replacement.note })
    replacementUI.value = false
    replacement.note = ''
    await loadMessages()
  } catch (e) {
    err.value = e?.response?.data?.message || e?.message || 'Failed to send proposal'
  } finally {
    proposing.value = false
  }
}


function safeDecode(s) {
  try { return decodeURIComponent(s) } catch { return s }
}
function resolveReturnTo() {

  const backRaw = (route.query?.back || '').toString()
  if (backRaw) {
    returnTo.value = safeDecode(backRaw)
    sessionStorage.setItem('__prev_path', returnTo.value)
    return
  }

  const from = (route.query?.from || '').toString()
  if (from === 'vendor.returns') {
    returnTo.value = { name: 'vendor.returns' }
    return
  }

  const prev = sessionStorage.getItem('__prev_path') || ''
  if (prev.startsWith('/vendor/returns')) returnTo.value = prev
}
function goBackAfterClose() {

  const backRaw = (route.query?.back || '').toString()
  if (backRaw) return router.push(safeDecode(backRaw))

  if (returnTo.value) {
    return typeof returnTo.value === 'string'
      ? router.push(returnTo.value)
      : router.push(returnTo.value)
  }

  const prev = sessionStorage.getItem('__prev_path')
  if (prev && prev.startsWith('/vendor/returns')) return router.push(prev)
  if (window.history.length > 1) return router.back()
  router.push({ name: 'vendor.threads' })
}

async function closeThread() {
  if (!current.value) return
  if (!confirm('Close this thread?')) return
  closing.value = true
  try {
    await api.post(`/vendor/threads/${current.value.id}/close`, { reason: '' })
    goBackAfterClose()
  } catch (e) {
    console.error(e)
    closing.value = false
  }
}


onMounted(async () => {
  resolveReturnTo()
  await load()
})
watch(() => route.query.conversation, (nv) => {
  const id = getConversationIdFromQuery()
  if (!id) return
  if (current.value?.id && Number(current.value.id) === Number(id)) return
  openById(id)
})
</script>

<style scoped>
.card-3d { background:#fff; border:1px solid rgba(0,0,0,.08); border-radius:1rem; }
.btn-3d { background:#fff; border:1px solid rgba(0,0,0,.1); border-radius:.5rem; }
.btn-3d-primary { background:#111827; color:#fff; border-radius:.5rem; }
.chip { display:inline-block; font-size:12px; padding:2px 8px; border-radius:999px; background:#f3f4f6; }
.chip-ok { background:#e8f5e9; color:#1b5e20; }
.chip-warn { background:#fff7ed; color:#9a3412; }
.chip-muted { background:#f3f4f6; color:#6b7280; }
.banner { font-size:12px; padding:.5rem .75rem; border-radius:.5rem; border:1px solid transparent; }
.banner-warn { background:#fff7ed; border-color:#fde68a; color:#7c2d12; }
.banner-muted { background:#f9fafb; border-color:#e5e7eb; color:#374151; }

.modal { position:fixed; inset:0; display:grid; place-items:center; background:rgba(0,0,0,.3); z-index:50; }
.modal-box { background:#fff; border-radius:.75rem; padding:1rem; width:520px; max-width:calc(100vw - 2rem); }
</style>
