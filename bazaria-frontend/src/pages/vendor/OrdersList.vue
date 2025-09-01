<template>
  <section class="max-w-7xl mx-auto p-4 space-y-4">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-semibold">Orders</h1>

      <!-- Bulk actions -->
      <div class="flex items-center gap-2">
        <select v-model="bulkStatus" class="input-3d px-3 py-2">
          <option value="">Bulk set status…</option>
          <option v-for="s in STATUSES" :key="s" :value="s">{{ s }}</option>
        </select>
        <button
          class="btn-3d-primary px-3 py-2 disabled:opacity-50"
          :disabled="!canBulkApply || bulkBusy"
          @click="applyBulkStatus"
        >
          <span v-if="bulkBusy">Applying…</span>
          <span v-else>Apply ({{ selectedCount }})</span>
        </button>
        <button
          class="btn-3d px-3 py-2"
          :disabled="selectedCount === 0"
          @click="clearSelection"
        >
          Clear
        </button>
      </div>
    </div>

    <!-- Filters -->
    <div class="card-3d p-3 flex flex-wrap gap-2 items-center">
      <input
        v-model="q"
        @keyup.enter="goPage(1)"
        placeholder="Search SO # / Order #"
        class="input-3d px-3 py-2 flex-1 min-w-[200px]"
      />

      <select v-model="status" @change="goPage(1)" class="input-3d px-3 py-2">
        <option value="">All statuses</option>
        <option v-for="s in STATUSES" :key="s" :value="s">{{ s }}</option>
      </select>

      <select v-model.number="perPage" @change="goPage(1)" class="input-3d px-3 py-2">
        <option v-for="n in [10,20,50,100]" :key="n" :value="n">{{ n }} / page</option>
      </select>

      <button class="btn-3d px-3 py-2" @click="reset">Reset</button>
    </div>

    <!-- Table -->
    <div class="card-3d overflow-x-auto">
      <table class="min-w-full text-sm table-3d">
        <thead class="text-neutral-600">
          <tr class="text-left border-b">
            <th class="py-2 pr-4 w-8 sticky-col">
              <input
                type="checkbox"
                :checked="allVisibleSelected"
                @change="toggleSelectAllVisible($event.target.checked)"
              />
            </th>
            <th class="py-2 pr-4 w-8 sticky-col-2"></th>
            <th class="py-2 pr-4 cursor-pointer" @click="setSort('seller_order_number')">
              Seller Order # <span v-if="sort==='seller_order_number'">({{ dir }})</span>
            </th>
            <th class="py-2 pr-4">Order #</th>
            <th class="py-2 pr-4">Buyer</th>
            <th class="py-2 pr-4 cursor-pointer" @click="setSort('created_at')">
              Created <span v-if="sort==='created_at'">({{ dir }})</span>
            </th>
            <th class="py-2 pr-4 text-right">Items</th>
            <th class="py-2 pr-4 text-right">Qty</th>
            <th class="py-2 pr-4 cursor-pointer" @click="setSort('status')">
              Status <span v-if="sort==='status'">({{ dir }})</span>
            </th>
            <th class="py-2 pr-4 cursor-pointer text-right" @click="setSort('total_amount')">
              Amount <span v-if="sort==='total_amount'">({{ dir }})</span>
            </th>
            <th class="py-2 pr-4">Action</th>
          </tr>
        </thead>

        <tbody>
          <template v-for="row in rows" :key="row.id">
            <!-- Main row -->
            <tr class="border-b">
              <td class="py-2 pr-4 sticky-col">
                <input
                  type="checkbox"
                  :checked="orderAllSelected(row.id)"
                  :disabled="!expanded[row.id] || eligibleItems(row.id).length === 0"
                  @change="toggleSelectOrder(row.id, $event.target.checked)"
                />
              </td>
              <td class="py-2 pr-4 sticky-col-2">
                <button
                  class="px-2 py-1 rounded border border-black/10 hover:bg-black/5"
                  @click="toggleExpand(row.id)"
                  :aria-expanded="!!expanded[row.id]"
                >
                  {{ expanded[row.id] ? '▾' : '▸' }}
                </button>
              </td>
              <td class="py-2 pr-4 font-medium">{{ row.seller_order_number }}</td>
              <td class="py-2 pr-4">{{ row.order?.order_number }}</td>
              <td class="py-2 pr-4">
                <div class="truncate max-w-[240px]">
                  {{ row.order?.user?.first_name }} {{ row.order?.user?.last_name }}
                </div>
              </td>
              <td class="py-2 pr-4">{{ formatDate(row.created_at) }}</td>
              <td class="py-2 pr-4 text-right">{{ row.items_count }}</td>
              <td class="py-2 pr-4 text-right">{{ row.total_quantity }}</td>
              <td class="py-2 pr-4">
                <span class="badge-3d capitalize">{{ row.status }}</span>
              </td>
              <td class="py-2 pr-4 text-right">{{ formatMoney(getRowAmount(row), row.order?.currency || 'MAD') }}</td>
              <td class="py-2 pr-4">
                <router-link class="text-[--accent] hover:underline" :to="`/vendor/orders/${row.id}`">View</router-link>
              </td>
            </tr>

            <!-- Expanded items -->
            <tr v-if="expanded[row.id]" class="border-b bg-black/2">
              <td class="py-2 pr-4 sticky-col"></td>
              <td class="py-2 pr-4 sticky-col-2" colspan="10">
                <div v-if="loadingItems[row.id]" class="text-neutral-600 text-sm">Loading items…</div>
                <div v-else-if="itemsError[row.id]" class="text-red-600 text-sm">{{ itemsError[row.id] }}</div>
                <div v-else>
                  <div v-if="!orderItems[row.id]?.length" class="text-neutral-600 text-sm">No items.</div>
                  <table v-else class="min-w-full text-sm">
                    <thead class="text-neutral-600">
                      <tr class="text-left border-b">
                        <th class="py-2 pr-4 w-8"></th>
                        <th class="py-2 pr-4">Item</th>
                        <th class="py-2 pr-4">SKU</th>
                        <th class="py-2 pr-4">Attributes</th>
                        <th class="py-2 pr-4 text-right">Qty</th>
                        <th class="py-2 pr-4 text-right">Price</th>
                        <th class="py-2 pr-4">Status</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="it in orderItems[row.id]" :key="it.id" class="border-b">
                        <td class="py-2 pr-4">
                          <input
                            type="checkbox"
                            :checked="isSelected(it.id)"
                            :disabled="isLocked(it)"
                            :title="isLocked(it) ? 'Status locked' : ''"
                            @change="toggleItem(it.id, $event.target.checked)"
                          />
                        </td>
                        <td class="py-2 pr-4">{{ it.product_name }}</td>
                        <td class="py-2 pr-4">{{ it.variant_sku || it.product_sku }}</td>
                        <td class="py-2 pr-4">
                          <span v-if="it.product_attributes" class="text-neutral-700">
                            {{ formatAttrs(it.product_attributes) }}
                          </span>
                        </td>
                        <td class="py-2 pr-4 text-right">{{ it.quantity }}</td>
                        <td class="py-2 pr-4 text-right">
                          {{ formatMoney(it.total_price, row.order?.currency || 'MAD') }}
                        </td>
                        <td class="py-2 pr-4 capitalize">
                          <span class="badge-3d">{{ it.status }}</span>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </td>
            </tr>
          </template>

          <tr v-if="!loading && rows.length === 0">
            <td class="py-4 text-neutral-600" colspan="11">No orders found.</td>
          </tr>
        </tbody>
      </table>

      <div v-if="loading" class="p-3 text-neutral-600">Loading…</div>
      <div v-if="error" class="p-3 text-red-600 text-sm">{{ error }}</div>
    </div>

    <!-- Pagination -->
    <div class="flex items-center gap-2 justify-end">
      <button class="btn-3d px-3 py-2" :disabled="page<=1" @click="goPage(page-1)">Prev</button>
      <div class="text-sm">Page {{ page }} of {{ lastPage }}</div>
      <button class="btn-3d px-3 py-2" :disabled="page>=lastPage" @click="goPage(page+1)">Next</button>
    </div>
  </section>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  listVendorOrders,
  getVendorOrder,
  bulkUpdateOrderItemsStatus
} from '@/lib/vendorOrders'


const STATUSES = Object.freeze(['confirmed','processing','shipped','delivered','canceled'])
const TERMINAL = new Set(['canceled','refunded','delivered'])


const route = useRoute()
const router = useRouter()

const loading = ref(false)
const error = ref(null)
const bulkBusy = ref(false)

const rows = ref([])
const page = ref(1)
const perPage = ref(10)
const lastPage = ref(1)

const q = ref('')
const status = ref('')
const sort = ref('created_at')
const dir = ref('desc')


onMounted(() => {
  const qy = route.query || {}
  page.value = toInt(qy.page, 1)
  perPage.value = toInt(qy.per_page, 10)
  q.value = String(qy.q || '')
  status.value = String(qy.status || '')
  sort.value = String(qy.sort || 'created_at')
  dir.value = qy.dir === 'asc' ? 'asc' : 'desc'
  reload()
})


watch([page, perPage, q, status, sort, dir], () => {
  router.replace({
    query: {
      page: page.value,
      per_page: perPage.value,
      q: q.value || undefined,
      status: status.value || undefined,
      sort: sort.value,
      dir: dir.value
    }
  })
})


let searchTimer
watch(q, () => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => goPage(1), 300)
})


const expanded = reactive({})
const orderItems = reactive({})
const loadingItems = reactive({})
const itemsError = reactive({})


const selectedItemIds = ref([])
const bulkStatus = ref('')

const selectedCount = computed(() => selectedItemIds.value.length)
const canBulkApply = computed(() => selectedCount.value > 0 && !!bulkStatus.value)


function isLocked(it) {
  const s = String(it?.status || '').toLowerCase()
  return TERMINAL.has(s)
}
function eligibleItems(orderId) {
  return (orderItems[orderId] || []).filter(it => !isLocked(it))
}

const allVisibleItemIds = computed(() => {
  const ids = []
  for (const r of rows.value) {
    if (expanded[r.id] && Array.isArray(orderItems[r.id])) {
      ids.push(...eligibleItems(r.id).map(i => i.id))
    }
  }
  return ids
})

const allVisibleSelected = computed(() =>
  allVisibleItemIds.value.length > 0 &&
  allVisibleItemIds.value.every(id => selectedItemIds.value.includes(id))
)

function isSelected(id) { return selectedItemIds.value.includes(id) }
function toggleItem(id, checked) {
  if (checked) {
    if (!selectedItemIds.value.includes(id)) selectedItemIds.value = [...selectedItemIds.value, id]
  } else {
    selectedItemIds.value = selectedItemIds.value.filter(x => x !== id)
  }
}
function clearSelection() { selectedItemIds.value = []; bulkStatus.value = '' }

function orderAllSelected(orderId) {
  const items = eligibleItems(orderId)
  if (items.length === 0) return false
  return items.every(it => selectedItemIds.value.includes(it.id))
}
function toggleSelectOrder(orderId, checked) {
  const items = eligibleItems(orderId).map(it => it.id)
  if (items.length === 0) return
  if (checked) {
    const merged = new Set([...selectedItemIds.value, ...items])
    selectedItemIds.value = [...merged]
  } else {
    selectedItemIds.value = selectedItemIds.value.filter(id => !items.includes(id))
  }
}
function toggleSelectAllVisible(checked) {
  const ids = allVisibleItemIds.value
  if (ids.length === 0) return
  if (checked) {
    const merged = new Set([...selectedItemIds.value, ...ids])
    selectedItemIds.value = [...merged]
  } else {
    selectedItemIds.value = selectedItemIds.value.filter(id => !ids.includes(id))
  }
}

async function applyBulkStatus() {
  try {
    if (!canBulkApply.value) return
    bulkBusy.value = true
    const res = await bulkUpdateOrderItemsStatus(selectedItemIds.value, bulkStatus.value) || {}
    const updatedIds = new Set(res.updated || [])


    for (const r of rows.value) {
      const arr = orderItems[r.id] || []
      for (const it of arr) {
        if (updatedIds.has(it.id)) it.status = bulkStatus.value
      }
    }

    const c = res.counts || {}
    const lines = [
      `Applied: ${bulkStatus.value}`,
      `Updated: ${c.updated ?? (res.updated?.length || 0)} / ${c.requested ?? selectedItemIds.value.length}`
    ]
    if (res.invalid?.length)   lines.push(`Invalid transition: ${res.invalid.length}`)
    if (res.unchanged?.length) lines.push(`Unchanged: ${res.unchanged.length}`)
    if (res.not_found?.length) lines.push(`Not found/not yours: ${res.not_found.length}`)
    if (res.stock_blocked?.length) lines.push(`Stock blocked: ${res.stock_blocked.length}`)
    alert(lines.join('\n'))


    await reload()


    const openIds = Object.keys(expanded).filter(k => expanded[k]).map(Number)
    await Promise.all(openIds.map(id => fetchOrderItems(id, true)))

    clearSelection()
  } catch (e) {
    alert(e?.response?.data?.message || 'Bulk update failed.')
  } finally {
    bulkBusy.value = false
  }
}

function formatDate(s) { return s ? new Date(s).toLocaleString() : '' }
function formatMoney(val, ccy = 'MAD') {
  const n = Number(val || 0)
  try {
    return new Intl.NumberFormat(undefined, { style: 'currency', currency: ccy, maximumFractionDigits: 2 }).format(n)
  } catch {
    return new Intl.NumberFormat(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(n) + ` ${ccy}`
  }
}
function formatAttrs(obj) {
  try {
    const parsed = typeof obj === 'string' ? JSON.parse(obj) : obj
    return Object.entries(parsed || {}).map(([k,v]) => `${k}: ${v}`).join(', ')
  } catch { return '' }
}


function getRowAmount(row) {
  const ta = Number(row?.total_amount ?? 0)
  const ga = Number(row?.gross_amount ?? 0)
  return ta > 0 ? ta : ga
}


let requestSeq = 0
async function reload() {
  const mySeq = ++requestSeq
  try {
    loading.value = true
    error.value = null
    const data = await listVendorOrders({
      page: page.value,
      per_page: perPage.value,
      q: q.value,
      status: status.value,
      sort: sort.value,
      dir: dir.value
    })
    if (mySeq !== requestSeq) return
    rows.value = data.data || []
    lastPage.value = data.last_page || 1


    const stillVisible = new Set(allVisibleItemIds.value)
    selectedItemIds.value = selectedItemIds.value.filter(id => stillVisible.has(id))
  } catch (e) {
    if (mySeq !== requestSeq) return
    error.value = e?.response?.data?.message || 'Failed to load orders.'
  } finally {
    if (mySeq === requestSeq) loading.value = false
  }
}

function goPage(p) { page.value = Math.max(1, Number(p) || 1); reload() }
function setSort(key) {
  if (sort.value === key) { dir.value = dir.value === 'asc' ? 'desc' : 'asc' }
  else { sort.value = key; dir.value = 'asc' }
  goPage(1)
}
function reset() {
  q.value = ''
  status.value = ''
  sort.value = 'created_at'
  dir.value = 'desc'
  perPage.value = 10
  page.value = 1
  reload()
}

async function toggleExpand(orderId) {
  expanded[orderId] = !expanded[orderId]
  if (expanded[orderId] && !orderItems[orderId]) await fetchOrderItems(orderId)
}
async function fetchOrderItems(orderId, silent = false) {
  try {
    if (!silent) { loadingItems[orderId] = true; itemsError[orderId] = null }
    const detail = await getVendorOrder(orderId)
    orderItems[orderId] = detail.items || []
  } catch (e) {
    itemsError[orderId] = e?.response?.data?.message || 'Failed to load items.'
    orderItems[orderId] = []
  } finally {
    if (!silent) loadingItems[orderId] = false
  }
}

watch(perPage, () => goPage(1))


function toInt(x, fallback) {
  const n = Number(x); return Number.isFinite(n) && n > 0 ? n : fallback
}
</script>

<style scoped>
.input-3d { border: 1px solid rgba(0,0,0,.1); border-radius: .5rem; }
.table-3d th, .table-3d td { white-space: nowrap; }
.badge-3d { background: rgba(0,0,0,.06); padding: .125rem .5rem; border-radius: .5rem; }
.btn-3d-primary { background: var(--accent, #2563eb); color: white; border-radius: .5rem; box-shadow: 0 2px 0 rgba(0,0,0,.08); }
.btn-3d { background: white; border: 1px solid rgba(0,0,0,.1); border-radius: .5rem; }
.card-3d { background: white; border: 1px solid rgba(0,0,0,.08); border-radius: 1rem; padding: .75rem; }

.sticky-col { position: sticky; left: 0; background: white; z-index: 2; }
.sticky-col-2 { position: sticky; left: 2.5rem; background: white; z-index: 2; }

.text-right { text-align: right; }
</style>
