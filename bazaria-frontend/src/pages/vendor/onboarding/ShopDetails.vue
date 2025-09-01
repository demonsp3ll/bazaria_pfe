<template>
  <section class="max-w-2xl mx-auto">
    <h1 class="text-2xl font-semibold text-neutral-900 mb-2">Tell us about your shop</h1>
    <p class="text-neutral-700 mb-6">Buyers will see these details on your storefront.</p>

    <form class="card-3d p-6 space-y-5" @submit.prevent="nextStep">
      <div>
        <label class="block text-sm text-neutral-700 mb-1">Shop description</label>
        <textarea
          v-model="form.shop_description"
          rows="4"
          class="border rounded w-full p-2 focus:outline-none focus:ring-2 focus:ring-[--accent] focus:border-transparent"
          placeholder="What do you make? What makes it special?"
        ></textarea>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
          <label class="block text-sm text-neutral-700 mb-1">Business email *</label>
          <input
            v-model="form.business_email"
            type="email"
            class="border rounded w-full p-2 focus:outline-none focus:ring-2 focus:ring-[--accent] focus:border-transparent"
            required
          />
        </div>
        <div>
          <label class="block text-sm text-neutral-700 mb-1">Business phone *</label>
          <input
            v-model="form.business_phone"
            class="border rounded w-full p-2 focus:outline-none focus:ring-2 focus:ring-[--accent] focus:border-transparent"
            required
          />
        </div>
      </div>

      <div>
        <label class="block text-sm text-neutral-700 mb-1">Business address</label>
        <input
          v-model="form.business_address"
          class="border rounded w-full p-2 focus:outline-none focus:ring-2 focus:ring-[--accent] focus:border-transparent"
        />
      </div>

      <div>
        <label class="block text-sm text-neutral-700 mb-1">Tax ID</label>
        <input
          v-model="form.tax_id"
          class="border rounded w-full p-2 focus:outline-none focus:ring-2 focus:ring-[--accent] focus:border-transparent"
        />
      </div>

      <div class="flex justify-between">
        <button type="button" @click="back" class="btn-3d px-4 py-2 text-neutral-900">
          Back
        </button>
        <button type="submit" class="btn-3d-primary px-5 py-2">
          Continue
        </button>
      </div>

      <div
        v-if="created"
        class="mb-4 rounded border border-green-200 bg-green-50 text-green-800 px-4 py-2"
      >
        ✅ Shop created successfully.
      </div>
    </form>
  </section>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useVendorOnboarding } from '@/store/vendorOnboarding'
import { applyVendor } from '@/lib/vendor'
import { useAuthStore } from '@/store/auth'

const router = useRouter()
const ob = useVendorOnboarding()
const auth = useAuthStore()
const created = ref(false)

if (ob.step < 2 || !ob.shop_name) router.replace('/sell/shop-name')

const form = reactive({
  shop_description: ob.shop_description || '',
  business_email: ob.business_email || '',
  business_phone: ob.business_phone || '',
  business_address: ob.business_address || '',
  tax_id: ob.tax_id || '',
})

function back() {
  ob.step = 2
  router.push('/sell/shop-name')
}

function nextStep() {
  if (!form.business_email || !form.business_phone) return
  Object.assign(ob, form)

  applyVendor({
    shop_name: ob.shop_name,
    shop_description: ob.shop_description,
    business_email: ob.business_email,
    business_phone: ob.business_phone,
    business_address: ob.business_address,
    tax_id: ob.tax_id,
  })
    .then(async (res) => {
      ob.vendor_id = res?.vendor?.id || null
      if (auth.fetchUser) {
        await auth.fetchUser()
      } else if (auth.user) {
        auth.user.role = 'vendor'
        auth.user.vendor = res.vendor
      }
      created.value = true
      ob.step = 3
      setTimeout(() => router.push('/sell/payouts'), 900)
      console.log('Shop created successfully:', res.vendor)
    })
    .catch((e) => {
      console.log('Status:', e.response?.status)
      console.log('Full error:', e.response?.data)
      console.log('Validation errors:', e.response?.data?.errors)
      alert(
        e?.response?.data?.message ||
          Object.values(e?.response?.data?.errors || {})?.flat()?.[0] ||
          'Failed to create shop'
      )
    })
}
</script>
