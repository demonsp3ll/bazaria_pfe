<template>
  <div class="p-6 bg-white rounded-lg shadow-sm">
    <div class="mb-6 flex items-center justify-between">
      <div>
        <h2 class="text-2xl font-bold text-gray-900 mb-1">Admin • Categories</h2>
        <p class="text-gray-600">Manage categories, parents, and status</p>
      </div>
      <div class="flex gap-2">
        <button class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 disabled:opacity-50"
                :disabled="loading"
                @click="fetchCats(meta?.current_page ?? 1)">
          {{ loading ? 'Refreshing…' : 'Refresh' }}
        </button>
        <button class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700 disabled:opacity-50"
                :disabled="!rows.length"
                @click="exportCsv">
          Export CSV
        </button>
        <button class="border px-4 py-2 rounded hover:bg-gray-50" @click="openCreate">New Category</button>
      </div>
    </div>

    <!-- Filters actually supported by your script -->
    <div class="bg-gray-50 p-4 rounded-lg mb-6">
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
          <input
            v-model="q"
            type="text"
            placeholder="Name, slug, id…"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            @keyup.enter="fetchCats(1)"
          />
        </div>
        <div class="flex items-end">
          <label class="inline-flex items-center gap-2">
            <input type="checkbox" v-model="onlyActive" class="h-4 w-4 rounded border-gray-300" />
            <span class="text-sm text-gray-700">Only active</span>
          </label>
        </div>
        <div class="flex items-end gap-2">
          <button class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 disabled:opacity-50"
                  :disabled="loading"
                  @click="fetchCats(1)">
            {{ loading ? 'Searching…' : 'Search' }}
          </button>
          <button class="bg-gray-200 text-gray-800 px-4 py-2 rounded hover:bg-gray-300" @click="clearFilters">
            Clear
          </button>
        </div>
      </div>
    </div>

    <!-- Summary Cards -->
    <div v-if="rows.length" class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
      <div class="bg-blue-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-blue-700">{{ summary.total }}</div>
        <div class="text-sm text-blue-900">Total</div>
      </div>
      <div class="bg-green-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-green-700">{{ summary.active }}</div>
        <div class="text-sm text-green-900">Active</div>
      </div>
      <div class="bg-red-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-red-700">{{ summary.inactive }}</div>
        <div class="text-sm text-red-900">Inactive</div>
      </div>
      <div class="bg-purple-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-purple-700">{{ summary.roots }}</div>
        <div class="text-sm text-purple-900">Root categories</div>
      </div>
    </div>

    <!-- Data Table -->
    <div class="overflow-x-auto border rounded">
      <table class="min-w-full text-sm">
        <thead class="text-gray-600 bg-gray-50 border-b">
          <tr class="text-left">
            <th class="py-2 px-3">ID</th>
            <th class="py-2 px-3">Name</th>
            <th class="py-2 px-3">Slug</th>
            <th class="py-2 px-3">Parent</th>
            <th class="py-2 px-3">Active</th>
            <th class="py-2 px-3">Created</th>
            <th class="py-2 px-3">Updated</th>
            <th class="py-2 px-3 text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="c in rows" :key="c.id" class="border-b hover:bg-gray-50">
            <td class="py-2 px-3">{{ c.id }}</td>
            <td class="py-2 px-3 font-medium">{{ c.name }}</td>
            <td class="py-2 px-3 text-gray-600">{{ c.slug }}</td>
            <td class="py-2 px-3">
              <span class="bg-gray-100 text-gray-800 px-2 py-1 rounded text-xs">
                {{ c.parent?.name ?? c.parent_name ?? '—' }}
              </span>
            </td>
            <td class="py-2 px-3">
              <span class="px-2 py-0.5 rounded text-xs font-medium"
                    :class="c.is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'">
                {{ c.is_active ? 'active' : 'inactive' }}
              </span>
            </td>
            <td class="py-2 px-3">{{ formatDateTime(c.created_at) }}</td>
            <td class="py-2 px-3">{{ formatDateTime(c.updated_at) }}</td>
            <td class="py-2 px-3 text-right space-x-2">
              <button class="px-2 py-1 border rounded hover:bg-gray-50 text-blue-600" @click="openEdit(c)">Edit</button>
              <button class="px-2 py-1 border rounded hover:bg-gray-50 text-red-600" @click="confirmDelete(c)" :disabled="saving">
                Delete
              </button>
              <button
  class="px-2 py-1 border rounded hover:bg-gray-50"
  :class="c.is_active ? 'text-amber-600' : 'text-green-600'"
  @click="toggleActive(c)"
  :disabled="saving || actingId === c.id"
>
  {{ c.is_active ? 'Disable' : 'Enable' }}
</button>
            </td>
          </tr>
          <tr v-if="!loading && rows.length === 0">
            <td colspan="8" class="py-12 text-center">
              <div class="text-gray-500">
                <div class="text-lg mb-2">No categories</div>
                <div class="text-sm">Try different search terms</div>
              </div>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Pagination -->
      <div class="p-3 flex items-center justify-between text-sm text-gray-600">
        <div>
          Page {{ meta?.current_page ?? 1 }} / {{ meta?.last_page ?? 1 }} —
          Showing {{ rows.length }} of {{ meta?.total ?? 0 }}
        </div>
        <div class="space-x-2">
          <button class="px-3 py-1 border rounded disabled:opacity-50"
                  :disabled="(meta?.current_page ?? 1) <= 1 || loading"
                  @click="fetchCats((meta?.current_page ?? 1) - 1)">
            Prev
          </button>
          <button class="px-3 py-1 border rounded disabled:opacity-50"
                  :disabled="(meta?.current_page ?? 1) >= (meta?.last_page ?? 1) || loading"
                  @click="fetchCats((meta?.current_page ?? 1) + 1)">
            Next
          </button>
        </div>
      </div>
    </div>

    <!-- Error -->
    <div v-if="error" class="mt-3 p-3 bg-red-50 border border-red-200 rounded-md">
      <div class="text-sm text-red-600">{{ error }}</div>
    </div>

    <!-- Loading toast -->
    <div v-if="loading" class="fixed bottom-4 right-4 bg-white border border-gray-200 rounded-lg shadow-lg px-4 py-3">
      <div class="flex items-center gap-3">
        <div class="animate-spin rounded-full h-4 w-4 border-b-2 border-blue-600"></div>
        <span class="text-sm text-gray-700">Loading...</span>
      </div>
    </div>

    <!-- Form modal -->
    <div v-if="showForm" class="fixed inset-0 bg-black/30 flex items-center justify-center z-50">
      <div class="bg-white rounded-xl shadow-lg w-full max-w-lg p-4">
        <div class="flex items-center justify-between mb-2">
          <h3 class="text-lg font-semibold">{{ editing?.id ? 'Edit category' : 'New category' }}</h3>
          <button class="text-gray-500 hover:text-gray-700" @click="closeForm">✕</button>
        </div>
        <CategoryForm
          :initial="editing"
          :parents="parentOptions"
          :saving="saving"
          @submit="submitForm"
          @close="closeForm"
        />
      </div>
    </div>

    <!-- Delete confirm -->
    <div v-if="toDelete" class="fixed inset-0 bg-black/30 flex items-center justify-center z-50">
      <div class="bg-white rounded-xl shadow-lg w-full max-w-md p-5">
        <h3 class="text-lg font-semibold mb-2">Delete category</h3>
        <p class="text-sm text-gray-600 mb-4">
          You’re about to delete <b>{{ toDelete.name }}</b>. This can’t be undone.
        </p>
        <div class="flex justify-end gap-2">
          <button class="border px-4 py-2 rounded hover:bg-gray-50" @click="toDelete = null">Cancel</button>
          <button class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700 disabled:opacity-50"
                  :disabled="saving"
                  @click="doDelete">
            {{ saving ? 'Deleting…' : 'Delete' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import CategoryForm from './CategoryForm.vue'
import { adminCategories } from '@/lib/admincategories'

const PER_PAGE = 20

const q = ref('')
const onlyActive = ref(false)
const rows = ref([])
const meta = ref(null)
const loading = ref(false)
const saving = ref(false)
const error = ref(null)

const showForm = ref(false)
const editing = ref(null)
const toDelete = ref(null)

const parentList = ref([])

const actingId = ref(null)


async function toggleActive(c) {
  if (!c?.id) return
  const prev = !!c.is_active
  actingId.value = c.id
  try {

    await adminCategories.update(c.id, { is_active: prev ? 0 : 1 })


    const idx = rows.value.findIndex(r => r.id === c.id)
    if (idx !== -1) rows.value[idx].is_active = !prev

  } catch (e) {
    alert(e?.response?.data?.message || 'Failed to toggle status')
  } finally {
    actingId.value = null
  }
}





const summary = computed(() => {
  const s = { total: 0, active: 0, inactive: 0, roots: 0 }
  for (const r of rows.value) {
    s.total++
    if (r.is_active) s.active++; else s.inactive++
    if (!r.parent) s.roots++
  }
  return s
})

function buildParams(page = 1) {
  const p = { page, per_page: PER_PAGE }
  if (q.value) p.q = q.value
  if (onlyActive.value) p.only_active = 1
  return p
}

async function fetchCats(page = 1) {
  loading.value = true; error.value = null
  try {
    const data = await adminCategories.list(buildParams(page))
    if (Array.isArray(data?.data)) {
      rows.value = data.data
      meta.value = {
        current_page: Number(data.current_page ?? 1),
        last_page: Number(data.last_page ?? 1),
        per_page: Number(data.per_page ?? PER_PAGE),
        total: Number(data.total ?? rows.value.length),
      }
    } else {
      rows.value = Array.isArray(data) ? data : []
      meta.value = { current_page: 1, last_page: 1, per_page: PER_PAGE, total: rows.value.length }
    }
  } catch (e) {
    error.value = e?.response?.data?.message || e.message || 'Failed to load categories'
    rows.value = []
    meta.value = { current_page: 1, last_page: 1, per_page: PER_PAGE, total: 0 }
  } finally {
    loading.value = false
  }
}

async function fetchParentList() {
  try {
    const data = await adminCategories.list({ page: 1, per_page: 1000 })
    parentList.value = Array.isArray(data?.data) ? data.data : (Array.isArray(data) ? data : [])
  } catch {
    parentList.value = []
  }
}

function clearFilters() {
  q.value = ''
  onlyActive.value = false
  fetchCats(1)
}

function openCreate() { editing.value = null; showForm.value = true }
function openEdit(cat) { editing.value = { ...cat }; showForm.value = true }
function closeForm() { showForm.value = false }

async function submitForm(payload) {
  saving.value = true
  try {
    if (editing.value?.id) {
      await adminCategories.update(editing.value.id, payload)
    } else {
      await adminCategories.create(payload)
    }
    closeForm()
    await fetchCats(meta.value?.current_page ?? 1)
    await fetchParentList()
  } catch (e) {
    alert(e?.response?.data?.message || 'Save failed')
  } finally {
    saving.value = false
  }
}

function confirmDelete(c) { toDelete.value = c }
async function doDelete() {
  if (!toDelete.value) return
  saving.value = true
  try {
    await adminCategories.destroy(toDelete.value.id)
    toDelete.value = null
    await fetchCats(1)
    await fetchParentList()
  } catch (e) {
    const msg = e?.response?.data?.message
    if (msg) alert(msg)
  } finally {
    saving.value = false
  }
}

const parentOptions = computed(() => {
  const currentId = editing.value?.id
  const opts = parentList.value
    .filter(c => c.id !== currentId)
    .map(c => ({ value: c.id, label: c.name }))
  return [{ value: null, label: '— Root —' }, ...opts.sort((a, b) => a.label.localeCompare(b.label))]
})

function formatDateTime(v) {
  if (!v) return '—'
  try { return new Date(v).toLocaleString() } catch { return String(v) }
}

function exportCsv() {
  if (!rows.value.length) return
  const headers = ['ID','Name','Slug','Parent','Active','Created','Updated']
  const body = rows.value.map(c => [
    c.id,
    c.name ?? '',
    c.slug ?? '',
    (c.parent?.name ?? c.parent_name ?? '') || '',
    c.is_active ? 'active' : 'inactive',
    c.created_at ?? '',
    c.updated_at ?? ''
  ])
  const csv = [headers, ...body].map(row =>
    row.map(s => {
      const v = String(s ?? '')
      return /[",\n]/.test(v) ? `"${v.replace(/"/g,'""')}"` : v
    }).join(',')
  ).join('\r\n')
  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' })
  const a = document.createElement('a')
  a.href = URL.createObjectURL(blob)
  a.download = `categories_${new Date().toISOString().slice(0,16).replace(/[:T]/g,'-')}.csv`
  document.body.appendChild(a)
  a.click()
  a.remove()
  URL.revokeObjectURL(a.href)
}

onMounted(() => {
  fetchCats(1)
  fetchParentList()
})
</script>
