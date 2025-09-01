<!-- src/pages/vendor/OrderShow.vue -->
<template>
  <section class="max-w-[1100px] mx-auto p-4 space-y-4">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-semibold">
        Order <span class="text-neutral-500">#{{ order?.order?.order_number }}</span>
      </h1>
      <router-link to="/vendor/orders" class="btn-3d px-3 py-2">Back</router-link>
    </div>

    <!-- Top facts -->
    <div class="grid md:grid-cols-3 gap-4">
      <div class="card-3d p-3 space-y-1">
        <div class="text-neutral-600 text-sm">Seller Order #</div>
        <div class="font-medium">{{ order?.seller_order_number }}</div>
      </div>
      <div class="card-3d p-3 space-y-1">
        <div class="text-neutral-600 text-sm">Status</div>
        <div><span class="badge-3d">{{ order?.status }}</span></div>
      </div>
      <div class="card-3d p-3 space-y-1">
        <div class="text-neutral-600 text-sm">Placed at</div>
        <div class="font-medium">{{ formatDate(order?.order?.created_at) }}</div>
      </div>
    </div>

    <!-- Buyer / Payment / Shipping -->
    <div class="grid md:grid-cols-3 gap-4">
      <div class="card-3d p-3 space-y-1">
        <h2 class="font-semibold">Buyer</h2>
        <div class="text-sm">
          {{ order?.order?.user?.first_name }} {{ order?.order?.user?.last_name }}
        </div>
      </div>

      <div class="card-3d p-3 space-y-1">
        <h2 class="font-semibold">Payment</h2>
        <div class="text-sm space-y-1">
          <div>Method: <span class="font-medium uppercase">{{ paymentMethod }}</span></div>
          <div>Status: <span class="badge-3d">{{ order?.order?.payment_status || 'unpaid' }}</span></div>
          <div v-if="order?.order?.paid_at">Paid at: {{ formatDate(order.order.paid_at) }}</div>
          <div>Amount: {{ money(amountToShow, currency) }}</div>
          <div v-if="!canFulfillOrder" class="text-xs text-amber-700">
  Payment required before shipping or delivering.
</div>
        </div>
      </div>

      <div class="card-3d p-3 space-y-1" v-if="order?.order?.shipping_address">
        <h2 class="font-semibold">Ship to</h2>
        <div class="text-sm leading-5 whitespace-pre-line">
          {{ formatAddress(order.order.shipping_address) }}
        </div>
      </div>
    </div>

    <!-- Tracking (seller-order level) -->
    <div class="card-3d p-3 space-y-2">
      <h2 class="font-semibold">Shipping Progress</h2>
      <div class="grid md:grid-cols-3 gap-2 text-sm">
        <div class="flex items-center gap-2 md:col-span-2">
          <label class="text-neutral-600 whitespace-nowrap">Tracking:</label>
          <input v-model="trackingNumber" class="input-3d px-3 py-2 w-full" placeholder="e.g. AB123456789MA" />
        </div>
        <div>
          <div v-if="order?.shipped_at">Shipped: {{ formatDate(order.shipped_at) }}</div>
          <div v-if="order?.delivered_at">Delivered: {{ formatDate(order.delivered_at) }}</div>
          <div v-if="!order?.shipped_at && !order?.delivered_at" class="text-neutral-600">—</div>
        </div>
      </div>
      <p class="text-xs text-neutral-500">
        When you mark any item as <strong>shipped</strong>, the tracking number above is saved for this seller order.
      </p>
    </div>

    <!-- Items -->
    <div class="card-3d overflow-x-auto">
      <h2 class="font-semibold p-3 pb-0">Items</h2>
      <table class="min-w-full text-sm table-3d">
        <thead class="text-neutral-600">
          <tr class="text-left border-b">
            <th class="py-2 pr-4">Product</th>
            <th class="py-2 pr-4">Variant SKU</th>
            <th class="py-2 pr-4">Attrs</th>
            <th class="py-2 pr-4">Unit</th>
            <th class="py-2 pr-4">Qty</th>
            <th class="py-2 pr-4">Total</th>
            <th class="py-2 pr-4">Status</th>
            <th class="py-2 pr-4">Action</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="it in items" :key="it.id" class="border-b">
            <td class="py-2 pr-4">
              <div class="flex items-center gap-2">
                <button class="link-ghost" @click="openPreview(it.product_id, it.variant_id)">{{ it.product_name }}</button>
              </div>
            </td>
            <td class="py-2 pr-4">{{ it.variant_sku || '—' }}</td>
            <td class="py-2 pr-4">
              <span v-if="it.product_attributes" class="text-neutral-600">{{ compactAttrs(it.product_attributes) }}</span>
              <span v-else>—</span>
            </td>
            <td class="py-2 pr-4">{{ money(it.unit_price, currency) }}</td>
            <td class="py-2 pr-4">{{ it.quantity }}</td>
            <td class="py-2 pr-4">{{ money(it.total_price, currency) }}</td>
            <td class="py-2 pr-4">
<select v-model="it._next" class="input-3d px-2 py-1" :disabled="isTerminal(it.status)">
  <option :value="it.status">{{ it.status }} (current)</option>
  <option
    v-for="s in nextAllowed(it.status)"
    :key="s"
    :value="s"
    :disabled="optionDisabledFor(it, s)"
  >
    {{ s }}
  </option>
</select>
<div v-if="!canFulfillOrder && !isTerminal(it.status)" class="text-xs text-amber-700 mt-1">
  Payment required before shipping or delivering.
</div>

<div v-if="!canFulfillOrder && !isTerminal(it.status)" class="text-xs text-amber-700 mt-1">
  Payment required before shipping or delivering.
</div>
              <div v-if="isTerminal(it.status)" class="text-xs text-neutral-500 mt-1">Locked (terminal)</div>
            </td>
            <td class="py-2 pr-4">
              <button
                class="btn-3d px-2 py-1"
                :disabled="it._saving || it._next===it.status || isTerminal(it.status)"
                @click="save(it)"
              >
                <span v-if="it._saving">…</span>
                <span v-else>Update</span>
              </button>
            </td>
          </tr>

          <tr v-if="!loading && items.length===0">
            <td class="py-4 text-neutral-600" colspan="8">No items.</td>
          </tr>
        </tbody>
      </table>
      <div v-if="loading" class="p-3 text-neutral-600">Loading…</div>
      <div v-if="error" class="p-3 text-red-600 text-sm">{{ error }}</div>
      <div v-if="notice" class="p-3 text-green-700 bg-green-50 border border-green-200 rounded text-sm mt-2">{{ notice }}</div>
    </div>

    <!-- Product slide-over -->
    <transition name="fade">
      <div v-if="previewOpen" class="drawer-overlay" @click.self="closePreview">
        <aside class="drawer">
          <div class="flex items-center justify-between border-b px-4 py-3">
            <h3 class="font-semibold">Product Preview</h3>
            <button class="btn-icon" @click="closePreview">✕</button>
          </div>

          <div class="p-4 space-y-4">
            <div v-if="previewLoading" class="text-sm text-neutral-600">Loading product…</div>
            <div v-else-if="previewError" class="text-sm text-red-600">{{ previewError }}</div>

            <template v-else>
              <div class="flex gap-3">
                <img :src="primaryImage(previewProduct)" alt="" class="w-20 h-20 object-cover rounded border" @error="onImgError" />
                <div class="min-w-0">
                  <div class="font-medium truncate">{{ previewProduct?.name || '—' }}</div>
                  <div class="text-xs text-neutral-600">Product SKU: {{ previewProduct?.sku || '—' }}</div>
                  <div class="mt-1">
                    <span class="chip" :class="previewProduct?.status === 'active' ? 'chip-ok' : 'chip-muted'">{{ previewProduct?.status || '—' }}</span>
                    <span v-if="selectedVariant" class="chip ml-2">{{ selectedVariant?.sku || '—' }}</span>
                  </div>
                  <div v-if="DEV" class="text-[10px] text-neutral-500 mt-1">img: {{ primaryImage(previewProduct) }}</div>
                </div>
              </div>

              <div v-if="variants.length > 1" class="space-y-1">
                <div class="text-xs text-neutral-600">Variant</div>
                <select v-model.number="selectedVariantId" class="input-3d w-full px-3 py-2">
                  <option v-for="v in variants" :key="v.id" :value="v.id">{{ variantLabel(v) }}</option>
                </select>
              </div>

              <div class="grid grid-cols-2 gap-3">
                <div class="card-3d p-3">
                  <div class="text-xs text-neutral-600">Price</div>
                  <div class="font-medium">{{ money(selectedVariant?.price ?? previewProduct?.price, currency) }}</div>
                </div>
                <div class="card-3d p-3">
                  <div class="text-xs text-neutral-600">Stock</div>
                  <div class="font-medium">
                    {{ selectedVariant?.stock_quantity ?? '—' }}
                    <span v-if="(selectedVariant?.stock_quantity ?? 0) > 0 && (selectedVariant?.stock_quantity ?? 0) <= 5" class="text-xs text-amber-600 ml-1">low</span>
                  </div>
                </div>
              </div>

              <div v-if="selectedVariant?.attributes" class="text-sm">
                <div class="text-xs text-neutral-600 mb-1">Attributes</div>
                <div class="rounded border px-3 py-2 bg-neutral-50">{{ compactAttrs(selectedVariant.attributes) || '—' }}</div>
              </div>

              <div class="flex gap-2 pt-2">
                <router-link :to="`/vendor/products/${previewProduct?.id}`" class="btn-3d px-3 py-2">Open editor</router-link>
                <a :href="publicProductHref(previewProduct)" target="_blank" rel="noopener" class="btn-3d px-3 py-2">View public</a>
              </div>

              <details v-if="DEV" class="mt-2">
                <summary class="cursor-pointer text-xs text-neutral-500">Debug payload</summary>
                <pre class="text-xs overflow-auto max-h-64 bg-neutral-50 rounded border p-2">
{{ JSON.stringify({ product: previewProduct, variants }, null, 2) }}
                </pre>
              </details>
            </template>
          </div>
        </aside>
      </div>
    </transition>
  </section>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRoute } from 'vue-router'
import { getVendorOrder, updateOrderItemStatus } from '@/lib/vendorOrders'
import { getVendorProduct, listVendorVariants, listVendorProductImages } from '@/lib/vendorProducts'

const route = useRoute()

const loading = ref(false)
const error = ref(null)
const notice = ref(null)

const order = ref(null)
const items = ref([])
const trackingNumber = ref('')


const allowed = {
  pending:   ['confirmed','processing','shipped','delivered','canceled'],
  confirmed: ['processing','shipped','delivered','canceled'],
  paid:      ['processing','shipped','delivered','canceled'],
  processing:['shipped','delivered','canceled'],
  shipped:   ['delivered'],
  delivered: [],
  canceled:  [],
  refunded:  [],
}

const isTerminal = s => ['canceled','refunded','delivered'].includes(String(s||'').toLowerCase())
const nextAllowed = s => allowed[s] || []



function optionDisabledFor(it, s) {
  if (['shipped','delivered'].includes(s)) {
    if (isTerminal(it.status)) return true
    if (!canFulfillOrder.value) return true
  }
  return false
}



const currency = computed(() => order.value?.order?.currency || 'MAD')
const grossAmount = computed(() => items.value.reduce((sum, it) => sum + Number(it.total_price || 0), 0))
const amountToShow = computed(() => {
  const fromDb = Number(order.value?.order?.total_amount || 0)
  return fromDb > 0 ? fromDb : grossAmount.value
})


const paymentMethod = computed(() => 'online')
const canFulfillOrder = computed(() => {
  const ps = (order.value?.order?.payment_status || '').toLowerCase()
  return ['paid','authorized','partially_paid','partially_refunded'].includes(ps)
})





function formatDate(s) { return s ? new Date(s).toLocaleString() : '' }
function money(n, ccy = 'MAD') {
  const v = Number(n || 0)
  try {
    return new Intl.NumberFormat(undefined, { style: 'currency', currency: ccy || 'MAD', maximumFractionDigits: 2 }).format(v)
  } catch {
    return new Intl.NumberFormat(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(v) + ` ${ccy || ''}`
  }
}
function compactAttrs(obj) { return Object.entries(obj || {}).map(([k,v]) => `${k}:${v}`).join(', ') }
function formatAddress(a = {}) {
  const rows = []
  if (a.name || a.full_name) rows.push(a.name || a.full_name)
  const street = [a.line1 || a.address_line1, a.line2 || a.address_line2].filter(Boolean).join(' ')
  if (street) rows.push(street)
  const town = [a.city, a.region || a.state, a.postal_code].filter(Boolean).join(' ')
  if (town) rows.push(town)
  if (a.country) rows.push(a.country)
  if (a.phone) rows.push(`☎ ${a.phone}`)
  return rows.join('\n')
}


async function load() {
  try {
    loading.value = true
    error.value = null
    notice.value = null
    const data = await getVendorOrder(route.params.id)
    order.value = data
    trackingNumber.value = data?.shipping_tracking_number || ''
    items.value = (data.items || []).map(it => ({ ...it, _next: it.status, _saving: false }))
  } catch (e) {
    error.value = e?.response?.data?.message || 'Failed to load order.'
  } finally {
    loading.value = false
  }
}


async function save(it) {
  if (isTerminal(it.status) || it._next === it.status) return

  if (!canFulfillOrder.value && (it._next === 'shipped' || it._next === 'delivered')) {
    error.value = 'Payment required before shipping or delivering.'
    return
  }

  try {
    it._saving = true
    error.value = null
    notice.value = null

    const payload = it._next === 'shipped'
      ? { status: it._next, tracking_number: (trackingNumber.value || '').trim() || undefined }
      : { status: it._next }

    const res = await updateOrderItemStatus(it.id, payload)
    it.status = res.status
    it._next = res.status
    notice.value = `Item #${it.id} status updated to ${res.status}.`
  } catch (e) {
    error.value = e?.response?.data?.message || 'Failed to update status.'
    it._next = it.status
  } finally {
    it._saving = false
  }
}


/* ---------- Product Preview (slide-over) ---------- */
const previewOpen = ref(false)
const previewLoading = ref(false)
const previewError = ref(null)
const previewProduct = ref(null)
const variants = ref([])
const selectedVariantId = ref(null)
const selectedVariant = computed(() => {
  const id = selectedVariantId.value
  return variants.value.find(v => String(v.id) === String(id))
})


const DEV = ref(false)
if (typeof window !== 'undefined') {
  window.addEventListener('keydown', (e) => { if (e.key === 'D' && e.shiftKey) DEV.value = !DEV.value })
}


const ASSET_BASE = (import.meta.env && import.meta.env.VITE_ASSET_BASE_URL) || (typeof window !== 'undefined' ? window.location.origin : '')
const PLACEHOLDER_IMG = 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0naHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmcnIHdpZHRoPScxNjAnIGhlaWdodD0nMTYwJyB2aWV3Qm94PScwIDAgMTYwIDE2MCc+PHJlY3QgZmlsbD0nI2YzZjRmNicgd2lkdGg9JzE2MCcgaGVpZ2h0PScxNjAnLz48dGV4dCB4PSc1MCUnIHk9JzUwJScgZG9taW5hbnQtYmFzZWxpbmU9J21pZGRsZScgdGV4dC1hbmNob3I9J21pZGRsZScgZmlsbD0nIjljYTNhZicgZm9udC1zaXplPScxNCc+Tm8gaW1hZ2U8L3RleHQ+PC9zdmc+'

const safeStr = u => typeof u === 'string' && u.trim().length > 0 ? u.trim() : null
const isAbsolute = u => /^https?:\/\//i.test(u) || u?.startsWith('data:image/')

function looksLikeImagePath(s) {
  if (typeof s !== 'string') return false
  return (
    /(\.png|\.jpe?g|\.webp|\.gif|\.svg|\.bmp|\.tiff?)(\?|#|$)/i.test(s) ||
    s.includes('/storage/') || s.startsWith('storage/') ||
    s.includes('/uploads/') || s.startsWith('uploads/') ||
    s.includes('/media/') || s.startsWith('media/') ||
    s.includes('/public/') || s.startsWith('public/') ||
    s.startsWith('data:image/') ||
    /\/images?\//i.test(s) || /\/photos?\//i.test(s) ||
    /\/gallery\//i.test(s) || /\/thumbnails?\//i.test(s) ||
    /amazonaws\.com/i.test(s) || /cloudinary\.com/i.test(s) || /imgur\.com/i.test(s)
  )
}

function toAbsolute(u) {
  if (!u) return null
  const clean = safeStr(u)
  if (!clean) return null
  if (isAbsolute(clean)) return clean
  if (clean.startsWith('//')) return `${window.location.protocol}${clean}`
  if (clean.startsWith('/')) return `${ASSET_BASE}${clean}`
  if (clean.startsWith('storage/')) return `${ASSET_BASE}/${clean}`
  const normalized = clean.replace(/^(\.\/)+/, '')
  return `${ASSET_BASE}/${normalized}`
}

function getImageCandidates(obj) {
  if (!obj || typeof obj !== 'object') return []
  const candidates = []
  const directProps = [
    'image_url','image_path','image','picture','photo','thumbnail','thumb',
    'primary_image_url','featured_image','cover','main_image',
    'imagePath','imageUrl','thumbnail_url','url','path',
    'original_url','full_url','preview_url','src'
  ]
  for (const prop of directProps) {
    const value = safeStr(obj[prop]); if (value) candidates.push(value)
  }

  if (obj.images && Array.isArray(obj.images)) {
    for (const img of obj.images) {
      if (typeof img === 'string') candidates.push(img)
      else if (img && typeof img === 'object') {
        const urls = [
          img.image_url,
          img.url, img.path, img.original_url, img.full_url,
          img.src, img.href,
          img.file_name ? `/storage/${img.file_name}` : null,
          img.image_path ? `/storage/${img.image_path}` : null
        ].filter(Boolean)
        candidates.push(...urls)
      }
    }
  }

  Object.entries(obj).forEach(([_, value]) => {
    if (typeof value === 'string' && looksLikeImagePath(value)) candidates.push(value)
  })
  return candidates
}

function primaryImage(product) {
  const v = selectedVariant.value
  const variantCandidates = v ? getImageCandidates(v) : []
  const productCandidates = getImageCandidates(product)
  const all = [...variantCandidates, ...productCandidates]
  for (const c of all) {
    const resolved = toAbsolute(c)
    if (resolved && resolved !== PLACEHOLDER_IMG) return resolved
  }
  return PLACEHOLDER_IMG
}

function onImgError(e) {
  if (e?.target) {
    e.target.onerror = null
    e.target.src = PLACEHOLDER_IMG
  }
}

function variantLabel(v) {
  const attrs = compactAttrs(v?.attributes || {})
  return [v.sku || 'SKU—', attrs].filter(Boolean).join(' • ')
}
function publicProductHref(p) { return `/products/${p?.slug || p?.id || ''}` }

async function openPreview(productId, initialVariantId = null) {
  previewOpen.value = true
  previewLoading.value = true
  previewError.value = null
  previewProduct.value = null
  variants.value = []
  selectedVariantId.value = null
  try {
    const [p, vres, ires] = await Promise.all([
      getVendorProduct(productId),
      listVendorVariants(productId),
      listVendorProductImages(productId),
    ])

    const imgs = Array.isArray(ires?.data) ? ires.data : (ires || [])
    p.images = imgs
    const primary = imgs.find(x => x.is_primary) || imgs[0]
    if (primary?.image_url) p.image_url = primary.image_url
    else if (primary?.image_path) p.image_path = `/storage/${primary.image_path}`

    previewProduct.value = p
    variants.value = Array.isArray(vres?.data) ? vres.data : (vres || [])

    const hasInitial = variants.value.find(v => String(v.id) === String(initialVariantId))
    selectedVariantId.value = hasInitial ? initialVariantId : (variants.value[0]?.id ?? null)
  } catch (e) {
    previewError.value = e?.response?.data?.message || 'Failed to load product.'
  } finally {
    previewLoading.value = false
  }
}
function closePreview() { previewOpen.value = false }

/* Mount */
onMounted(load)
</script>

<style scoped>
.input-3d { border: 1px solid rgba(0,0,0,.1); border-radius: .5rem; }
.badge-3d { background: rgba(0,0,0,.05); padding: .125rem .5rem; border-radius: .5rem; }
.table-3d th, .table-3d td { white-space: nowrap; }
.link-ghost { color: var(--accent, #2563eb); text-decoration: underline; text-underline-offset: 2px; }

.drawer-overlay { position: fixed; inset: 0; background: rgba(0,0,0,.35); display: grid; place-items: stretch; z-index: 50; }
.drawer { margin-left: auto; width: 380px; max-width: 92vw; height: 100%; background: #fff; box-shadow: -10px 0 30px rgba(0,0,0,.15); display: flex; flex-direction: column; }
.btn-icon { width: 32px; height: 32px; border-radius: .5rem; border: 1px solid rgba(0,0,0,.08); }
.chip { display: inline-block; font-size: 12px; padding: 2px 8px; border-radius: 999px; background: #f3f4f6; }
.chip-ok { background: #e8f5e9; color: #1b5e20; }
.chip-muted { background: #f3f4f6; color: #6b7280; }

.fade-enter-active, .fade-leave-active { transition: opacity .15s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
.card-3d { background: white; border: 1px solid rgba(0,0,0,.08); border-radius: 1rem; }
.btn-3d { background: white; border: 1px solid rgba(0,0,0,.1); border-radius: .5rem; }
</style>
