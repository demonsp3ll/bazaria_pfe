<template>
  <!-- Hero section with improved layout -->

  <!-- Category navigation (renders only when categories exist) -->
  <section
    v-if="categories.length"
    v-reveal="'left'"
    class="bg-white border-b border-stone-200/60"
  >
    <div class="max-w-6xl mx-auto px-6 py-8">
      <div class="flex flex-wrap justify-center gap-1">
        <RouterLink
          v-for="c in categories"
          :key="c.slug"
          :to="{ name: 'public.shop', query: { category: c.slug } }"
          class="px-4 py-2 text-sm font-medium text-stone-700 hover:text-stone-900 hover:bg-stone-50 transition-all duration-200 border-b-2 border-transparent hover:border-stone-300 rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-stone-400/60"
        >
          {{ c.label }}
        </RouterLink>
      </div>
    </div>
  </section>

  <!-- Best Sellers Section -->
  <section class="py-12 bg-white border-b border-stone-200/60">
    <div class="max-w-6xl mx-auto px-6">
      <!-- Section header -->
      <div class="text-center mb-8">
        <h2 class="text-2xl md:text-3xl font-light text-stone-900 mb-3">Best Sellers</h2>
        <div class="w-12 h-px bg-stone-400 mx-auto"></div>
      </div>

      <!-- Loading state -->
      <div v-if="bestLoading" class="text-center mb-4">
        <div class="inline-block px-4 py-2 text-sm text-stone-600 bg-white rounded-full border border-stone-200 shimmer-pill">
          Loading…
        </div>
      </div>

      <!-- Error state -->
      <div v-if="bestError" class="text-center mb-8">
        <p class="text-red-700 bg-red-50 p-3 rounded border border-red-200 inline-block">
          {{ bestError }}
        </p>
      </div>

      <!-- Loading skeletons -->
      <div
        v-if="bestLoading && !best.length"
        class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4"
      >
        <div v-for="n in 10" :key="'b'+n" class="bg-white rounded shadow-sm overflow-hidden">
          <div class="aspect-square bg-stone-100 shimmer"></div>
          <div class="p-3">
            <div class="h-3 w-2/3 bg-stone-100 rounded shimmer mb-2"></div>
            <div class="h-3 w-1/3 bg-stone-100 rounded shimmer"></div>
          </div>
        </div>
      </div>

      <!-- Best sellers grid -->
      <div
        v-else-if="best.length"
        class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4"
      >
        <ProductCard
          v-for="(product, index) in best"
          :key="`bp-${product.id}`"
          :product="product"
          :index="index"
        />
      </div>

      <!-- Empty state -->
      <div v-else-if="!bestLoading" class="text-center text-stone-600 py-8">
        No best sellers yet.
      </div>
    </div>
  </section>

  <!-- Trending Section -->
  <section class="py-12 bg-white border-b border-stone-200/60">
    <div class="max-w-6xl mx-auto px-6">
      <!-- Section header -->
      <div class="text-center mb-8">
        <h2 class="text-2xl md:text-3xl font-light text-stone-900 mb-3">Trending this week</h2>
        <div class="w-12 h-px bg-stone-400 mx-auto"></div>
      </div>

      <!-- Loading state -->
      <div v-if="trendingLoading" class="text-center mb-4">
        <div class="inline-block px-4 py-2 text-sm text-stone-600 bg-white rounded-full border border-stone-200 shimmer-pill">
          Loading…
        </div>
      </div>

      <!-- Error state -->
      <div v-if="trendingError" class="text-center mb-8">
        <p class="text-red-700 bg-red-50 p-3 rounded border border-red-200 inline-block">
          {{ trendingError }}
        </p>
      </div>

      <!-- Loading skeletons -->
      <div
        v-if="trendingLoading && !trending.length"
        class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4"
      >
        <div v-for="n in 10" :key="'t'+n" class="bg-white rounded shadow-sm overflow-hidden">
          <div class="aspect-square bg-stone-100 shimmer"></div>
          <div class="p-3">
            <div class="h-3 w-2/3 bg-stone-100 rounded shimmer mb-2"></div>
            <div class="h-3 w-1/3 bg-stone-100 rounded shimmer"></div>
          </div>
        </div>
      </div>

      <!-- Trending grid -->
      <div
        v-else-if="trending.length"
        class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4"
      >
        <ProductCard
          v-for="(product, index) in trending"
          :key="`tp-${product.id}`"
          :product="product"
          :index="index"
        />
      </div>

      <!-- Empty state -->
      <div v-else-if="!trendingLoading" class="text-center text-stone-600 py-8">
        Nothing trending yet. Check back soon.
      </div>
    </div>
  </section>

  <!-- Latest Arrivals Section -->
  <section class="py-16 bg-stone-50/30">
    <div class="max-w-6xl mx-auto px-6">
      <!-- Section header -->
      <div class="text-center mb-12">
        <h2 class="text-2xl md:text-3xl font-light text-stone-900 mb-3">Latest Arrivals</h2>
        <div class="w-12 h-px bg-stone-400 mx-auto"></div>
      </div>

      <!-- Loading state -->
      <div v-if="loading" class="text-center mb-4">
        <div class="inline-block px-4 py-2 text-sm text-stone-600 bg-white rounded-full border border-stone-200 shimmer-pill">
          Loading…
        </div>
      </div>

      <!-- Error state -->
      <div v-if="error" class="text-center mb-8">
        <p class="text-red-700 bg-red-50 p-4 rounded border border-red-200 inline-block">
          {{ error }}
        </p>
      </div>

      <!-- Loading skeletons -->
      <div
        v-if="loading && !items.length"
        class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4"
      >
        <div v-for="n in 15" :key="n" class="bg-white rounded shadow-sm overflow-hidden">
          <div class="aspect-square bg-stone-100 shimmer"></div>
          <div class="p-3">
            <div class="h-3 w-2/3 bg-stone-100 rounded shimmer mb-2"></div>
            <div class="h-3 w-1/3 bg-stone-100 rounded shimmer"></div>
          </div>
        </div>
      </div>

      <!-- Products grid -->
      <div
        v-else-if="items.length"
        class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4"
      >
        <ProductCard
          v-for="(product, index) in items"
          :key="product.id"
          :product="product"
          :index="index"
        />
      </div>

      <!-- Empty state -->
      <div v-else-if="!loading" class="text-center text-stone-600 py-12">
        <p class="text-lg font-light">No pieces available at this moment.</p>
      </div>

      <!-- Load more button -->
      <div class="mt-12 text-center" v-if="hasMore">
        <button
          @click="loadMore"
          :disabled="loading"
          class="px-8 py-3 text-sm font-medium tracking-wide uppercase bg-white text-stone-700 border border-stone-300 hover:border-stone-400 hover:bg-stone-50 disabled:opacity-60 transition-all duration-200 shadow-sm hover:shadow-md"
        >
          {{ loading ? 'Loading…' : 'View More Pieces' }}
        </button>
      </div>
    </div>
  </section>

  <!-- Newsletter CTA -->
  <section v-reveal="'right'" class="bg-stone-900 text-stone-100">
    <div class="max-w-4xl mx-auto px-6 py-16 text-center">
      <h3 class="text-2xl md:text-3xl font-light mb-4">Stay Informed</h3>
      <p class="text-lg text-stone-300 font-light mb-8 max-w-2xl mx-auto leading-relaxed">
        Be among the first to discover new arrivals and exclusive pieces from our curated artisan network
      </p>
      <form class="flex flex-col sm:flex-row items-center justify-center gap-4 max-w-md mx-auto">
        <label for="email" class="sr-only">Email</label>
        <input
          id="email"
          type="email"
          autocomplete="email"
          placeholder="Enter your email"
          class="flex-1 w-full px-4 py-3 bg-white/10 border border-stone-600 text-stone-100 placeholder-stone-400 focus:outline-none focus:border-stone-400 transition-colors"
        />
        <button
          type="submit"
          class="px-8 py-3 bg-white text-stone-900 hover:bg-stone-100 transition-colors font-medium whitespace-nowrap"
        >
          Subscribe
        </button>
      </form>
    </div>
  </section>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { listProducts } from '@/lib/products'
import { fetchTrending, fetchBestSellers } from '@/store/product'
import ProductCard from '@/components/ProductCard.vue'

// State management
const items = ref([])
const page = ref(1)
const hasMore = ref(true)
const loading = ref(false)
const error = ref(null)

const best = ref([])
const bestLoading = ref(true)
const bestError = ref(null)

const trending = ref([])
const trendingLoading = ref(true)
const trendingError = ref(null)

// Build categories from loaded products (best + trending + arrivals)
const categories = computed(() => {
  const pools = [best.value, trending.value, items.value]
  const seen = new Set()
  const out = []
  for (const pool of pools) {
    for (const p of pool || []) {
      const cat = p?.category
      if (!cat) continue
      const slug =
        cat.slug ||
        (cat.name ? cat.name.toLowerCase().replace(/\s+/g, '-').replace(/[^a-z0-9-]/g, '') : null) ||
        (cat.id != null ? String(cat.id) : null)
      if (!slug || seen.has(slug)) continue
      seen.add(slug)
      out.push({ label: cat.name || slug, slug })
      if (out.length >= 10) return out
    }
  }
  return out
})

// Product fetching functions
async function fetchPage() {
  loading.value = true
  error.value = null
  try {
    const data = await listProducts({ page: page.value })
    items.value.push(...(data.data || []))
    const meta = data.meta || {}
    hasMore.value = (meta.current_page || 1) < (meta.last_page || 1)
  } catch (e) {
    error.value = e?.response?.data?.message || 'Failed to load products'
    hasMore.value = false
  } finally {
    loading.value = false
  }
}

function loadMore() {
  if (!hasMore.value || loading.value) return
  page.value += 1
  fetchPage()
}

// Initialize data on component mount
onMounted(async () => {
  // Load latest arrivals
  fetchPage()

  // Load trending and best sellers concurrently
  const [trendingResult, bestResult] = await Promise.allSettled([
    fetchTrending({ days: 30, limit: 12 }),
    fetchBestSellers({ days: 30, limit: 12 }),
  ])

  // Trending
  if (trendingResult.status === 'fulfilled') {
    trending.value = Array.isArray(trendingResult.value) ? trendingResult.value : []
  } else {
    trendingError.value = trendingResult.reason?.response?.data?.message || 'Failed to load trending products'
  }

  // Best sellers (dedupe only; ProductCard handles images/price)
  if (bestResult.status === 'fulfilled') {
    const arr = Array.isArray(bestResult.value) ? bestResult.value : []
    const seen = new Set()
    best.value = arr.filter(p => p && p.id && !seen.has(p.id) && (seen.add(p.id), true))
  } else {
    bestError.value = bestResult.reason?.response?.data?.message || 'Failed to load best sellers'
  }

  trendingLoading.value = false
  bestLoading.value = false
})
</script>

<style scoped>
/* Subtle linen texture */
.linen-texture {
  background-image:
    radial-gradient(circle at 20% 80%, rgba(120, 110, 100, 0.04) 0%, transparent 50%),
    radial-gradient(circle at 80% 20%, rgba(120, 110, 100, 0.04) 0%, transparent 50%),
    radial-gradient(circle at 40% 40%, rgba(120, 110, 100, 0.02) 0%, transparent 50%);
}

/* Shimmer animations */
@keyframes shimmer {
  0% { background-position: -200% 0; }
  100% { background-position: 200% 0; }
}

.shimmer {
  background-image: linear-gradient(90deg, #f7f7f7 0%, #ffffff 40%, #f7f7f7 80%);
  background-size: 200% 100%;
  animation: shimmer 2s ease-in-out infinite;
}

.shimmer-pill {
  background-image: linear-gradient(90deg, rgba(255,255,255,0.8) 0%, rgba(255,255,255,1) 40%, rgba(255,255,255,0.8) 80%);
  background-size: 200% 100%;
  animation: shimmer 2.5s ease-in-out infinite;
}
</style>
