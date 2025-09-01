<template>
  <div
    v-if="open"
    class="absolute right-0 mt-2 w-[360px] max-h-[70vh] overflow-auto bg-white rounded-xl border border-black/10 shadow-lg z-50"
  >
    <div class="p-3 border-b flex items-center gap-2">
      <div class="font-semibold">Notifications</div>
      <div class="ml-auto flex items-center gap-2">
        <button
          class="text-xs px-2 py-1 rounded border"
          :disabled="busy || !unreadCount"
          @click="markAll"
          title="Mark all as read"
        >
          Mark all read
        </button>
        <button class="text-xs px-2 py-1 rounded border" :disabled="busy" @click="refresh">
          Refresh
        </button>
      </div>
    </div>

    <div v-if="loading" class="p-3 text-sm text-neutral-600">Loading…</div>
    <div v-else>
      <ul>
        <li
          v-for="n in items"
          :key="n.id"
          class="px-3 py-2 border-b last:border-b-0 flex gap-2"
          :class="{ 'bg-amber-50': !n.read_at }"
        >
          <div class="flex-1 min-w-0">
            <div class="font-medium truncate">
              <RouterLink
                v-if="bestPath(n)"
                :to="bestPath(n)"
                class="hover:underline"
                @click.prevent="go(n)"
              >
                {{ n.data?.title || mapType(n.type) }}
              </RouterLink>
              <span v-else>
                {{ n.data?.title || mapType(n.type) }}
              </span>
            </div>

            <div class="text-xs text-neutral-600 truncate">
              {{ n.data?.kind || n.type }}
            </div>
            <div class="text-xs text-neutral-500">
              {{ fmt(n.created_at) }}
            </div>
          </div>

          <div class="self-center">
            <button
              v-if="!n.read_at"
              class="text-xs px-2 py-1 rounded border"
              :disabled="busy"
              @click="markOne(n)"
            >
              Mark read
            </button>
          </div>
        </li>

        <li v-if="items.length === 0" class="p-3 text-sm text-neutral-600">No notifications.</li>
      </ul>

      <div class="p-2 flex items-center justify-between text-sm">
        <button class="px-2 py-1 rounded border" :disabled="busy || page<=1" @click="prev">Prev</button>
        <div class="text-neutral-600">Page {{ page }} / {{ totalPages }}</div>
        <button class="px-2 py-1 rounded border" :disabled="busy || page>=totalPages" @click="next">Next</button>
      </div>
    </div>

    <div v-if="error" class="p-2 text-xs text-red-600">{{ error }}</div>
  </div>
</template>

<script setup>
import { ref, watch, computed } from 'vue'
import { useRouter } from 'vue-router'
import { notificationsApi } from '@/lib/notifications'

const props = defineProps({ open: { type: Boolean, default: false } })
const emit = defineEmits(['update:open', 'changed'])

const items = ref([])
const page = ref(1)
const perPage = 20
const totalPages = ref(1)
const loading = ref(false)
const busy = ref(false)
const error = ref('')
const unreadCount = computed(() => items.value.filter(i => !i.read_at).length)

const router = useRouter()


function isRefund(n){
  const k = String(n?.data?.kind || '').toLowerCase()
  const t = String(n?.type || '')
  return k.includes('refund') || t.includes('RefundRequestUpdated')
}
function urlPath(n){
  const u = n?.data?.url
  return (typeof u === 'string' && u.startsWith('/')) ? u : null
}


function resolves(path){
  if (!path) return false
  const routes = router.getRoutes()
  return routes.some(r => r.path === path)
}

function bestPath(n){

  if (isRefund(n)) {
    if (resolves('/account/refunds')) return '/account/refunds'
    if (resolves('/account')) return '/account'
    return null
  }


  const raw = urlPath(n)
  if (raw && resolves(raw)) return raw

  return null
}

async function go(n){
  const to = bestPath(n)
  if (!to) return
  if (!n.read_at) {
    try { await notificationsApi.markRead(n.id); n.read_at = new Date().toISOString(); emit('changed') } catch {}
  }
  emit('update:open', false)
  router.push(to)
}


watch(() => props.open, (isOpen) => { if (isOpen) load() })

async function load() {
  try{
    loading.value = true; error.value = ''
    const data = await notificationsApi.list({ page: page.value, perPage })
    items.value = data?.data || []
    totalPages.value = Math.max(1, Math.ceil((data?.total || items.value.length)/perPage))
  }catch(e){
    error.value = e?.response?.data?.message || e.message || 'Failed to load notifications'
  }finally{
    loading.value = false
  }
}
async function refresh(){ await load() }

async function markOne(n){
  try{
    busy.value = true; error.value = ''
    await notificationsApi.markRead(n.id)
    n.read_at = new Date().toISOString()
    emit('changed')
  }catch(e){
    error.value = e?.response?.data?.message || e.message || 'Failed to mark read'
  }finally{
    busy.value = false
  }
}
async function markAll(){
  try{
    busy.value = true; error.value = ''
    await notificationsApi.markAllRead()
    items.value = items.value.map(i => ({ ...i, read_at: new Date().toISOString() }))
    emit('changed')
  }catch(e){
    error.value = e?.response?.data?.message || e.message || 'Failed to mark all read'
  }finally{
    busy.value = false
  }
}

function prev(){ if (page.value>1){ page.value--; load() } }
function next(){ if (page.value<totalPages.value){ page.value++; load() } }

function fmt(s){ return s ? new Date(s).toLocaleString() : '' }
function mapType(t){
  if (!t) return 'Notification'
  if (t.includes('RefundRequestUpdated')) return 'Refund request updated'
  if (t.includes('ConversationMessageAdded')) return 'New message'
  if (t.includes('ConversationEscalated')) return 'Conversation escalated'
  if (t.includes('StatementClosed')) return 'Statement closed'
  if (t.includes('PayoutMarkedPaid')) return 'Payout paid'
  return 'Notification'
}
</script>
