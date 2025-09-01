<template>
  <section class="max-w-6xl mx-auto p-6">
    <div class="flex items-end justify-between gap-3 mb-4">
      <div>
        <h1 class="text-2xl font-semibold text-stone-900">Followed shops</h1>
        <p class="text-stone-500 text-sm">{{ rows.length }} saved {{ rows.length === 1 ? 'shop' : 'shops' }}</p>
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
                  d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.5 0L4.314 16.5c-.77.833.192 2.5 1.732 2.5z" />
          </svg>
        </div>
        <p class="text-lg text-stone-700 mb-1">No followed shops yet</p>
        <p class="text-sm text-stone-500">Browse the marketplace and follow your favorite stores.</p>
      </div>
    </div>

    <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
      <article v-for="s in rows" :key="s.id"
               class="group bg-white rounded-lg shadow-sm border border-stone-200/60 overflow-hidden hover:shadow-lg transition-all duration-300 hover:-translate-y-0.5">
        <router-link
          :to="{ name: 'public.shop.show', params: { slug: s.shop_slug } }"
          class="block">
          <div class="relative h-28 w-full bg-stone-100">
            <img v-if="s.banner_url" :src="s.banner_url" alt="" class="absolute inset-0 w-full h-full object-cover">
          </div>
        </router-link>

        <div class="p-4">
          <div class="flex items-center gap-3">
            <img :src="s.logo_url || '/placeholder.svg'" alt=""
                 class="h-10 w-10 rounded-lg border object-cover bg-white">
            <div class="min-w-0">
              <router-link
                :to="{ name: 'public.shop.show', params: { slug: s.shop_slug } }"
                class="block text-stone-900 font-medium truncate hover:underline">
                {{ s.shop_name || 'Shop' }}
              </router-link>
              <div class="text-xs text-stone-500">
                {{ s.followers_count }} follower{{ s.followers_count === 1 ? '' : 's' }}
              </div>
            </div>
          </div>

          <div class="mt-3 flex items-center justify-between">
            <router-link
              :to="{ name: 'public.shop.show', params: { slug: s.shop_slug } }"
              class="text-sm text-stone-700 hover:text-stone-900 underline underline-offset-2">
              Visit shop
            </router-link>

            <button
              class="text-sm px-3 py-1.5 border rounded hover:bg-stone-50 transition disabled:opacity-50"
              :disabled="busy.has(s.id)"
              @click="unfollow(s)">
              Unfollow
            </button>
          </div>
        </div>
      </article>
    </div>
  </section>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '@/lib/api'
import { assetUrl } from '@/lib/products'

const loading = ref(true)
const error = ref('')
const rows = ref([])
const busy = ref(new Set())

onMounted(load)

async function load() {
  loading.value = true
  error.value = ''
  rows.value = []
  try {
    const res = await api.get('/buyer/follows')
    rows.value = normalizeList(res?.data)
  } catch (e) {
    error.value = e?.response?.data?.message || e.message || 'Failed to load followed shops.'
  } finally {
    loading.value = false
  }
}

/**
 * Accepts multiple possible API shapes:
 * - Array of vendors
 * - { data: [...] } paginated
 * - Array of follow records with { vendor: {...} }
 */
function normalizeList(raw) {
  const list = Array.isArray(raw) ? raw : (raw?.data ?? [])
  return list
    .map(item => {
      const v = item.vendor || item // follow record or vendor
      const id = v.vendor_id || v.id
      const slug = v.shop_slug || v.slug
      const name = v.shop_name || v.name || 'Shop'
      const logo = v.logo_url || (v.shop_logo ? assetUrl(v.shop_logo) : null)
      const banner = v.banner_url || (v.shop_banner ? assetUrl(v.shop_banner) : null)
      const followers = Number(v.followers_count ?? item.followers_count ?? 0)
      if (!id || !slug) return null
      return {
        id,
        shop_slug: slug,
        shop_name: name,
        logo_url: logo,
        banner_url: banner,
        followers_count: Number.isFinite(followers) ? followers : 0,
      }
    })
    .filter(Boolean)
}

async function unfollow(s) {
  if (!s?.id) return
  const id = s.id
  if (busy.value.has(id)) return
  busy.value.add(id)

  // optimistic remove
  const prev = rows.value.slice()
  rows.value = rows.value.filter(x => x.id !== id)

  try {
    await api.delete(`/buyer/follows/${id}`)
  } catch (e) {
    // revert on failure
    rows.value = prev
  } finally {
    busy.value.delete(id)
  }
}
</script>

<style scoped>
/* minimal */
</style>
