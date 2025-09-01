<template>
  <section class="max-w-6xl mx-auto p-6">
    <!-- Not logged in -->
    <div v-if="!isAuthedShopper" class="card-3d p-6 text-center">
      <h1 class="text-xl font-semibold mb-2">Checkout</h1>
      <p class="text-neutral-600 mb-4">Please sign in to place your order.</p>
      <router-link class="btn-3d-primary px-4 py-2" :to="{ path: '/login', query: { redirect: '/checkout' } }">
        Sign in
      </router-link>
    </div>

    <!-- Success -->
    <div v-else-if="success" class="card-3d p-6 text-center">
      <h1 class="text-xl font-semibold mb-2">Thank you! 🎉</h1>
      <p class="text-neutral-700">
        Your order <span class="font-mono">{{ success.order_number || success.id }}</span> has been placed.
      </p>
      <div class="mt-4 flex gap-2 justify-center">
        <router-link :to="{ name: 'public.shop' }" class="btn-3d px-4 py-2">Continue shopping</router-link>
        <router-link :to="{ path: '/orders' }" class="btn-3d px-4 py-2">View orders</router-link>
      </div>
    </div>

    <!-- Checkout form -->
    <div v-else class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <!-- Form -->
      <form class="lg:col-span-2 card-3d p-4 space-y-4" @submit.prevent="placeOrder">
        <h1 class="text-xl font-semibold">Checkout</h1>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="text-sm text-neutral-700">Full name</label>
            <input v-model.trim="form.full_name" class="w-full rounded border px-3 py-2" required />
          </div>
          <div>
            <label class="text-sm text-neutral-700">Email</label>
            <input v-model.trim="form.email" type="email" class="w-full rounded border px-3 py-2" required />
          </div>
          <div>
            <label class="text-sm text-neutral-700">Phone</label>
            <input v-model.trim="form.phone" class="w-full rounded border px-3 py-2" required />
          </div>
          <div class="sm:col-span-2">
            <label class="text-sm text-neutral-700">Address line 1</label>
            <input v-model.trim="form.address_line1" class="w-full rounded border px-3 py-2" required />
          </div>
          <div class="sm:col-span-2">
            <label class="text-sm text-neutral-700">Address line 2 <span class="text-neutral-400">(optional)</span></label>
            <input v-model.trim="form.address_line2" class="w-full rounded border px-3 py-2" />
          </div>
          <div>
            <label class="text-sm text-neutral-700">City</label>
            <input v-model.trim="form.city" class="w-full rounded border px-3 py-2" required />
          </div>
          <div>
            <label class="text-sm text-neutral-700">Postal code</label>
            <input v-model.trim="form.postal_code" class="w-full rounded border px-3 py-2" required />
          </div>
          <div>
            <label class="text-sm text-neutral-700">Country</label>
            <input v-model.trim="form.country" class="w-full rounded border px-3 py-2" required />
          </div>
          <div>
            <label class="text-sm text-neutral-700">State/Province <span class="text-neutral-400">(optional)</span></label>
            <input v-model.trim="form.state" class="w-full rounded border px-3 py-2" />
          </div>
          <div class="sm:col-span-2">
            <label class="text-sm text-neutral-700">Notes <span class="text-neutral-400">(optional)</span></label>
            <input v-model.trim="form.notes" class="w-full rounded border px-3 py-2" />
          </div>
        </div>

        <div>
          <div class="text-sm font-medium mb-2">Payment</div>
          <div class="text-sm text-neutral-700 mb-2">Card (Stripe)</div>
          <!-- Stripe Payment Element -->
          <div class="mt-3 space-y-2">
            <div id="payment-element" class="rounded border p-3"></div>
          </div>
        </div>

        <div v-if="error" class="text-red-700 bg-red-50 border border-red-200 rounded p-3 text-sm whitespace-pre-line">
          {{ error }}
        </div>

        <button type="submit" class="btn-3d-primary px-4 py-2" :disabled="placing || !items.length">
          <span v-if="placing">Placing order…</span>
          <span v-else>Place order</span>
        </button>
      </form>

      <!-- Summary -->
      <aside class="card-3d p-4 h-max">
        <h2 class="text-lg font-semibold mb-3">Order summary</h2>

        <div v-if="loading" class="text-sm text-neutral-600">Loading cart…</div>
        <div v-else-if="!items.length" class="text-sm text-neutral-700">
          Your cart is empty. <router-link :to="{ name: 'public.shop' }" class="underline">Go shopping</router-link>.
        </div>

        <template v-else>
          <ul class="divide-y">
            <li v-for="ci in items" :key="ci.id" class="py-2 flex items-start justify-between gap-3">
              <div class="min-w-0">
                <div class="text-sm font-medium truncate">
                  {{ ci.product_name || ci.product?.name || `Product #${ci.product_id}` }}
                </div>
                <div class="text-xs text-neutral-500">
                  <span v-if="ci.variant?.name">{{ ci.variant.name }}</span>
                  <span v-else-if="ci.variant_sku">SKU: {{ ci.variant_sku }}</span>
                  <span class="ml-1">× {{ ci.quantity }}</span>
                </div>
              </div>
              <div class="text-sm whitespace-nowrap">{{ money(ci.unitPrice) }}</div>
            </li>
          </ul>

          <div class="h-px bg-neutral-200 my-3"></div>

          <div class="flex justify-between text-sm">
            <span class="text-neutral-600">Subtotal</span>
            <span class="font-medium">{{ money(subtotal) }}</span>
          </div>
          <div class="flex justify-between text-neutral-500 text-sm">
            <span>Shipping</span><span>Calculated at delivery</span>
          </div>
          <div class="flex justify-between text-neutral-500 text-sm">
            <span>Taxes</span><span>Included/at delivery</span>
          </div>
        </template>
      </aside>
    </div>
  </section>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/lib/api'
import { useAuthStore } from '@/store/auth'
import { loadStripe } from '@stripe/stripe-js'

const auth = useAuthStore()
const router = useRouter()

const isAuthedShopper = computed(
  () => Boolean(auth?.token) && ['buyer','vendor'].includes(auth?.user?.role || '')
)

const loading = ref(true)
const items = ref([])
const currency = ref('MAD')
const subtotal = computed(() =>
  items.value.reduce((s, i) => s + (i.unitPrice * i.quantity), 0)
)
const error = ref('')
const placing = ref(false)
const success = ref(null)

const form = ref({
  full_name: '',
  email: '',
  phone: '',
  address_line1: '',
  address_line2: '',
  city: '',
  postal_code: '',
  country: 'Morocco',
  state: '',
  notes: '',
  // stripe only
  payment_method: 'stripe',
})

const stripe = ref(null)
const elements = ref(null)
const paymentElement = ref(null)
const paymentElementMounted = ref(false)
const clientSecret = ref('')

async function ensureStripeLoaded () {
  if (!stripe.value) {
    const pk = import.meta.env.VITE_STRIPE_KEY
    if (!pk) throw new Error('Missing VITE_STRIPE_KEY')
    stripe.value = await loadStripe(pk)
  }
}

function unmountPaymentElement () {
  try { paymentElement.value?.unmount?.() } catch {}
  try { elements.value?.destroy?.() } catch {}
  paymentElement.value = null
  elements.value = null
  paymentElementMounted.value = false
  clientSecret.value = ''
}

async function createIntentForCheckout () {
  if (!items.value.length) return
  const amountMajor = Number(subtotal.value || 0)
  if (!isFinite(amountMajor) || amountMajor <= 0) throw new Error('Cart total is invalid')

  const payload = {
    amount: Number(amountMajor.toFixed(2)),
    currency: (currency.value || 'MAD').toLowerCase(),
    metadata: { source: 'checkout_preview' }
  }

  const { data } = await api.post('/buyer/payments/intent', payload)
  if (!data?.client_secret) throw new Error('No client_secret from payments/intent')
  clientSecret.value = data.client_secret
  return clientSecret.value
}

async function mountPaymentElement () {
  await ensureStripeLoaded()
  if (!clientSecret.value) await createIntentForCheckout()

  if (elements.value) { try { elements.value.destroy() } catch {} ; elements.value = null }

  elements.value = stripe.value.elements({
    clientSecret: clientSecret.value,
    loader: 'auto',
  })
  const el = elements.value.create('payment', {
    paymentMethodOrder: ['card'],
  })
  el.mount('#payment-element')
  paymentElement.value = el
  paymentElementMounted.value = true
}

watch(() => subtotal.value, async () => {
  if (!items.value.length) return
  try {
    await createIntentForCheckout()
    await mountPaymentElement()
  } catch (e) {
    error.value = e?.response?.data?.message || e?.message || 'Failed to refresh Stripe'
  }
})

onMounted(async () => {
  if (!isAuthedShopper.value) return
  await loadCart()
  const u = auth.user || {}
  if (u.first_name || u.last_name) form.value.full_name = [u.first_name, u.last_name].filter(Boolean).join(' ')
  else if (u.name) form.value.full_name = u.name
  if (u.email) form.value.email = u.email
  if (u.phone) form.value.phone = u.phone

  try { await mountPaymentElement() } catch (e) {
    error.value = e?.response?.data?.message || e?.message || 'Failed to initialize Stripe'
  }
})

async function loadCart () {
  loading.value = true; error.value = ''
  try {
    const { data } = await api.get('/buyer/cart')
    const payload = data?.items ? data : (data?.cart ? data.cart : (Array.isArray(data) ? { items: data } : {}))
    currency.value = payload?.currency || data?.currency || 'MAD'
    const rawItems = Array.isArray(payload?.items) ? payload.items : []
    items.value = rawItems.map(normalizeItem)
  } catch (e) {
    error.value = e?.response?.data?.message || e.message || 'Failed to load cart'
  } finally {
    loading.value = false
  }
}

function normalizeItem (i) {
  const unit = Number.parseFloat(i.unit_price ?? i.price ?? i.unitPrice ?? 0) || 0
  return {
    id: i.id,
    product_id: i.product_id ?? i.productId,
    variant_id: i.variant_id ?? i.variantId ?? null,
    quantity: Number(i.quantity || 1),
    unitPrice: unit,
  }
}

function money(n) {
  return new Intl.NumberFormat(undefined, { style: 'currency', currency: currency.value || 'MAD' })
    .format(Number(n || 0))
}

function buildAddressFromForm () {
  return {
    full_name: form.value.full_name,
    phone: form.value.phone,
    address_line1: form.value.address_line1,
    address_line2: form.value.address_line2 || null,
    city: form.value.city,
    postal_code: form.value.postal_code,
    country: form.value.country,
    state: form.value.state || null,
    notes: form.value.notes || null,
  }
}

function goToOrdersIndex () {
  if (router.hasRoute?.('buyer.orders')) return router.push({ name: 'buyer.orders' })
  if (router.hasRoute?.('orders'))       return router.push({ name: 'orders' })
  return router.push('/orders')
}
async function goToOrder (id) {
  const idStr = String(id)
  const names = ['buyer.orders.show', 'buyer.order.show', 'orders.show', 'order.show']
  for (const n of names) if (router.hasRoute?.(n)) return router.push({ name: n, params: { id: idStr } })
  try { return await router.push(`/orders/${encodeURIComponent(idStr)}`) } catch { return goToOrdersIndex() }
}

async function placeOrder () {
  if (placing.value || !items.value.length) return
  placing.value = true
  error.value = ''

  try {
    if (!paymentElementMounted.value) await mountPaymentElement()
    if (!clientSecret.value) { await createIntentForCheckout(); await mountPaymentElement() }

    const { error: stripeErr, paymentIntent } = await stripe.value.confirmPayment({
      elements: elements.value,
      redirect: 'if_required',
    })
    if (stripeErr) throw new Error(stripeErr.message || 'Payment confirmation failed')

    const status = paymentIntent?.status || ''
    const ok = (status === 'succeeded')
    if (!ok) throw new Error(`Payment not completed (status: ${status || 'unknown'})`)

    const payload = {
      payment_method: 'stripe',
      stripe_payment_intent: paymentIntent.id,
      billing_address: buildAddressFromForm(),
      shipping_address: buildAddressFromForm(),
      items: items.value
        .map(i => ({
          variant_id: i.variant_id,
          quantity: Number(i.quantity || 1),
          product_id: i.product_id
        }))
        .filter(r => r.variant_id)
    }
    if (!payload.items.length) throw new Error('No valid items to order.')

    const { data } = await api.post('/buyer/orders', payload)

    try { await api.delete('/buyer/cart/clear') } catch {}
    const oid = data?.order?.id
    if (oid) await goToOrder(oid); else await goToOrdersIndex()
  } catch (e) {
    const msg = e?.response?.data?.message || e?.message || 'Failed to place order'
    error.value = typeof msg === 'string' ? msg : JSON.stringify(msg, null, 2)
  } finally {
    placing.value = false
  }
}
</script>
