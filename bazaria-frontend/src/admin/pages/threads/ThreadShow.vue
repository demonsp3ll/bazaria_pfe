<template>
  <section class="max-w-[1100px] mx-auto p-4 space-y-4">
    <div class="flex items-center justify-between gap-2">
      <h1 class="text-2xl font-semibold">
        Thread <span class="text-neutral-500">#{{ id }}</span>
      </h1>
      <div class="flex gap-2">
        <router-link to="/threads" class="btn-3d px-3 py-2">Back</router-link>
        <button class="btn-3d px-3 py-2" :disabled="busy" @click="loadAll">Refresh</button>
      </div>
    </div>

    <!-- Context -->
    <div v-if="ctx" class="grid md:grid-cols-3 gap-4">
      <div class="card-3d p-3 space-y-1">
        <div class="text-xs text-neutral-600">Subject</div>
        <div class="font-medium">{{ ctx.subject || '—' }}</div>
        <div class="text-xs text-neutral-600 mt-2">Status</div>
        <div><span class="badge-3d">{{ ctx.status }}</span></div>
        <div class="text-xs text-neutral-600 mt-2">Escalated</div>
        <div><span class="badge-3d" :class="ctx.escalated ? 'text-red-700' : ''">{{ ctx.escalated ? 'yes' : 'no' }}</span></div>
      </div>

      <div class="card-3d p-3 space-y-1">
        <div class="text-xs text-neutral-600">Order</div>
        <div>
          <span v-if="ctx.order_number" class="font-mono">{{ ctx.order_number }}</span>
          <span v-else>—</span>
        </div>
        <div class="text-xs text-neutral-600 mt-2">Buyer user</div>
        <div class="font-mono">{{ parties.buyer_user_id || '—' }}</div>
        <div class="text-xs text-neutral-600 mt-2">Vendor</div>
        <div>{{ ctx.vendor_name || '—' }} <span class="text-neutral-500">(#{{ parties.vendor_user_id || '—' }})</span></div>
      </div>

      <div class="card-3d p-3 space-y-2">
        <div class="text-xs text-neutral-600">Admin action</div>
        <textarea v-model.trim="actionNote" rows="2" class="input-3d px-3 py-2" placeholder="Optional note…"></textarea>
        <div class="flex gap-2">
          <button class="btn-3d px-3 py-2" :disabled="busy || !ctx.escalated" @click="resolve">Resolve</button>
          <button class="btn-3d px-3 py-2" :disabled="busy || ctx.status==='closed'" @click="closeThread">Close</button>
        </div>
      </div>
    </div>

    <!-- Messages -->
    <div class="card-3d p-3 space-y-3">
      <div class="flex items-center justify-between">
        <h2 class="font-semibold">Messages</h2>
        <div class="flex items-center gap-2 text-sm">
          <button class="btn-3d px-2 py-1" :disabled="busy || !prevUrl" @click="pageTo(prevUrl)">Prev</button>
          <button class="btn-3d px-2 py-1" :disabled="busy || !nextUrl" @click="pageTo(nextUrl)">Next</button>
        </div>
      </div>

      <div class="space-y-3">
        <div v-for="m in messages" :key="m.id" class="p-3 rounded-lg border"
             :class="bubbleClass(m.sender_role)">
          <div class="flex items-center gap-2 text-xs text-neutral-600 mb-1">
            <span class="uppercase tracking-wide">{{ m.sender_role }}</span>
            <span>•</span>
            <span>{{ fmtDateTime(m.created_at) }}</span>
          </div>
          <div class="whitespace-pre-wrap text-sm">{{ m.message || (m.attachments?.length ? 'Attachment' : '') }}</div>
          <div v-if="m.attachments?.length" class="mt-2 flex flex-wrap gap-2">
            <a v-for="(a,idx) in m.attachments" :key="idx" :href="a" target="_blank" rel="noopener" class="text-blue-700 underline break-all text-xs">
              {{ a }}
            </a>
          </div>
        </div>

        <div v-if="messages.length===0" class="text-neutral-600 text-sm">No messages.</div>
      </div>
    </div>

    <!-- Composer -->
    <div class="card-3d p-3 space-y-2">
      <h3 class="font-semibold">Reply as Admin</h3>
      <textarea v-model="draft" rows="4" class="input-3d px-3 py-2" placeholder="Type a message…"></textarea>

      <div class="flex items-center gap-3 flex-wrap">
        <input ref="fileInput" type="file" multiple @change="onFiles" />
        <span v-if="files.length" class="text-xs text-neutral-600">
          {{ files.length }} file(s) selected
        </span>
        <input v-model.trim="attachmentUrls" class="input-3d px-3 py-2 flex-1" placeholder="Attachment URLs (comma-separated, optional)" />
      </div>

      <div class="flex items-center gap-2">
        <button class="btn-3d px-3 py-2" :disabled="busy || !canSend" @click="send">Send</button>
        <span v-if="busy" class="text-sm text-neutral-600">Working…</span>
        <span v-if="error" class="text-sm text-red-600">{{ error }}</span>
        <span v-if="msg" class="text-sm text-emerald-700">{{ msg }}</span>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/lib/api'

const route = useRoute()
const id = Number(route.params.id)

const ctx = ref(null)
const parties = ref({ buyer_user_id: null, vendor_user_id: null })
const messages = ref([])
const nextUrl = ref(null)
const prevUrl = ref(null)

const draft = ref('')
const files = ref([])
const fileInput = ref(null)
const attachmentUrls = ref('')
const actionNote = ref('')

const busy = ref(false)
const error = ref(null)
const msg = ref('')

const canSend = computed(() => draft.value.trim().length || files.value.length || attachmentUrls.value.trim().length)

function fmtDateTime(s){ return s ? new Date(s).toLocaleString() : '' }
function bubbleClass(role){
  return role === 'staff'
    ? 'bg-amber-50 border-amber-200'
    : role === 'vendor'
    ? 'bg-blue-50 border-blue-200'
    : 'bg-emerald-50 border-emerald-200'
}

function extractPage(u){
  if (!u) return null
  try {
    const url = new URL(u)
    return url.searchParams.get('page')
  } catch {

    const m = u.match(/[?&]page=(\d+)/)
    return m ? m[1] : null
  }
}

async function loadContext(){
  const { data } = await api.get(`/admin/threads/${id}`)
  ctx.value = data
}
async function loadMessages(page=null){
  const params = { per_page: 50 }
  if (page) params.page = page
  const { data } = await api.get(`/admin/threads/${id}/messages`, { params })
  parties.value = data.parties || parties.value
  messages.value = data.messages || []
  nextUrl.value = data.next_page_url || null
  prevUrl.value = data.prev_page_url || null
}
async function loadAll(){
  try{
    busy.value = true; error.value = null; msg.value = ''
    await Promise.all([loadContext(), loadMessages()])
  } catch(e){
    error.value = e?.response?.data?.message || e.message || 'Failed to load'
  } finally {
    busy.value = false
  }
}
async function pageTo(url){
  const p = extractPage(url)
  if (!p) return
  try{
    busy.value = true; error.value = null
    await loadMessages(p)
  } catch(e){
    error.value = e?.response?.data?.message || e.message || 'Failed to load messages'
  } finally {
    busy.value = false
  }
}

function onFiles(e){
  files.value = Array.from(e.target.files || [])
}

async function send(){
  try{
    busy.value = true; error.value = null; msg.value = ''
    const hasUrls = attachmentUrls.value.trim().length > 0
    const urls = hasUrls
      ? attachmentUrls.value.split(',').map(s => s.trim()).filter(Boolean)
      : []

    let payload
    if (files.value.length) {
      payload = new FormData()
      if (draft.value.trim()) payload.append('message', draft.value.trim())
      files.value.forEach(f => payload.append('attachments[]', f))
      if (urls.length) urls.forEach(u => payload.append('attachments[]', u))
    } else {
      payload = {
        message: draft.value.trim() || null,
        attachments: urls.length ? urls : null,
      }
    }

    await api.post(`/admin/threads/${id}/messages`, payload, {
      headers: files.value.length ? { 'Content-Type': 'multipart/form-data' } : undefined,
    })

    draft.value = ''
    files.value = []
    if (fileInput.value) fileInput.value.value = ''
    attachmentUrls.value = ''
    msg.value = 'Sent'
    await loadMessages()
  } catch(e){
    error.value = e?.response?.data?.message || e.message || 'Failed to send'
  } finally {
    busy.value = false
  }
}

async function resolve(){
  try{
    busy.value = true; error.value = null; msg.value = ''
    await api.post(`/admin/threads/${id}/resolve`, actionNote.value ? { reason: actionNote.value } : {})
    msg.value = 'Resolved'
    actionNote.value = ''
    await loadAll()
  } catch(e){
    error.value = e?.response?.data?.message || e.message || 'Failed to resolve'
  } finally {
    busy.value = false
  }
}

async function closeThread(){
  try{
    busy.value = true; error.value = null; msg.value = ''
    await api.post(`/admin/threads/${id}/close`, actionNote.value ? { reason: actionNote.value } : {})
    msg.value = 'Closed'
    actionNote.value = ''
    await loadAll()
  } catch(e){
    error.value = e?.response?.data?.message || e.message || 'Failed to close'
  } finally {
    busy.value = false
  }
}

onMounted(loadAll)
</script>

<style scoped>
.card-3d  { background:white; border:1px solid rgba(0,0,0,.08); border-radius:1rem; }
.btn-3d   { background:white; border:1px solid rgba(0,0,0,.1); border-radius:.5rem; }
.badge-3d { background:rgba(0,0,0,.06); padding:.125rem .5rem; border-radius:.5rem; }
.input-3d { border:1px solid rgba(0,0,0,.1); border-radius:.5rem; width:100%; }
</style>
