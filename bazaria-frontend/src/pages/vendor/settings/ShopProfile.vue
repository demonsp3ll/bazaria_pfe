<template>
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Loading / error states -->
    <div v-if="!hasLoaded && !error" class="lg:col-span-3 card-3d p-6 border rounded-md text-stone-600">
      Loading shop…
    </div>
    <div v-if="error && !hasLoaded" class="lg:col-span-3 card-3d p-6 border rounded-md text-red-700 bg-red-50/70 border-red-200">
      {{ error }}
    </div>

    <!-- Form -->
    <form
      v-if="hasLoaded"
      class="lg:col-span-2 card-3d p-5 border rounded-md"
      @submit.prevent="save"
      novalidate
    >
      <h2 class="text-lg font-medium text-stone-900 mb-4">Public profile</h2>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="sm:col-span-2">
          <label class="block text-sm text-stone-700 mb-1">Shop name</label>
          <input
            v-model.trim="form.shop_name"
            type="text"
            required
            class="w-full rounded border px-3 py-2"
          />
        </div>

        <div class="sm:col-span-2">
          <label class="block text-sm text-stone-700 mb-1">Description</label>
          <textarea
            v-model.trim="form.shop_description"
            rows="4"
            class="w-full rounded border px-3 py-2"
          ></textarea>
        </div>

        <div>
          <label class="block text-sm text-stone-700 mb-1">Business email</label>
          <input
            v-model.trim="form.business_email"
            type="email"
            class="w-full rounded border px-3 py-2"
            :class="emailInvalid ? 'border-red-400 focus:border-red-500' : ''"
          />
          <p v-if="emailInvalid" class="text-xs text-red-600 mt-1">Please enter a valid email.</p>
        </div>

        <div>
          <label class="block text-sm text-stone-700 mb-1">Business phone</label>
          <input
            v-model.trim="form.business_phone"
            type="text"
            class="w-full rounded border px-3 py-2"
          />
        </div>

        <div class="sm:col-span-2">
          <label class="block text-sm text-stone-700 mb-1">Business address</label>
          <textarea
            v-model.trim="form.business_address"
            rows="2"
            class="w-full rounded border px-3 py-2"
          ></textarea>
        </div>

        <div>
          <label class="block text-sm text-stone-700 mb-1">Tax ID</label>
          <input
            v-model.trim="form.tax_id"
            type="text"
            class="w-full rounded border px-3 py-2"
          />
        </div>

        <div>
          <label class="block text-sm text-stone-700 mb-1">Shop slug</label>
          <input
            :value="shopSlug"
            disabled
            class="w-full rounded border px-3 py-2 bg-stone-50 text-stone-500"
          />
          <p class="text-xs text-stone-500 mt-1">Slug is generated during onboarding.</p>
        </div>
      </div>

      <div class="mt-6 flex items-center gap-3">
        <button
          type="submit"
          :disabled="saving || !isDirty || emailInvalid"
          class="px-4 py-2 rounded bg-stone-900 text-white hover:bg-stone-800 disabled:opacity-50"
        >
          {{ saving ? 'Saving…' : 'Save changes' }}
        </button>
        <span v-if="savedTick" class="text-green-700 text-sm">Saved ✓</span>
        <span v-if="error" class="text-red-700 text-sm">{{ error }}</span>
        <span v-if="!isDirty && !error" class="text-stone-500 text-sm">No changes</span>
      </div>
    </form>

    <!-- Preview / meta -->
    <aside v-if="hasLoaded" class="card-3d p-5 border rounded-md space-y-4">
      <h3 class="text-base font-medium text-stone-900">Public preview</h3>

      <div class="text-sm">
        <div class="text-stone-500">Public URL</div>
        <div class="mt-1 flex items-center gap-2">
          <RouterLink
            v-if="shopSlug"
            :to="{ name: 'public.shop.show', params: { slug: shopSlug } }"
            class="text-stone-900 underline"
            target="_blank"
          >
            /shop/{{ shopSlug }}
          </RouterLink>
          <span v-else class="text-stone-500">—</span>
        </div>
      </div>

      <div class="text-sm">
        <div class="text-stone-500">Approval status</div>
        <div class="mt-1">
          <span
            v-if="status === 'approved'"
            class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200"
          >Approved</span>
          <span
            v-else
            class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200"
          >{{ status || 'pending' }}</span>
        </div>
      </div>
    </aside>
  </div>
</template>

<script setup>
import { reactive, ref, onMounted, computed } from 'vue'
import api from '@/lib/api'

const form = reactive({
  shop_name: '',
  shop_description: '',
  business_email: '',
  business_phone: '',
  business_address: '',
  tax_id: '',
})

const status = ref('')
const shopSlug = ref('')
const saving = ref(false)
const savedTick = ref(false)
const error = ref('')
const hasLoaded = ref(false)


const originalJson = ref('')

const emailInvalid = computed(() => {
  const v = (form.business_email || '').trim()
  if (!v) return false
  return !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)
})

const isDirty = computed(() => {
  const now = JSON.stringify(form)
  return now !== originalJson.value
})

onMounted(load)

async function load () {
  error.value = ''
  hasLoaded.value = false
  try {
    const { data } = await api.get('/vendor/shop')
    console.log('Loaded shop data:', data)
    form.shop_name = data.shop_name || ''
    form.shop_description = data.shop_description || ''
    form.business_email = data.business_email || ''
    form.business_phone = data.business_phone || ''
    form.business_address = data.business_address || ''
    form.tax_id = data.tax_id || ''
    status.value = String(data.status || '').toLowerCase()
    shopSlug.value = data.shop_slug || ''
    originalJson.value = JSON.stringify(form)
    hasLoaded.value = true
  } catch (e) {
    error.value = e?.response?.data?.message || e.message || 'Failed to load shop.'
  }
}

async function save () {
  if (saving.value || !isDirty.value || emailInvalid.value) return
  error.value = ''
  saving.value = true
  savedTick.value = false
  try {
    await api.patch('/vendor/shop', { ...form })
    originalJson.value = JSON.stringify(form)
    savedTick.value = true
    setTimeout(() => (savedTick.value = false), 1500)
  } catch (e) {
    error.value = e?.response?.data?.message || e.message || 'Save failed.'
  } finally {
    saving.value = false
  }
}
</script>

<style scoped>
.card-3d { background: white; }
</style>
