<template>
  <section class="max-w-xl mx-auto">
    <h1 class="text-2xl font-semibold text-neutral-900 mb-2">Name your shop</h1>
    <p class="text-neutral-700 mb-6">Make it memorable. You can change it later.</p>

    <form class="card-3d p-6 space-y-4" @submit.prevent="nextStep">
      <div>
        <label class="block text-sm text-neutral-700 mb-1">Shop name</label>
        <input
          v-model.trim="name"
          class="border rounded w-full p-2 focus:outline-none focus:ring-2 focus:ring-[--accent] focus:border-transparent"
          placeholder="e.g., Desert Bloom Crafts"
          maxlength="50"
          required
        />
        <p class="text-xs text-neutral-600 mt-1">
          4–50 chars, letters/numbers/spaces only.
        </p>
        <p v-if="error" class="text-sm text-red-600 mt-2">{{ error }}</p>
      </div>

      <div class="flex justify-between">
        <button
          type="button"
          @click="back"
          class="btn-3d px-4 py-2 text-neutral-900"
        >
          Back
        </button>
        <button
          type="submit"
          class="btn-3d-primary px-5 py-2"
        >
          Continue
        </button>
      </div>
    </form>
  </section>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useVendorOnboarding } from '@/store/vendorOnboarding'

const router = useRouter()
const ob = useVendorOnboarding()

if (ob.step < 1) router.replace('/sell')

const name = ref(ob.shop_name || '')
const error = ref(null)

function valid(n) {
  return /^[A-Za-z0-9 ]{4,50}$/.test(n)
}

function back() {
  ob.step = 1
  router.push('/sell')
}

function nextStep() {
  error.value = null
  if (!valid(name.value)) {
    error.value = 'Use 4–50 letters, numbers, and spaces only.'
    return
  }
  ob.shop_name = name.value
  ob.step = 2
  router.push('/sell/shop-details')
}
</script>
