<!-- src/pages/public/ShopByVendor.vue -->
<template>
  <!-- Shop loaded and approved -->
  <section class="max-w-6xl mx-auto p-0 md:p-6" v-if="loaded && shop">
    <!-- Hero banner with elegant styling -->
    <div class="relative h-44 sm:h-56 md:h-64 w-full overflow-hidden rounded-none md:rounded-xl border border-stone-200/60 bg-gradient-to-br from-stone-50 to-neutral-100">
      <!-- Subtle texture overlay -->
      <div class="absolute inset-0 opacity-20 pointer-events-none">
        <div class="linen-texture absolute inset-0"></div>
      </div>

      <img
        v-if="bannerUrl"
        :src="bannerUrl"
        alt=""
        class="absolute inset-0 w-full h-full object-cover"
      />
      <div v-else class="absolute inset-0 bg-gradient-to-br from-stone-100 to-neutral-200"></div>

      <!-- Elegant overlay -->
      <div class="absolute inset-0 bg-gradient-to-t from-black/40 via-black/10 to-transparent"></div>

      <!-- Shop info positioned elegantly -->
      <div class="absolute inset-x-0 bottom-0 p-4 md:p-6 flex items-end justify-between gap-4">
        <div class="min-w-0 flex-1">
          <div class="flex items-center gap-3 mb-2">
            <div class="relative">
              <img
                :src="logoUrl || '/placeholder.svg'"
                alt=""
                class="h-12 w-12 md:h-16 md:w-16 rounded-lg border-2 border-white/80 object-cover bg-white shadow-lg"
              />
              <!-- Verification badge -->
              <span
                v-if="isApproved"
                class="absolute -top-1 -right-1 flex items-center justify-center w-5 h-5 rounded-full bg-emerald-500 text-white shadow-lg"
                title="Verified shop"
              >
                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                  <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                </svg>
              </span>
            </div>

            <div class="min-w-0">
              <div class="flex items-center gap-2 flex-wrap">
                <h1 class="text-white text-xl md:text-2xl font-light tracking-tight truncate">
                  {{ shop?.shop_name || 'Shop' }}
                </h1>
              </div>
              <div class="text-white/90 text-xs md:text-sm flex items-center gap-2 mt-0.5">
                <span class="font-light">{{ followersText }}</span>
                <span aria-hidden class="text-white/60">•</span>
                <router-link
                  v-if="shop?.shop_slug"
                  :to="{ name: 'public.shop.show', params: { slug: shop.shop_slug } }"
                  class="underline decoration-white/40 hover:decoration-white transition-colors font-light"
                >
                  /shop/{{ shop.shop_slug }}
                </router-link>
              </div>
            </div>
          </div>

          <p
            v-if="shop?.shop_description"
            class="text-white/90 text-sm font-light leading-relaxed line-clamp-2 max-w-3xl"
          >
            {{ shop.shop_description }}
          </p>
        </div>

        <!-- Follow button with elegant styling -->
        <div class="shrink-0">
          <button
            v-if="canFollow"
            class="px-4 py-2 rounded-lg text-sm font-medium border backdrop-blur transition-all duration-300 shadow-lg hover:shadow-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/60"
            :class="isFollowing
              ? 'bg-stone-900/90 text-white border-stone-700 hover:bg-stone-800/90'
              : 'bg-white/90 hover:bg-white text-stone-900 border-white/40'"
            :disabled="followBusy"
            @click="toggleFollow"
          >
            <span v-if="isFollowing" class="flex items-center gap-1">
              Following
              <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
              </svg>
            </span>
            <span v-else>Follow Shop</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Products section with home page styling -->
    <div class="mt-6 md:mt-8">
      <!-- Section header -->
      <div class="text-center mb-8">
        <h2 class="text-2xl md:text-3xl font-light text-stone-900 mb-3">Collection</h2>
        <div class="w-12 h-px bg-stone-400 mx-auto"></div>
      </div>

      <!-- Loading state -->
      <div v-if="loadingProducts" class="text-center mb-8">
        <div class="inline-flex items-center gap-3">
          <div class="w-5 h-5 border-2 border-stone-300 border-t-stone-600 rounded-full animate-spin"></div>
          <span class="text-stone-600 font-light">Loading collection…</span>
        </div>
      </div>

      <!-- Error state -->
      <div v-else-if="prodError" class="text-center mb-8">
        <div class="inline-block px-6 py-3 text-red-700 bg-red-50 border border-red-200 rounded-lg">
          {{ prodError }}
        </div>
      </div>

      <!-- Empty state -->
      <div v-else-if="items.length === 0" class="text-center py-16">
        <div class="max-w-sm mx-auto">
          <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-stone-100 flex items-center justify-center">
            <svg class="w-8 h-8 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M8 13h8m-4-4h.01" />
            </svg>
          </div>
          <p class="text-lg font-light text-stone-600 mb-2">No pieces yet</p>
          <p class="text-sm text-stone-500 font-light">Check back soon for new arrivals</p>
        </div>
      </div>

      <!-- Products grid using shared ProductCard -->
      <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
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

      <!-- Pagination with elegant styling -->
      <div v-if="meta.total > meta.per_page" class="mt-12 flex items-center justify-center gap-4">
        <button
          class="px-4 py-2 text-sm font-medium text-stone-700 bg-white border border-stone-300 hover:border-stone-400 hover:bg-stone-50 disabled:opacity-50 disabled:cursor-not-allowed transition-all rounded-lg shadow-sm hover:shadow-md"
          :disabled="!meta.prev_page_url"
          @click="goPage(meta.current_page - 1)"
        >
          Previous
        </button>

        <div class="flex items-center gap-2 px-3 py-2 text-sm text-stone-600 bg-stone-50 rounded-lg border border-stone-200">
          Page {{ meta.current_page }} of {{ meta.last_page }}
        </div>

        <button
          class="px-4 py-2 text-sm font-medium text-stone-700 bg-white border border-stone-300 hover:border-stone-400 hover:bg-stone-50 disabled:opacity-50 disabled:cursor-not-allowed transition-all rounded-lg shadow-sm hover:shadow-md"
          :disabled="!meta.next_page_url"
          @click="goPage(meta.current_page + 1)"
        >
          Next
        </button>
      </div>
    </div>
  </section>

  <!-- Loading state -->
  <section class="max-w-6xl mx-auto p-6" v-else>
    <div v-if="loadingShop" class="py-20 text-center">
      <div class="inline-flex items-center gap-3">
        <div class="w-6 h-6 border-2 border-stone-300 border-t-stone-600 rounded-full animate-spin"></div>
        <span class="text-stone-600 font-light text-lg">Loading shop…</span>
      </div>
    </div>

    <!-- Error/Not found state -->
    <div v-else class="py-20 text-center">
      <div class="max-w-md mx-auto">
        <div class="w-20 h-20 mx-auto mb-6 rounded-full bg-stone-100 flex items-center justify-center">
          <svg class="w-10 h-10 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.5 0L4.314 16.5c-.77.833.192 2.5 1.732 2.5z" />
          </svg>
        </div>

        <h2 class="text-xl font-light text-stone-900 mb-2">
          {{ errorShop ? 'Shop Unavailable' : 'Shop Not Found' }}
        </h2>

        <p class="text-stone-600 font-light mb-6">
          {{ errorShop || 'This shop may not exist or is not yet approved.' }}
        </p>

        <router-link
          to="/"
          class="inline-flex items-center gap-2 px-6 py-3 text-sm font-medium bg-stone-900 text-white hover:bg-stone-800 transition-colors rounded-lg shadow-sm hover:shadow-md"
        >
          Browse Shops
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
          </svg>
        </router-link>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '@/lib/api'
import { assetUrl } from '@/lib/products'
import { useAuthStore } from '@/store/auth'
import ProductCard from '@/components/ProductCard.vue'
import * as guestCart from '@/lib/guestCart'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

const slug = computed(() => route.params.slug?.toString() || '')

const loadingShop = ref(true)
const loaded = ref(false)
const errorShop = ref('')
const shop = ref(null)

const followBusy = ref(false)
const isFollowing = ref(false)

const loadingProducts = ref(false)
const prodError = ref('')
const items = ref([])
const meta = reactive({
  current_page: 1, last_page: 1, per_page: 12, total: 0,
  next_page_url: null, prev_page_url: null,
})


const isAuthedShopper = computed(
  () => Boolean(auth?.token) && ['buyer','vendor'].includes((auth?.user?.role || '').toLowerCase())
)
const canWishlist = computed(() => Boolean(auth?.token) && (auth?.user?.role || '').toLowerCase() === 'buyer')


const bannerUrl = computed(() => {
  const p = shop.value?.banner_url || shop.value?.shop_banner
  if (!p) return ''
  return p.startsWith?.('http') ? p : assetUrl(p)
})
const logoUrl = computed(() => {
  const p = shop.value?.logo_url || shop.value?.shop_logo
  if (!p) return ''
  return p.startsWith?.('http') ? p : assetUrl(p)
})


const isApproved = computed(() => {
  const s = shop.value
  if (!s) return false
  if (typeof s.status === 'string') return s.status.toLowerCase() === 'approved'
  if (typeof s.is_approved === 'boolean') return s.is_approved
  return true
})


const canFollow = computed(() => !!auth?.token)

const followersText = computed(() => {
  const n = Number(shop.value?.followers_count ?? 0)
  if (!Number.isFinite(n)) return '0 followers'
  return `${n} follower${n === 1 ? '' : 's'}`
})

onMounted(async () => {

  if (auth.token && !auth.user && typeof auth.fetchUser === 'function') {
    try { await auth.fetchUser() } catch {}
  }
  await loadAll()
})

watch(() => slug.value, async () => {
  loaded.value = false
  prodError.value = ''
  await loadAll()
})

async function loadAll() {
  await loadShop()
  if (loaded.value) await loadProducts()
}

async function loadShop() {
  loadingShop.value = true
  loaded.value = false
  errorShop.value = ''
  shop.value = null
  items.value = []
  meta.current_page = 1

  let s = null
  let approved = null


  try {
    const res = await api.get(`/shop/${encodeURIComponent(slug.value)}`)
    const raw = res?.data
    s = raw?.shop ?? raw ?? null
    if (s) {
      approved =
        typeof s.status === 'string'
          ? s.status.toLowerCase() === 'approved'
          : typeof s.is_approved === 'boolean'
          ? Boolean(s.is_approved)
          : null
    }
  } catch (e) {
    errorShop.value = e?.response?.data?.message || e.message || 'Failed to load shop.'
  }


  if (approved === false || !s) {
    try {
      const r2 = await api.get('/shops', { params: { slug: slug.value } })
      const list = r2?.data?.data ?? r2?.data ?? []
      const s2 = Array.isArray(list) ? list.find(x => x.shop_slug === slug.value) : null
      if (s2) {
        s = { ...(s || {}), ...s2 }
        approved = true
      }
    } catch {}
  }

  if (!s) {
    errorShop.value = errorShop.value || 'Shop not found or not approved.'
    loadingShop.value = false
    return
  }

  shop.value = s
  isFollowing.value = Boolean(s.is_following ?? false)

  document.title = `${s.shop_name || 'Shop'} — Curated Collection`

  await hydrateFollow()
  loaded.value = true
  loadingShop.value = false
}

async function hydrateFollow () {
  if (!canFollow.value || !shop.value?.id) return
  try {
    const res = await api.get('/buyer/follows', { params: { per_page: 100 } })
    const raw = res?.data
    let list = []
    if (Array.isArray(raw)) list = raw
    else if (Array.isArray(raw?.data)) list = raw.data

    const ids = list
      .map(x => (x.vendor?.id) || x.vendor_id || x.id)
      .filter(Boolean)

    isFollowing.value = ids.includes(shop.value.id)
  } catch {}
}

async function loadProducts() {
  if (!shop.value?.shop_slug) return
  loadingProducts.value = true
  prodError.value = ''
  try {
    const { data } = await api.get(`/shop/${encodeURIComponent(shop.value.shop_slug)}/products`, {
      params: { page: meta.current_page }
    })
    const pg = data || {}
    items.value = pg.data || []
    meta.current_page = pg.current_page || 1
    meta.last_page = pg.last_page || 1
    meta.per_page = pg.per_page || 12
    meta.total = pg.total || (pg.data ? pg.data.length : 0)
    meta.next_page_url = pg.next_page_url || null
    meta.prev_page_url = pg.prev_page_url || null
  } catch (e) {
    prodError.value = e?.response?.data?.message || e.message || 'Failed to load products'
    items.value = []
  } finally {
    loadingProducts.value = false
  }
}

function goPage(p) {
  meta.current_page = Math.max(1, Math.min(p, meta.last_page))
  loadProducts()
}


async function handleCardToggleWishlist (p) {
  if (!canWishlist.value) {
    return router.push({ path: '/login', query: { redirect: route.fullPath } })
  }
  try {
    await api.post(`/buyer/wishlist/${p.id}`)
  } catch {
    try { await api.delete(`/buyer/wishlist/${p.id}`) } catch (e2) {
      console.error('Wishlist toggle (card) failed:', e2)
    }
  }
}

async function handleCardAddToCart (p) {
  const v = Array.isArray(p?.variants) && p.variants.length
    ? (p.variants.find(x => x.is_active && Number(x.stock_quantity) > 0) || p.variants[0])
    : null
  const payload = { product_id: p.id, variant_id: v?.id || null, quantity: 1 }
  try {
    if (isAuthedShopper.value) {
      await api.post('/buyer/cart/items', payload)
    } else {
      guestCart.addItem(payload)
    }
  } catch (e) {
    console.error('Add to cart (card) failed:', e)
  }
}
async function toggleFollow () {
  if (!canFollow.value) {
    return router.push({ path: '/login', query: { redirect: route.fullPath } })
  }
  if (followBusy.value || !shop.value?.id) return

  const id = shop.value.id
  const prev = isFollowing.value
  const delta = prev ? -1 : 1


  followBusy.value = true
  isFollowing.value = !prev
  shop.value.followers_count = Math.max(0, Number(shop.value.followers_count || 0) + delta)

  try {
    if (prev) {
      await api.delete(`/buyer/follows/${id}`)
    } else {
      await api.post(`/buyer/follows/${id}`)
    }
  } catch (e) {

    isFollowing.value = prev
    shop.value.followers_count = Math.max(0, Number(shop.value.followers_count || 0) - delta)


    console.warn('Follow failed:', e?.response?.data?.message || e.message)
    if (e?.response?.status === 401) {
      return router.push({ path: '/login', query: { redirect: route.fullPath } })
    }
  } finally {
    followBusy.value = false
  }
}
</script>

<style scoped>
/* Elegant linen texture matching home page */
.linen-texture {
  background-image:
    radial-gradient(circle at 20% 80%, rgba(120, 110, 100, 0.04) 0%, transparent 50%),
    radial-gradient(circle at 80% 20%, rgba(58, 38, 18, 0.04) 0%, transparent 50%),
    radial-gradient(circle at 40% 40%, rgba(120, 110, 100, 0.02) 0%, transparent 50%);
}

.line-clamp-2 {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}


</style>
