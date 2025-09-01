<script setup>
import { ref, reactive, watch, onMounted, computed } from 'vue'
import api from '@/lib/api'
import { useRoute, useRouter } from 'vue-router'

const route = useRoute()
const router = useRouter()


const loading = ref(false)
const error = ref('')
const rows = ref([])

const pager = reactive({
  page: Number(route.query.page || 1),
  perPage: Number(route.query.per_page || 20),
  total: 0,
  next_page_url: null,
  prev_page_url: null,
})

const filters = reactive({
  q: route.query.q || '',
  product_id: route.query.product_id || '',
  variant_id: route.query.variant_id || '',
  sku: route.query.sku || '',
  action: route.query.action || '',
  from: route.query.from || '',
  to: route.query.to || '',
})


const sort = reactive({
  key: route.query.sort || 'date',
  dir: route.query.dir === 'asc' ? 'asc' : 'desc',
})


function fmtDate(iso) {
  if (!iso) return '—'
  const d = new Date(iso)
  if (Number.isNaN(d.getTime())) return String(iso)
  return d.toLocaleString()
}

function sign(n) {
  const v = Number(n || 0)
  return v > 0 ? `+${v}` : `${v}`
}

function deltaClass(n) {
  const v = Number(n || 0)
  return v > 0 ? 'text-green-600' : v < 0 ? 'text-red-600' : 'text-gray-600'
}

function pushQuery() {
  const query = {
    page: pager.page,
    per_page: pager.perPage,
    sort: sort.key,
    dir: sort.dir,
  }
  Object.entries(filters).forEach(([k, v]) => {
    if (v !== '' && v != null) query[k] = v
  })
  router.replace({ query })
}


function getVal(r, key) {
  switch (key) {
    case 'date': {
      const t = new Date(r.created_at || r.updated_at || 0).getTime()
      return Number.isNaN(t) ? 0 : t
    }
    case 'product':
      return (r.product_name || r.variant_sku || r.sku || (r.product_id != null ? `#${r.product_id}` : '')).toString()
    case 'delta':
      return Number(r.delta || 0)
    case 'balance_after':
      return Number(r.balance_after || 0)
    case 'action':
      return (r.action || '').toString()
    case 'reason':
      return (r.reason || '').toString()
    default:
      return r[key]
  }
}

const sortedRows = computed(() => {
  const arr = [...rows.value]
  const mul = sort.dir === 'asc' ? 1 : -1
  return arr.sort((a, b) => {
    const va = getVal(a, sort.key)
    const vb = getVal(b, sort.key)

    if (typeof va === 'number' && typeof vb === 'number') return (va - vb) * mul

    const sa = (va ?? '').toString().toLowerCase()
    const sb = (vb ?? '').toString().toLowerCase()
    if (sa < sb) return -1 * mul
    if (sa > sb) return 1 * mul
    return 0
  })
})

function toggleSort(key) {
  if (sort.key === key) {
    sort.dir = sort.dir === 'asc' ? 'desc' : 'asc'
  } else {
    sort.key = key
    sort.dir = 'asc'
  }
}

function sortIcon(key) {
  if (sort.key !== key) return '↕'
  return sort.dir === 'asc' ? '↑' : '↓'
}


async function fetchRows() {
  loading.value = true
  error.value = ''
  try {
    const params = {
      page: pager.page,
      per_page: pager.perPage,

    }

    for (const [k, v] of Object.entries(filters)) {
      if (v !== '' && v != null) params[k] = v
    }

    const { data } = await api.get('/vendor/stock-movements', { params })

    if (data && Array.isArray(data.data)) {
      rows.value = data.data
      pager.total = Number(data.total || 0)
      pager.next_page_url = data.next_page_url || null
      pager.prev_page_url = data.prev_page_url || null
    } else if (Array.isArray(data)) {
      rows.value = data
      pager.total = rows.value.length
      pager.next_page_url = pager.prev_page_url = null
    } else {
      rows.value = data?.items || []
      pager.total = Number(data?.total || rows.value.length)
      pager.next_page_url = data?.next || null
      pager.prev_page_url = data?.prev || null
    }
  } catch (e) {
    error.value = e?.response?.data?.message || e?.message || 'Failed to load stock movements'
  } finally {
    loading.value = false
  }
}


function resetFilters() {
  filters.q = ''
  filters.product_id = ''
  filters.variant_id = ''
  filters.sku = ''
  filters.action = ''
  filters.from = ''
  filters.to = ''
  pager.page = 1
}


onMounted(fetchRows)

watch(
  () => ({ ...filters }),
  () => {
    pager.page = 1
    pushQuery()
    fetchRows()
  },
  { deep: true }
)

watch(
  () => [pager.page, pager.perPage],
  () => {
    pushQuery()
    fetchRows()
  }
)

watch(
  () => ({ ...sort }),
  () => {
    pushQuery()
  },
  { deep: true }
)
</script>

<template>
  <div class="max-w-7xl mx-auto p-4 md:p-6">
    <div class="flex items-center justify-between mb-4">
      <h1 class="text-2xl font-semibold">Stock Movements</h1>
    </div>

    <!-- Filters -->
    <div class="grid grid-cols-1 md:grid-cols-6 gap-3 bg-white rounded-xl p-4 shadow">
      <div class="md:col-span-2">
        <label class="block text-sm text-gray-600 mb-1">Search</label>
        <input v-model.trim="filters.q" type="text" placeholder="product name / reason / order id…"
               class="w-full rounded-lg border px-3 py-2" />
      </div>

      <div>
        <label class="block text-sm text-gray-600 mb-1">Product ID</label>
        <input v-model.trim="filters.product_id" type="number" min="1" class="w-full rounded-lg border px-3 py-2" />
      </div>

      <div>
        <label class="block text-sm text-gray-600 mb-1">Variant ID</label>
        <input v-model.trim="filters.variant_id" type="number" min="1" class="w-full rounded-lg border px-3 py-2" />
      </div>

      <div>
        <label class="block text-sm text-gray-600 mb-1">Variant SKU</label>
        <input v-model.trim="filters.sku" type="text" class="w-full rounded-lg border px-3 py-2" />
      </div>

      <div>
        <label class="block text-sm text-gray-600 mb-1">Action</label>
        <select v-model="filters.action" class="w-full rounded-lg border px-3 py-2">
          <option value="">Any</option>
          <option value="order">order (−)</option>
          <option value="cancel">cancel (+)</option>
          <option value="restock">restock (+)</option>
          <option value="return">return (+)</option>
          <option value="adjust">adjust (±)</option>
        </select>
      </div>

      <div>
        <label class="block text-sm text-gray-600 mb-1">From</label>
        <input v-model="filters.from" type="date" class="w-full rounded-lg border px-3 py-2" />
      </div>

      <div>
        <label class="block text-sm text-gray-600 mb-1">To</label>
        <input v-model="filters.to" type="date" class="w-full rounded-lg border px-3 py-2" />
      </div>

      <div class="md:col-span-6 flex items-center gap-2">
        <button @click="resetFilters" class="px-3 py-2 rounded-lg border hover:bg-gray-50">Reset</button>
        <div class="ml-auto flex items-center gap-2">
          <label class="text-sm text-gray-600">Per page</label>
          <select v-model.number="pager.perPage" class="rounded-lg border px-2 py-1">
            <option :value="10">10</option>
            <option :value="20">20</option>
            <option :value="50">50</option>
            <option :value="100">100</option>
          </select>
        </div>
      </div>
    </div>

    <!-- Table -->
    <div class="mt-4 bg-white rounded-xl shadow overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead class="bg-gray-50 text-gray-600">
          <tr>
            <th class="text-left px-4 py-2 sortable" @click="toggleSort('date')">
              Date <span class="ml-1 opacity-60">{{ sortIcon('date') }}</span>
            </th>
            <th class="text-left px-4 py-2 sortable" @click="toggleSort('product')">
              Product / Variant <span class="ml-1 opacity-60">{{ sortIcon('product') }}</span>
            </th>
            <th class="text-right px-4 py-2 sortable" @click="toggleSort('delta')">
              Δ <span class="ml-1 opacity-60">{{ sortIcon('delta') }}</span>
            </th>
            <th class="text-right px-4 py-2 sortable" @click="toggleSort('balance_after')">
              Balance <span class="ml-1 opacity-60">{{ sortIcon('balance_after') }}</span>
            </th>
            <th class="text-left px-4 py-2 sortable" @click="toggleSort('action')">
              Action <span class="ml-1 opacity-60">{{ sortIcon('action') }}</span>
            </th>
            <th class="text-left px-4 py-2 sortable" @click="toggleSort('reason')">
              Reason <span class="ml-1 opacity-60">{{ sortIcon('reason') }}</span>
            </th>
            <th class="text-left px-4 py-2">Refs</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="loading">
            <td colspan="7" class="px-4 py-6 text-center text-gray-500">Loading…</td>
          </tr>
          <tr v-else-if="error">
            <td colspan="7" class="px-4 py-6 text-center text-red-600">{{ error }}</td>
          </tr>
          <tr v-else-if="!rows.length">
            <td colspan="7" class="px-4 py-6 text-center text-gray-500">No movements</td>
          </tr>

          <tr v-for="r in sortedRows" :key="`mv-${r.id}`" class="border-t">
            <td class="px-4 py-2 whitespace-nowrap">{{ fmtDate(r.created_at || r.updated_at) }}</td>
            <td class="px-4 py-2">
              <div class="font-medium">
                {{ r.product_name || `#${r.product_id ?? '—'}` }}
              </div>
              <div class="text-xs text-gray-500">
                SKU: {{ r.variant_sku || '—' }} · Variant: #{{ r.variant_id }}
              </div>
            </td>
            <td class="px-4 py-2 text-right">
              <span :class="deltaClass(r.delta)">{{ sign(r.delta) }}</span>
            </td>
            <td class="px-4 py-2 text-right">
              {{ r.balance_after }}
            </td>
            <td class="px-4 py-2 capitalize">
              {{ r.action || '—' }}
            </td>
            <td class="px-4 py-2">
              <span class="text-gray-700">{{ r.reason || '—' }}</span>
            </td>
            <td class="px-4 py-2 text-xs text-gray-600">
              <div v-if="r.order_id">Order #{{ r.order_id }}</div>
              <div v-if="r.seller_order_id">Seller #{{ r.seller_order_id }}</div>
              <div v-if="r.order_item_id">Item #{{ r.order_item_id }}</div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Pager -->
    <div class="mt-3 flex items-center justify-between">
      <div class="text-sm text-gray-600">
        Page {{ pager.page }} • Showing {{ rows.length }} / {{ pager.total || '—' }}
      </div>
      <div class="flex gap-2">
        <button
          class="px-3 py-2 rounded-lg border disabled:opacity-50"
          :disabled="pager.page <= 1"
          @click="pager.page = Math.max(1, pager.page - 1)"
        >
          ‹ Prev
        </button>
        <button
          class="px-3 py-2 rounded-lg border disabled:opacity-50"
          :disabled="!pager.next_page_url && rows.length < pager.perPage"
          @click="pager.page = pager.page + 1"
        >
          Next ›
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
table th, table td { border-color: #f1f5f9; }
.sortable { cursor: pointer; user-select: none; }
.sortable:hover { background-color: #f8fafc; }
</style>
