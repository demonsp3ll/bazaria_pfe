<template>
  <section class="max-w-6xl mx-auto p-6">
    <div class="flex items-end justify-between gap-3 mb-4">
      <div>
        <h1 class="text-2xl font-semibold text-stone-900">Shops</h1>
        <p class="text-stone-500 text-sm">
          {{ rows.length }}
          {{ rows.length === 1 ? 'shop' : 'shops' }}
        </p>
      </div>

      <div v-if="loading" class="inline-flex items-center gap-2 text-stone-600">
        <span class="w-4 h-4 border-2 border-stone-300 border-t-stone-700 rounded-full animate-spin"></span>
        Loading…
      </div>
    </div>

    <div v-if="error" class="mb-4 px-4 py-3 rounded border border-red-200 bg-red-50 text-red-700">
      {{ error }}
    </div>

    <div v-if="!loading && rows.length === 0 && !error" class="text-center py-16">
      <div class="max-w-sm mx-auto">
        <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-stone-100 flex items-center justify-center">
          <svg class="w-8 h-8 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                  d="M3 7h18M5 7l1.6 9.6A2 2 0 0 0 8.6 18h6.8a2 2 0 0 0 2-1.4L19 7M9 11h6M9 15h4" />
          </svg>
        </div>
        <p class="text-lg text-stone-700 mb-1">No shops yet</p>
        <p class="text-sm text-stone-500">Once vendors are approved, their shops will show up here.</p>
      </div>
    </div>

    <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
      <article
        v-for="s in rows"
        :key="s.id"
        class="group bg-white rounded-lg shadow-sm border border-stone-200/60 overflow-hidden hover:shadow-lg transition-all duration-300 hover:-translate-y-0.5"
      >
        <RouterLink :to="shopLink(s.shop_slug)" class="block">
          <div class="relative h-28 w-full bg-stone-100">
            <img
              v-if="s.banner_url"
              :src="s.banner_url"
              :alt="`${s.shop_name} banner`"
              class="absolute inset-0 w-full h-full object-cover"
              loading="lazy"
            >
          </div>
        </RouterLink>

        <div class="p-4">
          <div class="flex items-center gap-3">
            <img
              :src="s.logo_url || '/placeholder.svg'"
              :alt="`${s.shop_name} logo`"
              class="h-10 w-10 rounded-lg border object-cover bg-white"
              loading="lazy"
            >
            <div class="min-w-0">
              <RouterLink
                :to="shopLink(s.shop_slug)"
                class="block text-stone-900 font-medium truncate hover:underline"
              >
                {{ s.shop_name || 'Shop' }}
              </RouterLink>
              <div class="text-xs text-stone-500">
                {{ s.followers_count }} follower{{ s.followers_count === 1 ? '' : 's' }}
              </div>
            </div>
          </div>

          <div class="mt-3">
            <p v-if="s.seo_description" class="text-sm text-stone-700 line-clamp-2">
              {{ s.seo_description }}
            </p>
          </div>

          <div class="mt-3 flex items-center justify-between">
            <RouterLink
              :to="shopLink(s.shop_slug)"
              class="text-sm text-stone-700 hover:text-stone-900 underline underline-offset-2"
            >
              Visit shop
            </RouterLink>

            <span
              v-if="s.is_approved"
              class="inline-flex items-center gap-1 text-xs px-2 py-1 rounded bg-green-50 text-green-700 border border-green-200"
              title="Approved"
            >
              ✓ Approved
            </span>
            <span
              v-else
              class="inline-flex items-center gap-1 text-xs px-2 py-1 rounded bg-amber-50 text-amber-700 border border-amber-200"
              title="Pending"
            >
              • Pending
            </span>
          </div>
        </div>
      </article>
    </div>
  </section>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/lib/api'

const loading = ref(true)
const error = ref('')
const rows = ref([])

const router = useRouter()

onMounted(load)

async function load () {
  loading.value = true
  error.value = ''
  rows.value = []
  try {

    const { data } = await api.get('/shops')
    rows.value = normalizeList(data)
  } catch (e) {
    error.value = e?.response?.data?.message || e.message || 'Failed to load shops.'
  } finally {
    loading.value = false
  }
}


function normalizeList (raw) {
  const list = Array.isArray(raw) ? raw : (raw?.data ?? [])
  return list.map(v => ({
    id: v.id,
    shop_name: v.shop_name ?? v.name ?? 'Shop',
    shop_slug: v.shop_slug ?? v.slug,
    logo_url: v.logo_url ?? null,
    banner_url: v.banner_url ?? null,
    followers_count: Number(v.followers_count ?? 0),
    seo_description: v.seo_description ?? '',
    is_approved: !!v.is_approved
  })).filter(x => x.id && x.shop_slug)
}


function shopLink (slug) {
  const hasNamed = router.getRoutes().some(r => r.name === 'public.shop.show')
  return hasNamed ? { name: 'public.shop.show', params: { slug } } : `/shop/${slug}`
}
</script>
