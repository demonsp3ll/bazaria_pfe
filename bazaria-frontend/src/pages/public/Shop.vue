<!-- src/pages/public/Shop.vue -->
<template>
  <section class="max-w-6xl mx-auto p-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
      <h1 class="text-2xl font-semibold text-neutral-900">Shop</h1>
      <div class="flex items-center gap-2 w-full sm:w-auto">
        <input
          v-model.trim="filters.q"
          type="search"
          class="w-full sm:w-72 rounded border px-3 py-2"
          placeholder="Search products…"
          aria-label="Search products"
          @input="onSearchInput"
        />
        <select v-model="filters.sort" class="rounded border px-3 py-2" @change="applyFilters(true)">
          <option value="">Newest</option>
          <option value="popular">Most viewed</option>
        </select>
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-[240px,1fr] gap-6">
      <aside class="card-3d p-4 space-y-4">
        <div>
          <div class="text-sm font-medium mb-1">Category</div>
          <select v-model="filters.category_id" class="w-full rounded border px-3 py-2" @change="onCategorySelect">
            <option :value="null">All categories</option>
            <optgroup v-for="g in groupedCategories" :key="g.id" :label="g.label">
              <option v-for="c in g.children" :key="c.id" :value="String(c.id)">{{ c.name }}</option>
            </optgroup>
          </select>
        </div>

        <div>
          <div class="text-sm font-medium mb-1">Price</div>
          <div class="flex items-center gap-2">
            <input v-model.number="filters.min_price" type="number" min="0" step="0.01" class="w-full rounded border px-3 py-2" placeholder="Min" />
            <span class="text-neutral-400">—</span>
            <input v-model.number="filters.max_price" type="number" min="0" step="0.01" class="w-full rounded border px-3 py-2" placeholder="Max" />
          </div>
          <button class="btn-3d mt-2 px-3 py-2 w-full" @click="applyFilters(true)">Apply</button>
        </div>

        <div>
          <div class="text-sm font-medium mb-1">Tags</div>
          <div class="flex flex-wrap gap-1.5">
            <label v-for="t in tags" :key="t.id" class="inline-flex items-center gap-1 text-xs border rounded px-2 py-1 cursor-pointer hover:bg-neutral-50">
              <input type="checkbox" :value="t.slug" v-model="filters.tags" />
              #{{ t.name }}
            </label>
          </div>
          <button class="btn-3d mt-2 px-3 py-2 w-full" @click="applyFilters(true)">Apply</button>
        </div>

        <div v-if="isDirty" class="pt-2 border-t">
          <button class="btn-3d px-3 py-2 w-full" @click="resetFilters">Reset</button>
        </div>
      </aside>

      <main>
        <div v-if="loading" class="py-16 text-center text-neutral-600">
          <div class="inline-flex items-center gap-3">
            <div class="w-6 h-6 border-2 border-neutral-300 border-t-neutral-600 rounded-full animate-spin"></div>
            Loading…
          </div>
        </div>

        <div v-else-if="error" class="card-3d p-4 text-red-700 bg-red-50/70 border border-red-200 mb-4">
          {{ error }}
        </div>

        <div v-else>
          <div v-if="items.length === 0" class="card-3d p-6 text-center text-neutral-700">
            <div class="mb-2">No products found.</div>
            <div class="text-sm text-neutral-600">Try adjusting filters or search terms.</div>
          </div>

          <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <ProductCard
              v-for="(p,i) in items"
              :key="p.id"
              :product="p"
              :index="i"
              :in-wishlist="false"
              @toggle-wishlist="handleCardToggleWishlist"
              @add-to-cart="handleCardAddToCart"
            />
          </div>

          <div v-if="meta.total > meta.per_page" class="mt-6 flex items-center justify-center gap-2">
            <button class="btn-3d px-3 py-2" :disabled="!meta.prev_page_url" @click="goPage(meta.current_page - 1)">Prev</button>
            <div class="text-sm text-neutral-600">Page {{ meta.current_page }} of {{ meta.last_page }}</div>
            <button class="btn-3d px-3 py-2" :disabled="!meta.next_page_url" @click="goPage(meta.current_page + 1)">Next</button>
          </div>
        </div>
      </main>
    </div>
  </section>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '@/lib/api'
import { listProducts } from '@/lib/products'
import ProductCard from '@/components/ProductCard.vue'
import { useAuthStore } from '@/store/auth'
import * as guestCart from '@/lib/guestCart'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

const filters = reactive({
  q: '',
  category: '',
  category_id: null,
  tags: [],
  min_price: null,
  max_price: null,
  sort: '',
})

const categories = ref([])
const tags = ref([])
const items = ref([])
const meta = reactive({ current_page: 1, last_page: 1, per_page: 12, total: 0, next_page_url: null, prev_page_url: null })
const loading = ref(true)
const error = ref('')

const pendingCategorySlug = ref(null)
const categoriesLoaded = ref(false)

const isAuthedShopper = computed(() => Boolean(auth?.token) && ['buyer','vendor'].includes((auth?.user?.role || '').toLowerCase()))
const canWishlist = computed(() => Boolean(auth?.token) && (auth?.user?.role || '').toLowerCase() === 'buyer')

const groupedCategories = computed(() => {
  const parents = (categories.value || [])
    .filter(p => !p.parent_id && p.is_active !== 0)
    .sort(sortCats)

  return parents.map(p => ({
    id: p.id,
    label: p.name,

    children: (p.children || [])
      .filter(c => c.is_active !== 0)
      .sort(sortCats),
  }))
})


function sortCats(a, b) {
  const soA = Number(a?.sort_order ?? 0)
  const soB = Number(b?.sort_order ?? 0)
  if (soA !== soB) return soA - soB
  return String(a?.name || '').localeCompare(String(b?.name || ''))
}

onMounted(async () => {
  syncFromQuery()
  await loadMeta()
  if (pendingCategorySlug.value && !filters.category_id) {
    resolveSlugToId(pendingCategorySlug.value)
    pendingCategorySlug.value = null
  }
  await loadProducts()
})

watch(() => route.query, async () => {
  syncFromQuery()
  if (filters.category && !filters.category_id) resolveSlugToId(filters.category)
  await loadProducts()
})

function syncFromQuery () {
  const q = route.query
  filters.q = (q.q || '').toString()
  filters.sort = (q.sort || '').toString()
  filters.min_price = q.min_price != null ? Number(q.min_price) : null
  filters.max_price = q.max_price != null ? Number(q.max_price) : null
  const tg = q.tags
  filters.tags = Array.isArray(tg) ? tg.map(String) : tg ? String(tg).split(',').filter(Boolean) : []
  meta.current_page = q.page ? Number(q.page) : 1
  filters.category_id = q.category_id != null ? String(q.category_id) : null
  filters.category = q.category ? String(q.category) : ''
  if (filters.category && !categoriesLoaded.value) pendingCategorySlug.value = filters.category
  else if (filters.category && categoriesLoaded.value && !filters.category_id) resolveSlugToId(filters.category)
}

function resolveSlugToId (slugOrId) {
  const slug = String(slugOrId)

  const flat = (categories.value || []).flatMap(p => [p, ...(p.children || [])])
  const found = flat.find(c =>
    String(c.slug) === slug ||
    String(c.id) === slug ||
    (c.name && c.name.toLowerCase().replace(/\s+/g,'-').replace(/[^a-z0-9-]/g,'') === slug)
  )
  if (found) {
    filters.category_id = String(found.id)
    filters.category = found.slug || slug
  }
}


function onCategorySelect () {
  const found = categories.value.find(c => String(c.id) === String(filters.category_id))
  filters.category = found?.slug || ''
  applyFilters(true)
}

function kebab (s) {
  return String(s || '').toLowerCase().replace(/\s+/g,'-').replace(/[^a-z0-9-]/g,'')
}

function pushQuery (resetPage = false) {
  const q = {
    ...(filters.q ? { q: filters.q } : {}),
    ...(filters.category ? { category: filters.category } : {}),
    ...(filters.category_id ? { category_id: filters.category_id } : {}),
    ...(filters.sort ? { sort: filters.sort } : {}),
    ...(filters.min_price != null ? { min_price: filters.min_price } : {}),
    ...(filters.max_price != null ? { max_price: filters.max_price } : {}),
    ...(filters.tags.length ? { tags: filters.tags.join(',') } : {}),
    page: resetPage ? 1 : meta.current_page,
  }
  router.replace({ name: 'public.shop', query: q })
}

async function loadMeta () {
  try {
    const [cRes, tRes] = await Promise.all([api.get('/categories'), api.get('/tags')])
    categories.value = cRes.data || []
    tags.value = tRes.data || []
  } catch {}
  finally {
    categoriesLoaded.value = true
    if (filters.category_id && !filters.category) {
      const found = categories.value.find(c => String(c.id) === String(filters.category_id))
      if (found) filters.category = found.slug || kebab(found.name)
    }
  }
}

async function loadProducts () {
  loading.value = true; error.value = ''; items.value = []
  try {
    const categoryParam = filters.category_id ? { category_id: filters.category_id } : (filters.category ? { category: filters.category } : {})
    const params = {
      q: filters.q || undefined,
      ...categoryParam,
      min_price: filters.min_price ?? undefined,
      max_price: filters.max_price ?? undefined,
      sort: filters.sort || undefined,
      tags: filters.tags,
      page: meta.current_page,
    }
    const data = await listProducts(params)
    items.value = data.data || []
    meta.current_page = data.current_page
    meta.last_page = data.last_page
    meta.per_page = data.per_page
    meta.total = data.total
    meta.next_page_url = data.next_page_url
    meta.prev_page_url = data.prev_page_url
  } catch (e) {
    error.value = e?.response?.data?.message || e.message || 'Failed to load products'
  } finally {
    loading.value = false
  }
}

let t = null
function onSearchInput () {
  clearTimeout(t)
  t = setTimeout(() => applyFilters(true), 300)
}

function applyFilters (resetPage = false) {
  if (resetPage) meta.current_page = 1
  pushQuery(resetPage)
  loadProducts()
}

function resetFilters () {
  filters.q = ''
  filters.category = ''
  filters.category_id = null
  filters.tags = []
  filters.min_price = null
  filters.max_price = null
  filters.sort = ''
  applyFilters(true)
}

const isDirty = computed(() => {
  const q = route.query
  return Boolean(
    filters.q || filters.category || filters.category_id || filters.tags.length ||
    filters.min_price != null || filters.max_price != null || filters.sort
  ) || q.page > 1
})

function goPage (p) {
  meta.current_page = Math.max(1, Math.min(p, meta.last_page))
  pushQuery(false)
  loadProducts()
}

async function handleCardToggleWishlist (p) {
  if (!canWishlist.value) return router.push({ path: '/login', query: { redirect: route.fullPath } })
  try { await api.post(`/buyer/wishlist/${p.id}`) }
  catch { try { await api.delete(`/buyer/wishlist/${p.id}`) } catch {} }
}

async function handleCardAddToCart (p) {
  const v = Array.isArray(p?.variants) && p.variants.length ? (p.variants.find(x => x.is_active && Number(x.stock_quantity) > 0) || p.variants[0]) : null
  const payload = { product_id: p.id, variant_id: v?.id || null, quantity: 1 }
  try { if (isAuthedShopper.value) await api.post('/buyer/cart/items', payload); else guestCart.addItem(payload) }
  catch {}
}
</script>

<style scoped>
</style>
