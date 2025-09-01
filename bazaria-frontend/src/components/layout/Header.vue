<template>
  <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[70] focus:px-4 focus:py-2 focus:bg-white focus:border focus:border-stone-300 focus:shadow-lg focus:rounded-lg">
    Skip to content
  </a>

  <header
    :class="[
      'sticky top-0 z-50 transition-all duration-500',
      isHidden ? '-translate-y-full' : 'translate-y-0',
      isSolid ? 'bg-white/95 backdrop-blur-md border-b border-stone-200/60 shadow-sm' : 'bg-transparent'
    ]"
  >
    <div class="max-w-6xl mx-auto px-6 lg:px-8 h-20 flex items-center justify-between gap-4">
      <!-- Logo -->
      <RouterLink to="/" class="shrink-0 flex items-center gap-3 group -m-2 p-2" aria-label="Bazaria home">
        <img :src="logo" alt="Bazaria" class="block h-10 md:h-12 w-auto transition-transform group-hover:scale-105" />
        <span class="text-xl font-light tracking-wider text-stone-900 hidden sm:block">Bazaria</span>
      </RouterLink>

      <!-- Desktop search trigger -->
      <form @submit.prevent="openSearch" role="search" class="hidden md:flex items-center flex-1 justify-center px-2">
        <label class="sr-only" for="global-search-trigger">Search products</label>
        <div class="relative w-full md:max-w-[28rem]">
          <input
            id="global-search-trigger"
            v-model.trim="searchQ"
            type="search"
            autocomplete="off"
            placeholder="Search products…"
            class="w-full rounded-lg border border-stone-300 bg-white/90 px-4 py-2.5 pr-10 placeholder-stone-400
                   focus:border-stone-500 focus:outline-none transition-all"
            @focus="openSearch"
            aria-label="Search products"
          />
          <button type="button" @click="openSearch" class="absolute right-2 top-1/2 -translate-y-1/2 p-1.5 rounded hover:bg-stone-100" aria-label="Search">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <circle cx="11" cy="11" r="7" stroke-width="2"></circle>
              <path d="M20 20l-3.5-3.5" stroke-width="2" stroke-linecap="round"></path>
            </svg>
          </button>
        </div>
      </form>

      <!-- Desktop Navigation -->
      <nav role="navigation" aria-label="Primary" class="hidden lg:flex items-center gap-8 text-sm font-medium">
        <RouterLink to="/" :class="linkClass('/')">Home</RouterLink>
        <RouterLink to="/categories" :class="linkClass('/categories')">Categories</RouterLink>
        <RouterLink to="/shops" :class="linkClass('/shops')">Shops</RouterLink>
      </nav>

      <!-- Right side -->
      <div class="shrink-0 flex items-center gap-4">
        <div class="hidden md:flex items-center gap-4">
          <!-- Wishlist -->
          <RouterLink to="/wishlist" class="relative p-2 text-stone-600 hover:text-stone-900 hover:bg-stone-50/80 rounded-lg transition-all group" aria-label="Wishlist">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                    d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
            </svg>
            <span v-if="auth.user && wishlistCount>0"
                  class="absolute -top-1 -right-1 px-1.5 min-w-[18px] h-[18px] rounded-full text-[11px] leading-[18px] text-white bg-red-500 text-center animate-pulse">
              {{ wishlistCount }}
            </span>
          </RouterLink>

          <!-- Cart -->
          <RouterLink to="/cart" class="relative p-2 text-stone-600 hover:text-stone-900 hover:bg-stone-50/80 rounded-lg transition-all group" aria-label="Cart">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                    d="M16 11V7a4 4 0 00-8 0v4M5 9h14l-1 9H6L5 9z"/>
            </svg>
            <span v-if="(auth.user ? cartCount : guestCartCount) > 0"
                  class="absolute -top-1 -right-1 px-1.5 min-w-[18px] h-[18px] rounded-full text-[11px] leading-[18px] text-white bg-stone-900 text-center">
              {{ auth.user ? cartCount : guestCartCount }}
            </span>
          </RouterLink>

         <NotificationBell v-if="auth.user" />


          <!-- Auth area -->
          <template v-if="!auth.user">
            <RouterLink to="/login" class="px-4 py-2 text-sm font-medium text-stone-700 hover:text-stone-900 rounded-lg hover:bg-stone-50/80 transition-all">
              Sign In
            </RouterLink>
            <RouterLink to="/register" class="px-4 py-2 text-sm font-medium bg-stone-900 text-white hover:bg-stone-800 transition-all shadow-sm hover:shadow-md rounded-lg">
              Join Us
            </RouterLink>
          </template>

          <template v-else>
            <!-- Account dropdown -->
            <div class="relative" ref="acctRef">
              <button @click="toggleAcct"
                      class="flex items-center gap-2 px-3 py-2 border border-stone-300 rounded-lg hover:border-stone-400 hover:shadow-sm text-sm transition-all group"
                      :aria-expanded="acctOpen.toString()" aria-haspopup="menu">
                <div class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-gradient-to-br from-stone-900 to-stone-700 text-white text-xs font-medium shadow-sm">
                  {{ avatarInitials }}
                </div>
                <span class="hidden sm:block text-stone-800 group-hover:text-stone-900 font-medium">{{ auth.user.first_name || auth.user.email }}</span>
                <span v-if="hasShop" class="ml-1 inline-flex w-2 h-2 rounded-full bg-emerald-500 animate-pulse" title="Shop manager"></span>
                <svg class="w-4 h-4 text-stone-500 group-hover:text-stone-700 transition-all" :class="{ 'rotate-180': acctOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
              </button>

              <Transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="scale-95 opacity-0"
                enter-to-class="scale-100 opacity-100"
                leave-active-class="transition duration-150 ease-in"
                leave-from-class="scale-100 opacity-100"
                leave-to-class="scale-95 opacity-0"
              >
                <div v-if="acctOpen"
                     class="absolute right-0 mt-2 w-64 bg-white rounded-xl border border-stone-200/80 shadow-xl z-50 py-2 origin-top-right"
                     role="menu">
                  <div class="px-4 py-3 border-b border-stone-100">
                    <p class="text-sm font-medium text-stone-900">{{ auth.user.first_name }} {{ auth.user.last_name }}</p>
                    <p class="text-xs text-stone-500">{{ auth.user.email }}</p>
                  </div>

                  <RouterLink class="flex items-center gap-3 px-4 py-3 text-sm text-stone-700 hover:text-stone-900 hover:bg-stone-50 transition-colors"
                              :to="{name:'account.profile'}" @click="closeAcct">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    Profile
                  </RouterLink>
                  <RouterLink class="flex items-center gap-3 px-4 py-3 text-sm text-stone-700 hover:text-stone-900 hover:bg-stone-50 transition-colors"
                              :to="{name:'buyer.orders'}" @click="closeAcct">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l-1 9H6L5 9z"/>
                    </svg>
                    Orders
                  </RouterLink>
                  <!-- Refunds -->
<RouterLink
  class="flex items-center gap-3 px-4 py-3 text-sm text-stone-700 hover:text-stone-900 hover:bg-stone-50 transition-colors"
  to="/account/refunds"
  @click="closeAcct"
>
  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
          d="M4 4v6h6M20 20v-6h-6M20 10a8 8 0 10-8 8" />
  </svg>
  Refunds
</RouterLink>

<!-- Disputes -->
<RouterLink
  class="flex items-center gap-3 px-4 py-3 text-sm text-stone-700 hover:text-stone-900 hover:bg-stone-50 transition-colors"
  to="/account/disputes"
  @click="closeAcct"
>
  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
          d="M5 13l4 4L19 7M7 7h10M7 11h6" />
  </svg>
  Disputes
</RouterLink>

                  <RouterLink class="flex items-center gap-3 px-4 py-3 text-sm text-stone-700 hover:text-stone-900 hover:bg-stone-50 transition-colors"
                              :to="{name:'buyer.follows'}" @click="closeAcct">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                    </svg>
                    Follows
                  </RouterLink>
                  <RouterLink class="flex items-center gap-3 px-4 py-3 text-sm text-stone-700 hover:text-stone-900 hover:bg-stone-50 transition-colors"
                              :to="{name:'account.addresses'}" @click="closeAcct">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    Addresses
                  </RouterLink>
                  <div class="my-2 h-px bg-stone-200"></div>
                  <RouterLink v-if="hasShop"
                              class="flex items-center gap-3 px-4 py-3 text-sm text-stone-700 hover:text-stone-900 hover:bg-stone-50 transition-colors"
                              :to="{name:'vendor.dashboard'}" @click="closeAcct">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    Shop Manager
                    <span class="ml-auto inline-flex items-center px-2 py-1 rounded-md text-xs font-medium bg-emerald-100 text-emerald-800">
                      Active
                    </span>
                  </RouterLink>
                  <RouterLink v-else
                              class="flex items-center gap-3 px-4 py-3 text-sm text-stone-700 hover:text-stone-900 hover:bg-stone-50 transition-colors"
                              :to="{name:'vendor.apply'}" @click="closeAcct">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                    </svg>
                    Become a seller
                  </RouterLink>
                  <div class="my-2 h-px bg-stone-200"></div>
                  <button class="w-full flex items-center gap-3 px-4 py-3 text-sm text-stone-700 hover:text-stone-900 hover:bg-red-50 hover:text-red-600 transition-colors text-left"
                          @click="signOut">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    Sign out
                  </button>
                </div>
              </Transition>
            </div>
          </template>
        </div>
      </div>
    </div>
  </header>

  <!-- FULL-SCREEN SEARCH OVERLAY -->
  <Teleport to="body">
    <Transition
      enter-active-class="duration-150 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="duration-100 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div
        v-if="searchOverlayActive"
        class="fixed inset-0 z-[9999] bg-white/95 backdrop-blur-md"
        @keydown.esc.stop.prevent="closeSearch"
        @click.self="closeSearch"
      >
        <div class="relative mx-auto mt-20 w-[min(90vw,64rem)] px-6">
          <form @submit.prevent="submitSearch" class="relative">
            <input
              ref="modalSearchInput"
              v-model.trim="searchQ"
              type="search"
              autocomplete="off"
              placeholder="Search products…"
              class="w-full rounded-2xl border border-stone-300 bg-white px-6 py-4 pr-14 text-lg placeholder-stone-400
                     focus:border-stone-600 focus:ring-1 focus:ring-stone-400 focus:outline-none shadow-lg transition"
              aria-label="Search products (overlay)"
            />
            <button type="submit" class="absolute right-3 top-1/2 -translate-y-1/2 p-2 rounded hover:bg-stone-100" aria-label="Search">
              <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <circle cx="11" cy="11" r="7" stroke-width="2"></circle>
                <path d="M20 20l-3.5-3.5" stroke-width="2" stroke-linecap="round"></path>
              </svg>
            </button>
          </form>
          <div class="mt-3 text-center text-sm text-stone-500">
            Press <kbd class="px-1.5 py-0.5 border rounded">Esc</kbd> to close
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { ref, watch, computed, onMounted, onBeforeUnmount, nextTick } from 'vue'
import { storeToRefs } from 'pinia'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/store/auth'
import { useScrollHeader } from '@/composables/useScrollHeader'
import logo from '@/assets/logo.png'
import { useCartStore } from '@/store/cart'
import { useWishlistStore } from '@/store/wishlist'
import * as guestCart from '@/lib/guestCart'
import NotificationBell from '@/components/notifications/NotificationsBell.vue'

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()

const cartStore = useCartStore()
const wishlistStore = useWishlistStore()
const { count: cartCount } = storeToRefs(cartStore)
const { count: wishlistCount } = storeToRefs(wishlistStore)

const GUEST_KEY = 'guest_cart_v1'
const guestCartCount = ref(guestCart.getCount())
const updateGuestCount = () => { guestCartCount.value = guestCart.getCount() }

onMounted(async () => {
  auth.initFromStorage()
  if (!auth.user && auth.token) {
    try { await auth.fetchUser() } catch {}
  }
  try { await cartStore.fetch() } catch {}
  try { await wishlistStore.fetch() } catch {}
  window.addEventListener('guestcart:changed', updateGuestCount)
  window.addEventListener('storage', (e) => { if (e.key === GUEST_KEY) updateGuestCount() })
})
onBeforeUnmount(() => {
  window.removeEventListener('guestcart:changed', updateGuestCount)
  window.removeEventListener('storage', updateGuestCount)
})

/* Header scroll behavior (no mobile blocking anymore) */
const { isHidden, isSolid } = useScrollHeader({ solidAfter: 8, hideAfter: 80, minDelta: 6 })

/* Nav helpers */
const isActive = (path) => route.path === path || route.path.startsWith(path + '/')
const baseLink = 'relative px-3 py-2 text-sm font-medium transition-all duration-200 border-b-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-stone-400/60'
const linkClass = (path) => [
  baseLink,
  isActive(path)
    ? 'text-stone-900 border-stone-900'
    : 'text-stone-700 hover:text-stone-900 border-transparent hover:border-stone-300'
]

/* Vendor + avatar */
const hasShop = computed(() => {
  const u = auth.user || {}
  return (u.role === 'vendor') || !!u.vendor_id || !!u.shop_id
})
const avatarInitials = computed(() => {
  const u = auth.user || {}
  const f = (u.first_name || '').trim()[0] || ''
  const l = (u.last_name || '').trim()[0] || ''
  return (f + l || (u.email?.[0] ?? '?')).toUpperCase()
})

/* Account dropdown */
const acctOpen = ref(false)
const acctRef = ref(null)
function toggleAcct(){ acctOpen.value = !acctOpen.value }
function closeAcct(){ acctOpen.value = false }
function onDocClick(e){
  if (!acctOpen.value) return
  const el = acctRef.value
  if (el && !el.contains(e.target)) acctOpen.value = false
}
function onDocKey(e){
  if (e.key === 'Escape') {
    acctOpen.value = false
    closeSearch()
  }
}
onMounted(() => {
  document.addEventListener('pointerdown', onDocClick, true)
  document.addEventListener('keydown', onDocKey, true)
})
onBeforeUnmount(() => {
  document.removeEventListener('pointerdown', onDocClick, true)
  document.removeEventListener('keydown', onDocKey, true)
})

/* Search overlay */
const searchQ = ref(route.query.q ? String(route.query.q) : '')
watch(() => route.query.q, q => { searchQ.value = q ? String(q) : '' })

const searchOverlayActive = ref(false)
const modalSearchInput = ref(null)
function openSearch(){
  if (searchOverlayActive.value) return
  searchOverlayActive.value = true
  nextTick(() => modalSearchInput.value?.focus())
}
function closeSearch(){
  searchOverlayActive.value = false
}
function submitSearch () {
  const q = searchQ.value
  router.push({ name: 'public.shop', query: q ? { q } : {} })
  acctOpen.value = false
  closeSearch()
}

/* Placeholder notifications count */
const notifyCount = ref(0)

/* Sign out */
async function signOut(){
  try { await auth.logout() } finally {
    closeAcct()
    router.push('/')
  }
}
</script>

<style scoped>
</style>
