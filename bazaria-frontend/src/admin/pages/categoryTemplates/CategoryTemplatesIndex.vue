<template>
  <div class="p-6 bg-white rounded-lg shadow-sm max-w-6xl mx-auto">
    <!-- Header -->
    <div class="mb-6 flex items-center justify-between">
      <div>
        <h2 class="text-2xl font-bold text-gray-900 mb-1">Admin • Category Templates</h2>
        <p class="text-gray-600">Manage templates bound to categories</p>
      </div>
      <div class="flex gap-2">
        <button class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 disabled:opacity-50"
                :disabled="loading"
                @click="fetchTemplates(meta?.current_page ?? 1)">
          {{ loading ? 'Refreshing…' : 'Refresh' }}
        </button>
        <button class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700 disabled:opacity-50"
                :disabled="!rows.length"
                @click="exportCsv">
          Export CSV
        </button>
        <button class="border px-4 py-2 rounded hover:bg-gray-50" @click="openCreate">New Template</button>
      </div>
    </div>

    <div class="bg-gray-50 p-4 rounded-lg mb-6">
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Category</label>
          <select v-model="filterCategoryId"
                  class="w-full border rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
            <option :value="''">All categories</option>
            <option v-for="c in categoryOptions" :key="c.value" :value="c.value">{{ c.label }}</option>
          </select>
        </div>
        <div class="flex gap-2">
          <button class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 disabled:opacity-50"
                  :disabled="loading"
                  @click="fetchTemplates(1)">
            {{ loading ? 'Searching…' : 'Search' }}
          </button>
          <button class="bg-gray-200 text-gray-800 px-4 py-2 rounded hover:bg-gray-300"
                  @click="clearFilters">
            Clear
          </button>
        </div>
      </div>
    </div>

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
        <div class="text-2xl font-bold text-purple-700">{{ uniqueCategories }}</div>
        <div class="text-sm text-purple-900">Bound categories</div>
      </div>
    </div>

    <div class="overflow-x-auto border rounded">
      <table class="min-w-full text-sm">
        <thead class="text-gray-600 bg-gray-50 border-b">
          <tr class="text-left">
            <th class="py-2 px-3">ID</th>
            <th class="py-2 px-3">Template</th>
            <th class="py-2 px-3">Category</th>
            <th class="py-2 px-3">Active</th>
            <th class="py-2 px-3">Created</th>
            <th class="py-2 px-3">Updated</th>
            <th class="py-2 px-3 text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="t in rows" :key="t.id" class="border-b hover:bg-gray-50">
            <td class="py-2 px-3">{{ t.id }}</td>
            <td class="py-2 px-3 font-medium">{{ t.template_name }}</td>
            <td class="py-2 px-3">
              <span class="bg-gray-100 text-gray-800 px-2 py-1 rounded text-xs">
                {{ t.category?.name ?? '—' }}
              </span>
            </td>
            <td class="py-2 px-3">
              <span class="px-2 py-0.5 rounded text-xs font-medium"
                    :class="t.is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'">
                {{ t.is_active ? 'active' : 'inactive' }}
              </span>
            </td>
            <td class="py-2 px-3">{{ formatDateTime(t.created_at) }}</td>
            <td class="py-2 px-3">{{ formatDateTime(t.updated_at) }}</td>
            <td class="py-2 px-3 text-right space-x-2">
              <button class="px-2 py-1 border rounded hover:bg-gray-50 text-blue-600" @click="openEdit(t)">Edit</button>
              <button class="px-2 py-1 border rounded hover:bg-gray-50"
                      :class="t.is_active ? 'text-amber-600' : 'text-green-600'"
                      :disabled="saving || actingId === t.id"
                      @click="toggleActive(t)">
                {{ t.is_active ? 'Disable' : 'Enable' }}
              </button>
              <button class="px-2 py-1 border rounded hover:bg-gray-50 text-red-600"
                      :disabled="saving"
                      @click="confirmDelete(t)">
                Delete
              </button>
            </td>
          </tr>
          <tr v-if="!loading && rows.length === 0">
            <td colspan="7" class="py-12 text-center">
              <div class="text-gray-500">
                <div class="text-lg mb-2">No templates</div>
                <div class="text-sm">Try adjusting the category</div>
              </div>
            </td>
          </tr>
        </tbody>
      </table>

      <div v-if="meta" class="p-3 flex items-center justify-between text-sm text-gray-600">
        <div>
          Page {{ meta.current_page }} / {{ meta.last_page }} —
          Showing {{ rows.length }} of {{ meta.total }}
        </div>
        <div class="space-x-2">
          <button class="px-3 py-1 border rounded disabled:opacity-50"
                  :disabled="meta.current_page === 1 || loading"
                  @click="fetchTemplates(meta.current_page - 1)">
            Prev
          </button>
          <button class="px-3 py-1 border rounded disabled:opacity-50"
                  :disabled="meta.current_page === meta.last_page || loading"
                  @click="fetchTemplates(meta.current_page + 1)">
            Next
          </button>
        </div>
      </div>
    </div>

    <p v-if="availableCategoryOptions.length === 0 && !editing" class="mt-3 text-sm text-stone-500">
      All categories already have a template. Disable one or edit an existing template to change it.
    </p>

<div
  v-if="showForm"
  class="fixed inset-0 z-50 flex items-center justify-center bg-black/30 p-4 sm:p-6"
  @click.self="closeForm"
>
  <div class="bg-white rounded-xl shadow-lg w-full max-w-6xl overflow-hidden">
    <div class="flex items-center justify-between p-4 border-b">
      <h3 class="text-lg font-semibold">
        {{ editing?.id ? 'Edit template' : 'New template' }}
      </h3>
      <button class="text-gray-500 hover:text-gray-700" @click="closeForm">✕</button>
    </div>

    <TemplateForm
      :initial="editing"
      :busy="saving"
      :category-options="availableCategoryOptions"
      @submit="submitForm"
      @close="closeForm"
    />
  </div>
</div>


    <div v-if="toDelete" class="fixed inset-0 bg-black/30 flex items-center justify-center z-50" @click.self="toDelete = null">
      <div class="bg-white rounded-2xl p-6 w-full max-w-md">
        <h2 class="text-lg font-semibold mb-2">Delete template</h2>
        <p class="text-sm text-stone-600 mb-4">
          This will permanently delete <b>{{ toDelete.template_name }}</b>. You sure?
        </p>
        <div class="flex justify-end gap-2">
          <button class="px-4 py-2 border rounded-xl" @click="toDelete = null">Cancel</button>
          <button class="px-4 py-2 rounded-xl bg-red-600 text-white" :disabled="saving" @click="doDelete">
            {{ saving ? 'Deleting…' : 'Delete' }}
          </button>
        </div>
      </div>
    </div>

    <div v-if="loading" class="fixed bottom-4 right-4 bg-white border border-gray-200 rounded-lg shadow-lg px-4 py-3">
      <div class="flex items-center gap-3">
        <div class="animate-spin rounded-full h-4 w-4 border-b-2 border-blue-600"></div>
        <span class="text-sm text-gray-700">Loading...</span>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import TemplateForm from './TemplateForm.vue'
import { adminCategoryTemplates } from '../../../lib/admincategoryTemplates'
import { adminCategories } from '../../../lib/admincategories'

const rows = ref([])
const meta = ref(null)
const loading = ref(false)
const saving = ref(false)
const actingId = ref(null)

const showForm = ref(false)
const editing = ref(null)
const toDelete = ref(null)

const filterCategoryId = ref('')
const categories = ref([])

const categoryOptions = computed(() =>
  categories.value
    .map(c => ({ value: c.id, label: c.name }))
    .sort((a,b) => a.label.localeCompare(b.label))
)

const availableCategoryOptions = computed(() => {
  const used = new Set(rows.value.map(t => t.category_id))
  const allowId = editing.value?.category_id ?? null
  return categories.value
    .filter(c => !used.has(c.id) || c.id === allowId)
    .map(c => ({ value: c.id, label: c.name }))
    .sort((a,b) => a.label.localeCompare(b.label))
})

const summary = computed(() => {
  const s = { total: 0, active: 0, inactive: 0 }
  for (const r of rows.value) {
    s.total++
    r.is_active ? s.active++ : s.inactive++
  }
  return s
})
const uniqueCategories = computed(() => new Set(rows.value.map(r => r.category_id)).size)

async function fetchCategories() {
  try {
    const data = await adminCategories.list({ per_page: 9999 })
    categories.value = Array.isArray(data?.data) ? data.data : (Array.isArray(data) ? data : [])
  } catch {
    categories.value = []
  }
}

async function fetchTemplates(page = 1) {
  loading.value = true
  try {
    const params = { page }
    if (filterCategoryId.value) params.category_id = filterCategoryId.value
    const data = await adminCategoryTemplates.list(params)

    if (Array.isArray(data?.data)) {
      rows.value = data.data
      meta.value = {
        current_page: Number(data.current_page ?? 1),
        last_page: Number(data.last_page ?? 1),
        total: Number(data.total ?? rows.value.length),
      }
    } else {
      rows.value = Array.isArray(data) ? data : []
      meta.value = null
    }
  } catch (e) {
    rows.value = []
    meta.value = null
  } finally {
    loading.value = false
  }
}

function clearFilters() {
  filterCategoryId.value = ''
  fetchTemplates(1)
}

function openCreate() { editing.value = null; showForm.value = true }
function openEdit(tpl) { editing.value = { ...tpl }; showForm.value = true }
function closeForm() { showForm.value = false }

async function submitForm(payload) {
  saving.value = true
  try {
    if (editing.value?.id) {
      await adminCategoryTemplates.update(editing.value.id, payload)
    } else {
      const alreadyUsed = rows.value.some(t => t.category_id === payload.category_id)
      if (alreadyUsed) {
        alert('This category already has a template.')
        return
      }
      await adminCategoryTemplates.create(payload)
    }
    closeForm()
    await fetchTemplates(meta.value?.current_page ?? 1)
  } catch (e) {
    alert(e?.response?.data?.message || 'Save failed')
  } finally {
    saving.value = false
  }
}

function confirmDelete(t) { toDelete.value = t }
async function doDelete() {
  if (!toDelete.value) return
  saving.value = true
  try {
    await adminCategoryTemplates.destroy(toDelete.value.id)
    toDelete.value = null
    await fetchTemplates(1)
  } catch (e) {
    alert(e?.response?.data?.message || 'Delete failed')
  } finally {
    saving.value = false
  }
}

async function toggleActive(tpl) {
  if (!tpl?.id) return
  const prev = !!tpl.is_active
  actingId.value = tpl.id
  try {
    await adminCategoryTemplates.update(tpl.id, { is_active: prev ? 0 : 1 })
    const idx = rows.value.findIndex(r => r.id === tpl.id)
    if (idx !== -1) rows.value[idx].is_active = !prev
  } catch (e) {
    alert(e?.response?.data?.message || 'Failed to toggle status')
  } finally {
    actingId.value = null
  }
}

function formatDateTime(v) {
  if (!v) return '—'
  try { return new Date(v).toLocaleString() } catch { return String(v) }
}

function exportCsv() {
  if (!rows.value.length) return
  const headers = ['ID','Template','Category','Active','Created','Updated']
  const body = rows.value.map(t => [
    t.id,
    t.template_name ?? '',
    t.category?.name ?? '',
    t.is_active ? 'active' : 'inactive',
    t.created_at ?? '',
    t.updated_at ?? ''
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
  a.download = `category_templates_${new Date().toISOString().slice(0,16).replace(/[:T]/g,'-')}.csv`
  document.body.appendChild(a)
  a.click()
  a.remove()
  URL.revokeObjectURL(a.href)
}

onMounted(async () => {
  await fetchCategories()
  await fetchTemplates(1)
})
</script>
