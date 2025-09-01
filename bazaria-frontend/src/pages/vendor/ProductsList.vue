<template>
  <section class="max-w-6xl mx-auto p-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
      <h1 class="text-2xl font-semibold text-neutral-900">Your products</h1>

      <div class="flex flex-1 sm:flex-none items-center gap-2">
        <!-- Search -->
        <input
          v-model.trim="search"
          type="search"
          class="w-full sm:w-56 rounded border px-3 py-2"
          placeholder="Search name, SKU, slug…"
          aria-label="Search products"
        />
        <!-- Status filter -->
        <select v-model="statusFilter" class="rounded border px-2 py-2 text-sm">
          <option value="all">All statuses</option>
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
          <option value="out_of_stock">Out of stock</option>
        </select>

        <button class="btn-3d px-3 py-2" @click="refresh" :disabled="store.loading">Refresh</button>
        <router-link :to="{ name: 'vendor.products.new' }" class="btn-3d-primary px-3 py-2">+ New product</router-link>
      </div>
    </div>

    <!-- Bulk actions bar -->
    <div v-if="selectionCount" class="card-3d mb-3 p-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
      <div class="text-sm text-neutral-800">
        {{ selectionCount }} selected
      </div>
      <div class="flex items-center gap-2">
        <button class="btn-3d px-3 py-2"
                :disabled="busyBulk"
                @click="bulkActivateSelected">
          Activate selected
        </button>
        <button class="btn-3d px-3 py-2"
                :disabled="busyBulk"
                @click="clearSelection">
          Clear selection
        </button>
      </div>
    </div>

    <!-- Loading / error / empty -->
    <div v-if="store.loading" class="py-12 text-center text-neutral-700">Loading…</div>

    <div v-else-if="store.error"
         class="card-3d p-4 text-red-700 bg-red-50/70 border border-red-200 mb-4">
      {{ store.error }}
    </div>

    <div v-else-if="!sorted.length" class="card-3d p-6 text-center text-neutral-700">
      <div class="mb-2">No products found.</div>
      <div class="text-sm text-neutral-600">Try search or change filters.</div>
    </div>

    <!-- Table -->
    <div v-else class="card-3d p-0 overflow-x-auto">
      <table class="w-full text-sm table-3d">
        <thead class="bg-neutral-50 text-neutral-700">
          <tr class="text-left">
            <!-- master checkbox -->
            <th class="px-4 py-3 w-8">
              <input ref="masterCb"
                     type="checkbox"
                     :checked="allVisibleSelected"
                     @change="toggleSelectAllVisible($event.target.checked)"
                     aria-label="Select visible rows" />
            </th>
            <th class="px-4 py-3">
              <button class="th-btn" @click="setSort('name')" :aria-sort="ariaSort('name')">
                Name <span class="arrow">{{ arrow('name') }}</span>
              </button>
            </th>
            <th class="px-4 py-3">
              <button class="th-btn" @click="setSort('status')" :aria-sort="ariaSort('status')">
                Status <span class="arrow">{{ arrow('status') }}</span>
              </button>
            </th>
            <th class="px-4 py-3">
              <button class="th-btn" @click="setSort('variants')" :aria-sort="ariaSort('variants')">
                Variants <span class="arrow">{{ arrow('variants') }}</span>
              </button>
            </th>
            <th class="px-4 py-3">
              <button class="th-btn" @click="setSort('stock')" :aria-sort="ariaSort('stock')">
                Stock <span class="arrow">{{ arrow('stock') }}</span>
              </button>
            </th>
            <th class="px-4 py-3">
              <button class="th-btn" @click="setSort('updated_at')" :aria-sort="ariaSort('updated_at')">
                Updated <span class="arrow">{{ arrow('updated_at') }}</span>
              </button>
            </th>
            <th class="px-4 py-3 text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="p in paginated" :key="p.id" class="border-t hover:bg-black/[0.03]">
            <td class="px-4 py-3 align-top">
              <input type="checkbox"
                     :checked="selectedIds.has(p.id)"
                     @change="toggleSelect(p.id, $event.target.checked)"
                     :aria-label="`Select product #${p.id}`" />
            </td>

            <td class="px-4 py-3 align-top">
              <div class="font-medium text-neutral-900 flex items-center gap-2">
                <span>{{ p.name }}</span>
              </div>
              <div class="text-xs text-neutral-600 flex gap-3 mt-0.5">
                <span>#{{ p.id }}</span>
                <span class="font-mono truncate max-w-[20ch]" :title="p.slug">{{ p.slug }}</span>
                <span v-if="firstSku(p)" class="font-mono" :title="firstSku(p)">SKU: {{ firstSku(p) }}</span>
              </div>
            </td>

            <td class="px-4 py-3">
              <span :class="statusClass(p.status)" class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs">
                <span class="inline-block h-1.5 w-1.5 rounded-full" :class="dotColor(p)" />
                {{ p.status }}
              </span>
            </td>

            <td class="px-4 py-3">{{ variantCount(p) }}</td>
            <td class="px-4 py-3">{{ localTotalStock(p) }}</td>
            <td class="px-4 py-3 text-neutral-700">{{ formatDate(p.updated_at) }}</td>

            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
              <router-link
                :to="{ name: 'vendor.products.show', params: { id: p.id } }"
                class="btn-3d px-2 py-1 text-neutral-900"
              >Edit</router-link>

              <button
                @click="toggleStatus(p)"
                class="btn-3d px-2 py-1 text-neutral-900"
                :disabled="busyId === p.id"
              >{{ p.status === 'active' ? 'Deactivate' : 'Activate' }}</button>

              <!-- Delete (soft delete in backend) -->
              <button
                @click="deleteItem(p)"
                class="btn-3d px-2 py-1 text-red-700"
                :disabled="busyId === p.id"
              >Delete</button>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Footer controls -->
      <div class="flex flex-col sm:flex-row items-center justify-between gap-3 p-3 border-t">
        <div class="text-sm text-neutral-700">
          Showing {{ startItem }}–{{ endItem }} of {{ sorted.length }}
        </div>

        <div class="flex items-center gap-2">
          <label class="text-sm text-neutral-700">Rows:</label>
          <select v-model.number="pageSize" class="text-sm border rounded px-2 py-1">
            <option :value="5">5</option>
            <option :value="10">10</option>
            <option :value="25">25</option>
            <option :value="50">50</option>
          </select>
        </div>

        <div class="flex items-center gap-1">
          <button class="px-2 py-1 text-sm border rounded hover:bg-black/5"
                  :disabled="currentPage === 1"
                  @click="goToPage(1)">«</button>
          <button class="px-2 py-1 text-sm border rounded hover:bg-black/5"
                  :disabled="currentPage === 1"
                  @click="goToPage(currentPage - 1)">‹</button>

          <template v-for="(p, i) in pageList" :key="`p-${i}-${p}`">
            <button v-if="p !== '…'"
                    class="px-2 py-1 text-sm border rounded hover:bg-black/5"
                    :class="currentPage === p ? 'bg-black/10 font-medium' : ''"
                    @click="goToPage(p)">{{ p }}</button>
            <span v-else class="px-2 text-neutral-600">…</span>
          </template>

          <button class="px-2 py-1 text-sm border rounded hover:bg-black/5"
                  :disabled="currentPage === totalPages"
                  @click="goToPage(currentPage + 1)">›</button>
          <button class="px-2 py-1 text-sm border rounded hover:bg-black/5"
                  :disabled="currentPage === totalPages"
                  @click="goToPage(totalPages)">»</button>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, computed, onMounted, watch, watchEffect } from 'vue'
import { useProductStore } from '@/store/product'

const store = useProductStore()

/* search + filters */
const search = ref('')
const statusFilter = ref('all')

/* selection */
const selectedIds = ref(new Set())
const masterCb = ref(null)
const selectionCount = computed(() => selectedIds.value.size)
function toggleSelect(id, checked) {
  const next = new Set(selectedIds.value)
  if (checked) next.add(id); else next.delete(id)
  selectedIds.value = next
}
function toggleSelectAllVisible(checked) {
  const next = new Set(selectedIds.value)
  if (checked) {
    for (const p of paginated.value) next.add(p.id)
  } else {
    for (const p of paginated.value) next.delete(p.id)
  }
  selectedIds.value = next
}
function clearSelection(){ selectedIds.value = new Set() }

/* pagination + sorting */
const pageSize = ref(5)
const currentPage = ref(1)
const sort = ref({ key: 'updated_at', dir: 'desc' })

const busyId = ref(null)
const busyBulk = ref(false)

onMounted(() => { refresh() })
function refresh(){ store.fetchAll() }

/* filter chain (always exclude soft-deleted on vendor view) */
const filtered = computed(() => {
  let items = Array.isArray(store.items) ? store.items : []

  items = items.filter(p => !p.deleted_at)

  if (statusFilter.value !== 'all') {
    const sf = normalizeStatus(statusFilter.value)
    if (sf === 'out_of_stock') {
      items = items.filter(isOutOfStock)
    } else {
      items = items.filter(p => normalizeStatus(p.status) === sf)
    }
  }

  const q = search.value.toLowerCase().trim()
  if (!q) return items

  return items.filter(p => {
    const name = (p.name || '').toLowerCase()
    const slug = (p.slug || '').toLowerCase()
    const sku  = (firstSku(p) || '').toLowerCase()
    return name.includes(q) || slug.includes(q) || sku.includes(q)
  })
})

/* sort helpers */
function getSortValue(p, key){
  switch (key) {
    case 'name': return (p.name || '').toLowerCase()
    case 'status': return normalizeStatus(p.status)
    case 'variants': return variantCount(p)
    case 'stock': return localTotalStock(p)
    case 'updated_at': return p.updated_at ? new Date(p.updated_at).getTime() : 0
    default: return ''
  }
}
const sorted = computed(() => {
  const { key, dir } = sort.value
  const arr = [...filtered.value]
  const mult = dir === 'asc' ? 1 : -1
  return arr.sort((a, b) => {
    const av = getSortValue(a, key)
    const bv = getSortValue(b, key)
    if (typeof av === 'number' && typeof bv === 'number') return (av - bv) * mult
    if (av < bv) return -1 * mult
    if (av > bv) return  1 * mult
    return 0
  })
})
function setSort(key){
  if (sort.value.key === key) sort.value.dir = sort.value.dir === 'asc' ? 'desc' : 'asc'
  else sort.value = { key, dir: key === 'name' || key === 'status' ? 'asc' : 'desc' }
  currentPage.value = 1
}
function arrow(key){ return sort.value.key === key ? (sort.value.dir === 'asc' ? '▲' : '▼') : '' }
function ariaSort(key){ return sort.value.key === key ? (sort.value.dir === 'asc' ? 'ascending' : 'descending') : 'none' }

/* pagination */
const totalPages = computed(() => Math.max(1, Math.ceil(sorted.value.length / (Number(pageSize.value) || 5))))
const startItem = computed(() => (currentPage.value - 1) * pageSize.value + 1)
const endItem = computed(() => Math.min(currentPage.value * pageSize.value, sorted.value.length))
const paginated = computed(() => {
  const size = Number(pageSize.value) || 5
  const start = (currentPage.value - 1) * size
  return sorted.value.slice(start, start + size)
})

function goToPage(p){ currentPage.value = Math.min(Math.max(1, Number(p)), totalPages.value) }
const pageList = computed(() => {
  const total = totalPages.value, cur = currentPage.value, win = 2
  if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1)
  const items = [1], start = Math.max(2, cur - win), end = Math.min(total - 1, cur + win)
  if (start > 2) items.push('…')
  for (let p = start; p <= end; p++) items.push(p)
  if (end < total - 1) items.push('…')
  items.push(total)
  return items
})

/* header checkbox indeterminate state */
const allVisibleSelected = computed(() => paginated.value.length && paginated.value.every(p => selectedIds.value.has(p.id)))
const someVisibleSelected = computed(() => paginated.value.some(p => selectedIds.value.has(p.id)) && !allVisibleSelected.value)
watchEffect(() => {
  if (masterCb.value) masterCb.value.indeterminate = someVisibleSelected.value
})

/* reset page when filters change */
watch([search, statusFilter], () => { currentPage.value = 1 })

/* bulk activate */
async function bulkActivateSelected(){
  if (!selectionCount.value) return
  busyBulk.value = true
  try {
    const byId = new Map((store.items || []).map(p => [p.id, p]))
    const targets = Array.from(selectedIds.value)
      .map(id => byId.get(id))
      .filter(p => p && !p.deleted_at && normalizeStatus(p.status) !== 'active')

    const results = await Promise.allSettled(
      targets.map(p => store.updateStatus(p.id, 'active').then(() => { p.status = 'active' }))
    )
    const failed = results.filter(r => r.status === 'rejected').length
    if (failed) alert(`Activated with ${failed} failures. The rest are good.`)
  } catch (e) {
    alert('Bulk activate failed: ' + (e?.response?.data?.message || e.message))
  } finally {
    busyBulk.value = false
  }
}

/* utils */
function statusClass(s){
  switch (normalizeStatus(s)) {
    case 'active': return 'bg-green-100 text-green-700'
    case 'inactive': return 'bg-yellow-100 text-yellow-700'
    case 'out_of_stock': return 'bg-neutral-100 text-neutral-700'
    default: return 'bg-neutral-100 text-neutral-700'
  }
}
function formatDate(d){ return d ? new Date(d).toLocaleString() : '' }
function variantCount(p){ return Array.isArray(p.variants) ? p.variants.length : Number(p.variant_count || 0) }
function localTotalStock(p){
  if (p.total_stock !== undefined && p.total_stock !== null) return Number(p.total_stock) || 0
  if (Array.isArray(p.variants) && p.variants.length) {
    return p.variants.reduce((s, v) => s + (Number(v?.stock_quantity) || 0), 0)
  }
  return Number(p.stock_quantity) || 0
}
function firstSku(p){ return Array.isArray(p.variants) && p.variants.length ? (p.variants[0]?.sku || '') : (p.sku || '') }

/* status helpers */
function normalizeStatus(s){
  return String(s ?? '').toLowerCase().replace(/\s+/g, '_').replace(/-/g, '_')
}
function isOutOfStock(p){
  return localTotalStock(p) <= 0 || normalizeStatus(p.status) === 'out_of_stock'
}
function dotColor(p){
  if (isOutOfStock(p)) return 'bg-neutral-400'
  const ns = normalizeStatus(p.status)
  if (ns === 'active') return 'bg-green-500'
  if (ns === 'inactive') return 'bg-yellow-500'
  return 'bg-neutral-400'
}

/* actions */
async function toggleStatus(p){
  const next = normalizeStatus(p.status) === 'active' ? 'inactive' : 'active'
  try {
    busyId.value = p.id
    await store.updateStatus(p.id, next)
    p.status = next
  } catch (e) {
    alert('Failed: ' + (e?.response?.data?.message || e.message))
  } finally { busyId.value = null }
}

async function deleteItem(p){
  if (!confirm(`Delete "${p.name}"? You cannot restore it here.`)) return
  try {
    busyId.value = p.id
    await store.remove(p.id)
    refresh()
  } catch (e) {
    alert('Delete failed: ' + (e?.response?.data?.message || e.message))
  } finally { busyId.value = null }
}
</script>

<style scoped>
.table-3d th, .table-3d td { border-color: rgba(0,0,0,0.06); }
.th-btn { display: inline-flex; align-items: center; gap: .375rem; cursor: pointer; user-select: none; }
.arrow { opacity: .7; }
.card-3d {
  background: #fff;
  border: 1px solid rgba(0,0,0,0.06);
  border-radius: 1rem;
  box-shadow: 0 1px 0 rgba(0,0,0,0.02), 0 8px 24px rgba(0,0,0,0.06);
}
.btn-3d, .btn-3d-primary {
  border-radius: .75rem;
  border: 1px solid rgba(0,0,0,0.08);
  background: #fff;
  box-shadow: 0 1px 0 rgba(0,0,0,0.02), 0 6px 16px rgba(0,0,0,0.06);
}
.btn-3d-primary { background: var(--accent, #111827); color: white; border-color: transparent; }
</style>
