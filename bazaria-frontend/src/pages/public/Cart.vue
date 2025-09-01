<template>
  <section class="max-w-6xl mx-auto p-6">
    <!-- Loading -->
    <div v-if="loading" class="py-16 text-center text-neutral-600">
      <div class="inline-flex items-center gap-3">
        <div class="w-6 h-6 border-2 border-neutral-300 border-t-neutral-600 rounded-full animate-spin"></div>
        Loading your cart…
      </div>
    </div>

    <!-- Error -->
    <div v-else-if="error" class="card-3d p-4 border border-red-200 bg-red-50 text-red-700">
      {{ error }}
    </div>

    <!-- Empty -->
    <div v-else-if="!items.length" class="card-3d p-6 text-center">
      <div class="text-4xl mb-2">🛒</div>
      <div class="text-neutral-700">Your cart is empty.</div>
      <router-link :to="{ name: 'public.shop' }" class="btn-3d-primary mt-3 px-4 py-2">
        Continue shopping
      </router-link>
    </div>

    <!-- Cart -->
    <div v-else class="grid grid-cols-1 lg:grid-cols-3 gap-4">
      <!-- Items -->
      <div class="lg:col-span-2 card-3d p-0 overflow-hidden">
        <table class="w-full text-sm">
          <thead class="bg-neutral-50 text-neutral-600">
            <tr class="text-left">
              <th class="px-4 py-3">Item</th>
              <th class="px-4 py-3">Price</th>
              <th class="px-4 py-3">Qty</th>
              <th class="px-4 py-3 text-right">Total</th>
              <th class="px-4 py-3"></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="ci in items" :key="ci.id" class="border-t hover:bg-black/[0.02]">
              <td class="px-4 py-3">
                <div class="flex gap-3">
                  <div class="w-16 h-16 rounded border overflow-hidden bg-neutral-50">
                    <img :src="ci.imageUrl" alt="" class="w-full h-full object-cover" />
                  </div>
                  <div class="min-w-0">
                    <router-link
                      v-if="ci.product?.slug"
                      class="font-medium text-neutral-900 hover:underline"
                      :to="{ name: 'public.product.show', params: { idOrSlug: ci.product.slug || ci.product_id } }"
                    >
                      {{ ci.product?.name || `Product #${ci.product_id}` }}
                    </router-link>
                    <div v-else class="font-medium text-neutral-900">
                      {{ ci.product?.name || `Product #${ci.product_id}` }}
                    </div>

                    <div v-if="ci.variant" class="text-xs text-neutral-600 truncate max-w-[48ch]">
                      {{ ci.variant.name }}
                      <span v-if="ci.variant.sku" class="ml-1 text-neutral-500">• SKU: {{ ci.variant.sku }}</span>
                    </div>

                    <div v-if="ci.outOfStock" class="text-xs text-red-600 mt-0.5">
                      Not available — please remove or reduce quantity.
                    </div>
                    <div
                      v-else-if="ci.variant && Number(ci.variant.stock_quantity) > 0 && Number(ci.variant.stock_quantity) <= 5"
                      class="text-xs text-amber-700 mt-0.5"
                    >
                      Only {{ Number(ci.variant.stock_quantity) }} left
                    </div>
                  </div>
                </div>
              </td>

              <td class="px-4 py-3 align-top whitespace-nowrap">
                {{ money(ci.unitPrice) }}
              </td>

              <td class="px-4 py-3 align-top">
                <div class="inline-flex items-center rounded border">
                  <button
                    class="px-2 py-1"
                    @click="updateQty(ci, ci.quantity - 1)"
                    :disabled="ci.quantity <= 1 || updating.has(ci.id)"
                    aria-label="Decrease quantity"
                  >−</button>
                  <input
                    class="w-14 text-center border-l border-r py-1"
                    type="number"
                    min="1"
                    :value="ci.quantity"
                    @change="onQtyInput(ci, $event)"
                    :disabled="updating.has(ci.id)"
                    :max="ci.variant ? Number(ci.variant.stock_quantity || 999) : 999"
                  />
                  <button
                    class="px-2 py-1"
                    @click="updateQty(ci, ci.quantity + 1)"
                    :disabled="updating.has(ci.id) || (ci.variant && ci.quantity >= Number(ci.variant.stock_quantity || 0))"
                    aria-label="Increase quantity"
                  >+</button>
                </div>
              </td>

              <td class="px-4 py-3 align-top text-right whitespace-nowrap">
                {{ money(ci.lineTotal) }}
              </td>

              <td class="px-4 py-3 align-top text-right">
                <button
                  class="btn-3d px-2 py-1 text-red-700"
                  @click="removeItem(ci)"
                  :disabled="updating.has(ci.id)"
                >
                  Remove
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Summary -->
      <div class="card-3d p-4 h-max">
        <h2 class="text-lg font-semibold mb-3">Order summary</h2>
        <div class="space-y-2 text-sm">
          <div class="flex justify-between">
            <span class="text-neutral-600">Subtotal</span>
            <span class="font-medium">{{ money(subtotal) }}</span>
          </div>
          <div class="flex justify-between text-neutral-500">
            <span>Shipping</span>
            <span>Calculated at checkout</span>
          </div>
          <div class="flex justify-between text-neutral-500">
            <span>Taxes</span>
            <span>Calculated at checkout</span>
          </div>
          <div class="h-px bg-neutral-200 my-2"></div>
          <div class="flex justify-between text-base">
            <span class="font-medium">Total</span>
            <span class="font-bold">{{ money(subtotal) }}</span>
          </div>
        </div>

        <div class="mt-4 space-y-2">
          <button
            class="btn-3d-primary w-full py-2"
            :disabled="checkingOut || !items.length"
            @click="goCheckout"
          >
            <span v-if="checkingOut">Preparing…</span>
            <span v-else>Checkout</span>
          </button>
          <button
            class="btn-3d w-full py-2"
            :disabled="clearing || !items.length"
            @click="clearCart"
          >
            {{ clearing ? 'Clearing…' : 'Clear cart' }}
          </button>
          <router-link :to="{ name: 'public.shop' }" class="btn-3d w-full py-2 text-center">
            Continue shopping
          </router-link>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/lib/api'
import { assetUrl } from '@/lib/products'
import * as guestCart from '@/lib/guestCart'
import { useAuthStore } from '@/store/auth'
import { useCartStore } from '@/store/cart'

const router = useRouter()
const auth = useAuthStore()
const cartStore = useCartStore()

const isAuthedShopper = computed(
  () => Boolean(auth?.token) && ['buyer', 'vendor'].includes(auth?.user?.role || '')
)

const loading = ref(true)
const error   = ref('')
const items   = ref([]) // normalized cart items
const updating = ref(new Set())
const clearing = ref(false)
const checkingOut = ref(false)

onMounted(async () => {
  await loadCart()
  if (auth.token) { try { await cartStore.fetch() } catch {} }
})

async function loadCart () {
  loading.value = true
  error.value = ''
  try {
    if (isAuthedShopper.value) {
      const { data } = await api.get('/buyer/cart')
      const payload = data?.cart ?? data
      const rawItems  = Array.isArray(payload?.items) ? payload.items : []
      items.value = rawItems.map(normalizeItem)
      await hydrateMissingProducts(items.value)
    } else {
      const raw = guestCart.getItems()
      const guestRaw = raw.map(i => ({ ...i, id: `${i.product_id}:${i.variant_id ?? 'null'}` }))
      items.value = guestRaw.map(normalizeItem)
      await hydrateMissingProducts(items.value)
    }
  } catch (e) {
    error.value = e?.response?.data?.message || e.message || 'Failed to load cart'
  } finally {
    loading.value = false
  }
}

async function hydrateMissingProducts(list) {
  const needsFetch = list.filter(ci => {
    const p = ci.product
    const noImages = !p || !Array.isArray(p.images) || p.images.length === 0
    const missingSlug = !p || !p.slug
    const needsVariant = !ci.variant && ci.variant_id
    return noImages || missingSlug || needsVariant
  })

  await Promise.all(needsFetch.map(async ci => {
    try {
      const { data: p } = await api.get(`/products/${ci.product_id}`)
      ci.product = p
      ci.imageUrl = firstImageUrl(p)
      if (!ci.variant && ci.variant_id) {
        ci.variant = (p.variants || []).find(v => v.id === ci.variant_id) || null
      }
      if (ci.unitPrice == null) {
        ci.unitPrice = numberish(ci.variant?.price ?? p.price)
      }
      computeLine(ci)
    } catch {}
  }))
}

function normalizeItem (i) {
  const unit = numberish(i.unit_price ?? i.price ?? i.unitPrice)

  const fallbackProduct = i.product || (i.product_name
    ? { id: i.product_id ?? i.productId, name: i.product_name, slug: i.product_sku, images: [] }
    : null)

  const fallbackVariant = i.variant || ((i.variant_id ?? i.variantId)
    ? { id: i.variant_id ?? i.variantId, sku: i.variant_sku, name: i.variant_name ?? i.variant_sku, price: unit, stock_quantity: i.stock_quantity }
    : null)

  const obj = {
    id: i.id,
    product_id: i.product_id ?? i.productId,
    variant_id: i.variant_id ?? i.variantId ?? null,
    quantity: Number(i.quantity || 1),
    unitPrice: Number.isFinite(unit) ? unit : null,
    product: fallbackProduct,
    variant: fallbackVariant,
    imageUrl: fallbackProduct ? firstImageUrl(fallbackProduct) : '/placeholder.svg',
    outOfStock: false,
    lineTotal: 0,
  }
  if (obj.unitPrice == null) obj.unitPrice = numberish(obj.variant?.price)
  computeLine(obj)
  return obj
}

function firstImageUrl(p) {
  if (!p) return '/placeholder.svg'
  const direct =
    p.featured_image?.url ||
    p.primary_image?.url ||
    p.cover_image?.url ||
    p.image?.url
  if (direct) return direct

  const list = Array.isArray(p.images) ? p.images : []
  if (!list.length) return '/placeholder.svg'

  const sorted = [...list].sort((a, b) =>
    (Number(b.is_primary) - Number(a.is_primary)) ||
    ((a.sort_order ?? 0) - (b.sort_order ?? 0)) ||
    ((a.id ?? 0) - (b.id ?? 0))
  )

  const img = sorted[0]
  return (
    img.url ||
    img.image_url ||
    img.thumbnail_url ||
    img.url_full ||
    (img.path ? assetUrl(img.path) : (img.image_path ? assetUrl(img.image_path) : '/placeholder.svg'))
  )
}

function computeLine (ci) {
  const price = numberish(ci.unitPrice ?? ci.variant?.price)
  const qty   = Math.max(1, Number(ci.quantity || 1))
  ci.lineTotal = price * qty
  if (ci.variant && Number(ci.variant.stock_quantity) < qty) ci.outOfStock = true
  else ci.outOfStock = false
}

const subtotal = computed(() => items.value.reduce((s, i) => s + (i.lineTotal || 0), 0))

function money (n) {
return new Intl.NumberFormat(undefined, { style: 'currency', currency: 'MAD' }).format(Number(n || 0))
}

function numberish (v) {
  const n = typeof v === 'string' ? parseFloat(v) : Number(v)
  return Number.isFinite(n) ? n : 0
}

function onQtyInput (ci, ev) {
  const q = Math.max(1, Math.floor(Number(ev.target.value) || 1))
  updateQty(ci, q)
}

async function updateQty (ci, nextQty) {
  const q = Math.max(1, Math.floor(Number(nextQty) || 1))
  if (q === ci.quantity) return
  updating.value.add(ci.id)
  try {
    if (isAuthedShopper.value && typeof ci.id === 'number') {
      const { data } = await api.patch(`/buyer/cart/items/${ci.id}`, { quantity: q })
      ci.quantity = Number(data?.quantity ?? q)
      if (data?.unit_price != null) ci.unitPrice = numberish(data.unit_price)
      computeLine(ci)
      try { await cartStore.fetch() } catch {}
    } else {
      guestCart.setItemQty({ product_id: ci.product_id, variant_id: ci.variant_id, quantity: q })
      ci.quantity = q
      computeLine(ci)
      // (header badges only shown when logged-in, so no guest sync)
    }
  } catch (e) {
    error.value = e?.response?.data?.message || e.message || 'Failed to update quantity'
    setTimeout(() => { error.value = '' }, 2500)
  } finally {
    updating.value.delete(ci.id)
  }
}

async function removeItem (ci) {
  if (updating.value.has(ci.id)) return
  updating.value.add(ci.id)
  try {
    if (isAuthedShopper.value && typeof ci.id === 'number') {
      await api.delete(`/buyer/cart/items/${ci.id}`)
      try { await cartStore.fetch() } catch {}
    } else {
      guestCart.removeItem({ product_id: ci.product_id, variant_id: ci.variant_id })
    }
    items.value = items.value.filter(x => x.id !== ci.id)
  } catch (e) {
    error.value = e?.response?.data?.message || e.message || 'Failed to remove item'
    setTimeout(() => { error.value = '' }, 2500)
  } finally {
    updating.value.delete(ci.id)
  }
}

async function clearCart () {
  if (!items.value.length || clearing.value) return
  if (!confirm('Clear your entire cart?')) return
  clearing.value = true
  try {
    if (isAuthedShopper.value) {
      await api.delete('/buyer/cart/clear')
      try { await cartStore.fetch() } catch {}
    } else {
      guestCart.clear()
    }
    items.value = []
  } catch (e) {
    error.value = e?.response?.data?.message || e.message || 'Failed to clear cart'
    setTimeout(() => { error.value = '' }, 2500)
  } finally {
    clearing.value = false
  }
}

function goCheckout () {
  if (!isAuthedShopper.value) {
    return router.push({ path: '/login', query: { redirect: '/checkout' } })
  }
  router.push({ name: 'public.checkout' })
}
</script>

<style scoped>
table td, table th { border-color: rgba(0,0,0,0.06); }
</style>
