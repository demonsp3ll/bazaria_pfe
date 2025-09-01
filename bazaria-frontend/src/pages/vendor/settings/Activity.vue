<!-- src/pages/vendor/settings/Activity.vue -->
<template>
  <section class="space-y-4">
    <header class="flex items-center justify-between">
      <div>
        <h1 class="text-lg font-medium text-stone-900">Activity</h1>
        <p class="text-sm text-stone-600">Recent actions related to your shop.</p>
      </div>
      <button class="px-3 py-2 border rounded text-sm" @click="reload" :disabled="loading">
        {{ loading ? 'Refreshing…' : 'Refresh' }}
      </button>
    </header>

    <div v-if="loading" class="card-3d p-4 text-stone-600">Loading…</div>
    <div v-else-if="error" class="card-3d p-4 border border-red-200 bg-red-50/70 text-red-700">{{ error }}</div>
    <div v-else-if="items.length === 0" class="card-3d p-6 text-stone-600">No activity yet.</div>

    <ol v-else class="space-y-3">
      <li v-for="e in items" :key="e.id || e._key" class="card-3d p-4 border rounded">
        <div class="flex items-start justify-between gap-4">
          <div>
            <div class="font-medium text-stone-900">
              {{ e.action || e.type || e.event || 'Activity' }}
            </div>
            <div class="text-sm text-stone-700 whitespace-pre-line" v-if="e.message || e.description">
              {{ e.message || e.description }}
            </div>
            <div class="text-xs text-stone-500 mt-1">
              {{ formatWhen(e.created_at || e.timestamp || e.date) }}
            </div>
          </div>
          <code v-if="e.meta" class="text-xs bg-stone-50 border rounded px-2 py-1">{{ compactMeta(e.meta) }}</code>
        </div>
      </li>
    </ol>

    <div v-if="meta.total > meta.per_page" class="flex items-center justify-center gap-2 pt-2">
      <button class="px-3 py-2 border rounded text-sm" :disabled="!meta.prev_page_url" @click="go(meta.current_page - 1)">Prev</button>
      <div class="text-sm text-stone-600">Page {{ meta.current_page }} of {{ meta.last_page }}</div>
      <button class="px-3 py-2 border rounded text-sm" :disabled="!meta.next_page_url" @click="go(meta.current_page + 1)">Next</button>
    </div>
  </section>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import api from '@/lib/api'

const loading = ref(true)
const error = ref('')
const items = ref([])
const meta = reactive({ current_page: 1, last_page: 1, per_page: 20, total: 0, next_page_url: null, prev_page_url: null })

onMounted(load)

async function load() {
  loading.value = true
  error.value = ''
  try {

    const endpoints = ['/vendor/activity', '/vendor/audit', '/vendor/logs']
    let res = null
    for (const ep of endpoints) {
      try { res = await api.get(ep, { params: { page: meta.current_page, per_page: meta.per_page } }); break } catch {}
    }
    if (!res) throw new Error('No activity endpoint available.')

    const data = res.data
    const list = Array.isArray(data?.data) ? data.data : (Array.isArray(data) ? data : [])
    items.value = list.map((x, i) => ({ _key: i, ...x }))


    meta.current_page = data.current_page || 1
    meta.last_page    = data.last_page || 1
    meta.per_page     = data.per_page || list.length || meta.per_page
    meta.total        = data.total || list.length
    meta.next_page_url = data.next_page_url || null
    meta.prev_page_url = data.prev_page_url || null
  } catch (e) {
    error.value = e?.response?.data?.message || e.message || 'Failed to load activity.'
    items.value = []
  } finally {
    loading.value = false
  }
}

function go(p) { meta.current_page = Math.max(1, Math.min(p, meta.last_page)); load() }
function reload() { load() }

function formatWhen(v) {
  if (!v) return '—'
  const d = new Date(v)
  if (Number.isNaN(d.getTime())) return String(v)
  return d.toLocaleString()
}
function compactMeta(m) {
  try { return JSON.stringify(m) } catch { return String(m) }
}
</script>

<style scoped>
.card-3d { background: white; }
</style>
