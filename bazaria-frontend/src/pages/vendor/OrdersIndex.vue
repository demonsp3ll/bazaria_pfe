<template>
  <section class="max-w-6xl mx-auto p-4 space-y-4">
    <h1 class="text-2xl font-semibold">Orders</h1>

    <!-- Filters -->
    <div class="card-3d p-3 grid grid-cols-1 md:grid-cols-4 gap-3">
      <input v-model="q" placeholder="Search order #…" class="input-3d col-span-1 md:col-span-2" @keyup.enter="load" />
      <select v-model="status" class="input-3d">
        <option value="">All statuses</option>
        <option v-for="s in statuses" :key="s" :value="s">{{ s }}</option>
      </select>
      <div class="flex gap-2">
        <button class="btn-3d px-3 py-2" @click="reset">Reset</button>
        <button class="btn-3d-primary px-3 py-2" @click="load">Apply</button>
      </div>
    </div>

    <div class="card-3d overflow-x-auto">
      <table class="min-w-full text-sm table-3d">
        <thead class="text-neutral-600">
          <tr class="text-left border-b">
            <th class="py-2 pr-4">
              <button class="flex items-center gap-1" @click="setSort('seller_order_number')">
                Seller Order #
                <span v-if="sort==='seller_order_number'">{{ dirIcon }}</span>
              </button>
            </th>
            <th class="py-2 pr-4">
              <button class="flex items-center gap-1" @click="setSort('status')">
                Status
                <span v-if="sort==='status'">{{ dirIcon }}</span>
              </button>
            </th>
            <th class="py-2 pr-4">
              <button class="flex items-center gap-1" @click="setSort('total_amount')">
                Total
                <span v-if="sort==='total_amount'">{{ dirIcon }}</span>
              </button>
            </th>
            <th class="py-2 pr-4">
              <button class="flex items-center gap-1" @click="setSort('created_at')">
                Created
                <span v-if="sort==='created_at'">{{ dirIcon }}</span>
              </button>
            </th>
            <th class="py-2 pr-4">Order #</th>
            <th class="py-2 pr-4 text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="so in rows" :key="so.id" class="border-b">
            <td class="py-2 pr-4 font-medium">{{ so.seller_order_number }}</td>
            <td class="py-2 pr-4"><StatusBadge :status="so.status" /></td>
            <td class="py-2 pr-4">{{ money(so.total_amount) }}</td>
            <td class="py-2 pr-4">{{ date(so.created_at) }}</td>
            <td class="py-2 pr-4">{{ so.order?.order_number }}</td>
            <td class="py-2 pr-0 text-right">
<router-link :to="`/vendor/orders/${so.id}`" class="btn-3d px-2 py-1">Open</router-link>            </td>
          </tr>
          <tr v-if="!loading && rows.length === 0">
            <td colspan="6" class="py-4 text-neutral-600">No orders.</td>
          </tr>
        </tbody>
      </table>
      <div v-if="loading" class="p-3 text-neutral-600">Loading…</div>
    </div>

    <!-- Pagination -->
    <div class="flex items-center justify-between">
      <div class="text-sm text-neutral-600">
        Page {{ meta.current_page }} / {{ meta.last_page }} • Total {{ meta.total }}
      </div>
      <div class="flex gap-2">
        <button class="btn-3d px-3 py-1" :disabled="meta.current_page<=1" @click="goto(meta.current_page-1)">Prev</button>
        <button class="btn-3d px-3 py-1" :disabled="meta.current_page>=meta.last_page" @click="goto(meta.current_page+1)">Next</button>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { listVendorOrders } from '@/lib/vendorOrders'
import StatusBadge from '@/components/StatusBadge.vue'

const loading = ref(false)
const rows = ref([])
const meta = ref({ current_page: 1, last_page: 1, total: 0 })

const q = ref('')
const status = ref('')
const sort = ref('created_at')
const dir = ref('desc')
const page = ref(1)
const list = ref([]);


const statuses = ['pending','confirmed','processing','shipped','delivered','canceled']

const dirIcon = computed(() => dir.value === 'asc' ? '▲' : '▼')

function money(n) {
  const v = Number(n || 0)
  return new Intl.NumberFormat(undefined, { style: 'currency', currency: 'MAD', maximumFractionDigits: 2 }).format(v)
}
function date(s) {
  return new Date(s).toLocaleString()
}

function setSort(col) {
  if (sort.value === col) {
    dir.value = dir.value === 'asc' ? 'desc' : 'asc'
  } else {
    sort.value = col
    dir.value = 'desc'
  }
  page.value = 1
  load()
}
function reset() {
  q.value = ''
  status.value = ''
  sort.value = 'created_at'
  dir.value = 'desc'
  page.value = 1
  load()
}
function goto(p) {
  page.value = p
  load()
}

async function load() {
  const { rows, meta: m } = await getVendorOrders({ page, sort, dir, status, q });
  list.value = rows;
  meta.value = m;
}

onMounted(load)
watch([q, status], () => { /* optional live search */ })
</script>
