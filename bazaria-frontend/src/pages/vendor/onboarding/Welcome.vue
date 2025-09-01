<template>
  <section class="max-w-2xl mx-auto">
    <div class="card-3d p-8 text-center">
      <h1 class="text-3xl font-semibold text-neutral-900">Open your Bazaria shop</h1>
      <p class="mt-3 text-neutral-700">
        Sell handmade goods to shoppers worldwide. We’ll guide you through a few quick steps.
      </p>

      <ul class="mt-6 text-left space-y-2 text-neutral-700">
        <li>• Name your shop and add details</li>
        <li>• Set up how you get paid</li>
        <li>• Review & launch</li>
      </ul>

      <button
        @click="start"
        class="mt-8 btn-3d-primary px-6 py-3"
      >
        Get started
      </button>

      <p v-if="alreadyVendor" class="mt-4 text-sm text-amber-700">
        You’re already a vendor. You can manage your shop from the vendor dashboard (coming next).
      </p>
    </div>
  </section>
</template>

<script setup>
import { useRouter } from 'vue-router'
import { storeToRefs } from 'pinia'
import { useAuthStore } from '@/store/auth'
import { useVendorOnboarding } from '@/store/vendorOnboarding'

const router = useRouter()
const auth = useAuthStore()
const onboarding = useVendorOnboarding()
const { step } = storeToRefs(onboarding)

const alreadyVendor = auth.user?.role === 'vendor'

function start() {
  if (alreadyVendor) return
  onboarding.step = 1
  router.push('/sell/shop-name')
}
</script>
