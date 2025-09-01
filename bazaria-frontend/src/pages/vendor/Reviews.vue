<template>
  <section class="max-w-7xl mx-auto p-4 space-y-4">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-semibold">Product Reviews</h1>
      <button class="btn-3d px-3 py-2" :disabled="loading" @click="reload">
        <span v-if="loading">Refreshing…</span><span v-else>Refresh</span>
      </button>
    </div>

    <!-- Filters -->
    <div class="card-3d p-3 flex flex-wrap gap-2 items-center">
      <input v-model="q" class="input-3d px-3 py-2 min-w-[220px] flex-1" placeholder="Search product / buyer / text" @keyup.enter="goPage(1)" />
      <select v-model="rating" class="input-3d px-3 py-2">
        <option value="">All ratings</option>
        <option v-for="r in [5,4,3,2,1]" :key="r" :value="r">{{ r }}★</option>
      </select>
      <select v-model="status" class="input-3d px-3 py-2">
        <option value="">All statuses</option>
        <option v-for="s in STATUSES" :key="s" :value="s">{{ s }}</option>
      </select>
      <select v-model.number="perPage" class="input-3d px-3 py-2" @change="goPage(1)">
        <option v-for="n in [10,20,50,100]" :key="n" :value="n">{{ n }} / page</option>
      </select>
      <button class="btn-3d px-3 py-2" @click="reset">Reset</button>
    </div>

    <!-- Table -->
    <div class="card-3d overflow-x-auto">
      <table class="min-w-full text-sm table-3d">
        <thead class="text-neutral-600">
          <tr class="text-left border-b">
            <th class="py-2 pr-4">Product</th>
            <th class="py-2 pr-4">Rating</th>
            <th class="py-2 pr-4">Title</th>
            <th class="py-2 pr-4">Review</th>
            <th class="py-2 pr-4">Buyer</th>
            <th class="py-2 pr-4">Created</th>
            <th class="py-2 pr-4">Status</th>
            <th class="py-2 pr-4 text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="rv in rows" :key="rv.id" class="border-b align-top">
            <td class="py-2 pr-4">
              <div class="font-medium max-w-[280px] truncate">{{ rv.product?.name || rv.product_name || '—' }}</div>
              <div class="text-xs text-neutral-500">#{{ rv.product_id }}</div>
            </td>
            <td class="py-2 pr-4">
              <span class="inline-block font-mono">{{ stars(rv.rating) }}</span>
              <span class="ml-1 text-xs text-neutral-500">({{ rv.rating }})</span>
            </td>
            <td class="py-2 pr-4">{{ rv.title || '—' }}</td>
            <td class="py-2 pr-4 max-w-[420px]">
              <div class="line-clamp-3 whitespace-pre-line">{{ rv.body || rv.comment || '—' }}</div>
            </td>
            <td class="py-2 pr-4">
              <!-- 🚫 no email exposure -->
              <div class="truncate max-w-[220px]">
                {{ rv.user?.first_name || rv.buyer_first_name || '' }}
                {{ rv.user?.last_name || rv.buyer_last_name || '' }}
              </div>
            </td>
            <td class="py-2 pr-4">{{ fmt(rv.created_at || rv.updated_at) }}</td>
            <td class="py-2 pr-4">
              <span class="badge-3d capitalize">{{ rv.status || 'pending' }}</span>
            </td>
            <td class="py-2 pr-0">
              <div class="flex justify-end gap-2">
                <button
                  class="btn-3d px-2 py-1 text-xs"
                  :disabled="busyId===rv.id"
                  @click="setStatus(rv,'approved')"
                >Approve</button>
                <button
                  class="btn-3d px-2 py-1 text-xs"
                  :disabled="busyId===rv.id"
                  @click="setStatus(rv,'rejected')"
                >Hide</button>
                <button
                  class="btn-3d px-2 py-1 text-xs"
                  :disabled="busyId===rv.id"
                  @click="remove(rv)"
                >Delete</button>
              </div>
            </td>
          </tr>

          <tr v-if="!loading && rows.length===0">
            <td colspan="8" class="py-4 text-neutral-600">No reviews found.</td>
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
import { ref, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { listVendorReviews, updateVendorReviewStatus, deleteVendorReview } from '@/lib/vendorReviews'

const STATUSES = Object.freeze(['pending','visible','hidden','flagged'])

const route = useRoute()
const router = useRouter()

const loading = ref(false)
const error = ref(null)
const rows = ref([])
const page = ref(1)
const perPage = ref(20)
const lastPage = ref(1)

const q = ref('')
const rating = ref('')
const status = ref('')
const busyId = ref(null)

onMounted(() => {
  const qy = route.query || {}
  page.value     = toInt(qy.page, 1)
  perPage.value  = toInt(qy.per_page, 20)
  q.value        = String(qy.q || '')
  rating.value   = qy.rating ? String(qy.rating) : ''
  status.value   = String(qy.status || '')
  reload()
})

watch([page, perPage, q, rating, status], () => {
  router.replace({
    query: {
      page: page.value,
      per_page: perPage.value,
      q: q.value || undefined,
      rating: rating.value || undefined,
      status: status.value || undefined,
    }
  })
})

let searchTimer
watch(q, () => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => goPage(1), 300)
})

async function reload() {
  loading.value = true; error.value = null
  try {
    const data = await listVendorReviews({
      page: page.value,
      per_page: perPage.value,
      q: q.value,
      rating: rating.value,
      status: status.value,
    })
    rows.value = Array.isArray(data?.data) ? data.data : (Array.isArray(data) ? data : [])
    lastPage.value = Number(data?.last_page || 1)
  } catch (e) {
    error.value = e?.response?.data?.message || 'Failed to load reviews.'
    rows.value = []
    lastPage.value = 1
  } finally {
    loading.value = false
  }
}

function goPage(p){ page.value = Math.max(1, Number(p) || 1); reload() }
function reset(){ q.value=''; rating.value=''; status.value=''; perPage.value=20; page.value=1; reload() }
function fmt(s){ return s ? new Date(s).toLocaleString() : '' }
function stars(n){
  const v = Math.max(0, Math.min(5, Number(n || 0)))
  return '★★★★★☆☆☆☆☆'.slice(5 - Math.round(v), 10 - Math.round(v))
}
function toInt(x, d){ const n = Number(x); return Number.isFinite(n) && n>0 ? n : d }

async function setStatus(rv, s) {
  try {
    busyId.value = rv.id
    await updateVendorReviewStatus(rv.id, s)
    rv.status = s
  } catch (e) {
    alert(e?.response?.data?.message || 'Failed to update status.')
  } finally {
    busyId.value = null
  }
}
async function remove(rv) {
  if (!confirm('Delete this review?')) return
  try {
    busyId.value = rv.id
    await deleteVendorReview(rv.id)
    rows.value = rows.value.filter(r => r.id !== rv.id)
  } catch (e) {
    alert(e?.response?.data?.message || 'Failed to delete review.')
  } finally {
    busyId.value = null
  }
}
</script>

<style scoped>
.input-3d { border: 1px solid rgba(0,0,0,.1); border-radius:.5rem; }
.btn-3d { background:#fff; border:1px solid rgba(0,0,0,.1); border-radius:.5rem; }
.card-3d { background:#fff; border:1px solid rgba(0,0,0,.08); border-radius:1rem; }
.table-3d th, .table-3d td { white-space: nowrap; }
.badge-3d { background: rgba(0,0,0,.06); padding:.125rem .5rem; border-radius:.5rem; }
.line-clamp-3 { display:-webkit-box; -webkit-line-clamp:3; -webkit-box-orient:vertical; overflow:hidden; }
</style>
