<template>
  <section class="max-w-xl mx-auto">
    <h1 class="text-2xl font-semibold mb-6 text-neutral">Open your shop</h1>

    <div class="bg-white rounded-lg shadow p-6">
      <form class="space-y-4" @submit.prevent="submit">
        <div>
          <label class="block text-sm text-neutral/80 mb-1">Shop name *</label>
          <input v-model="form.shop_name" class="border rounded w-full p-2" required />
        </div>

        <div>
          <label class="block text-sm text-neutral/80 mb-1">Business email *</label>
          <input v-model="form.business_email" type="email" class="border rounded w-full p-2" required />
        </div>

        <div>
          <label class="block text-sm text-neutral/80 mb-1">Business phone *</label>
          <input v-model="form.business_phone" class="border rounded w-full p-2" required />
        </div>

        <div>
          <label class="block text-sm text-neutral/80 mb-1">Business address</label>
          <input v-model="form.business_address" class="border rounded w-full p-2" />
        </div>

        <div>
          <label class="block text-sm text-neutral/80 mb-1">Tax ID</label>
          <input v-model="form.tax_id" class="border rounded w-full p-2" />
        </div>

        <div>
          <label class="block text-sm text-neutral/80 mb-1">Shop description</label>
          <textarea v-model="form.shop_description" class="border rounded w-full p-2" rows="4"></textarea>
        </div>

        <button :disabled="loading" class="w-full p-2 rounded bg-accent text-white hover:bg-[#cf6147] disabled:opacity-60">
          {{ loading ? 'Submitting…' : 'Submit application' }}
        </button>

        <p v-if="error" class="text-sm text-red-600 mt-2">{{ error }}</p>
        <p v-if="success" class="text-sm text-green-700 mt-2">{{ success }}</p>
      </form>
    </div>
  </section>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { applyVendor } from '@/lib/vendor'
import { useAuthStore } from '@/store/auth'

const auth = useAuthStore()
const router = useRouter()

const form = reactive({
  shop_name: '',
  shop_description: '',
  business_email: '',
  business_phone: '',
  business_address: '',
  tax_id: '',
})

const loading = ref(false)
const error = ref(null)
const success = ref(null)

const submit = async () => {
  loading.value = true
  error.value = null
  success.value = null
  try {
    const res = await applyVendor(form)

    if (auth.user) auth.user.role = 'vendor'
    success.value = res?.message || 'Application submitted.'


  } catch (e) {
    error.value =
      e?.response?.data?.message ||
      Object.values(e?.response?.data?.errors || {})?.flat()?.[0] ||
      'Failed to submit application'
  } finally {
    loading.value = false
  }
}
</script>
