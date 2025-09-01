<!-- src/pages/vendor/settings/ShopPolicies.vue -->
<template>
  <section class="space-y-6">
    <header>
      <h1 class="text-xl font-medium text-stone-900">Policies</h1>
      <p class="text-stone-600 text-sm">These appear on your public shop page.</p>
    </header>

    <form class="card-3d p-5 border rounded-md space-y-5" @submit.prevent="save" novalidate>
      <div>
        <label class="block text-sm text-stone-700 mb-1">Shipping policy</label>
        <textarea
          v-model.trim="shipping_policy"
          rows="6"
          class="w-full rounded border px-3 py-2"
          :class="errShipping ? 'border-red-400 focus:border-red-500' : ''"
          placeholder="Describe processing times, carriers, regions served, and shipping fees."
        ></textarea>
        <div class="mt-1 flex items-center justify-between text-xs">
          <p class="text-stone-500">Max 2 MB</p>
          <p :class="errShipping ? 'text-red-600' : 'text-stone-500'">
            {{ prettySize(bytes(shipping_policy)) }}
          </p>
        </div>
        <p v-if="errShipping" class="text-xs text-red-600 mt-1">{{ errShipping }}</p>
      </div>

      <div>
        <label class="block text-sm text-stone-700 mb-1">Return policy</label>
        <textarea
          v-model.trim="return_policy"
          rows="6"
          class="w-full rounded border px-3 py-2"
          :class="errReturn ? 'border-red-400 focus:border-red-500' : ''"
          placeholder="Explain return windows, condition requirements, and who pays return shipping."
        ></textarea>
        <div class="mt-1 flex items-center justify-between text-xs">
          <p class="text-stone-500">Max 2 MB</p>
          <p :class="errReturn ? 'text-red-600' : 'text-stone-500'">
            {{ prettySize(bytes(return_policy)) }}
          </p>
        </div>
        <p v-if="errReturn" class="text-xs text-red-600 mt-1">{{ errReturn }}</p>
      </div>

      <div class="flex items-center gap-3">
        <button
          type="submit"
          class="px-4 py-2 rounded bg-stone-900 text-white hover:bg-stone-800 disabled:opacity-50"
          :disabled="saving || !!errShipping || !!errReturn"
        >
          {{ saving ? 'Saving…' : 'Save policies' }}
        </button>
        <span v-if="savedTick" class="text-green-700 text-sm">Saved ✓</span>
        <span v-if="error" class="text-red-700 text-sm">{{ error }}</span>
      </div>
    </form>
  </section>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue'
import api from '@/lib/api'

const MAX_BYTES = 2 * 1024 * 1024

const shipping_policy = ref('')
const return_policy   = ref('')

const errShipping = ref('')
const errReturn   = ref('')

const saving    = ref(false)
const savedTick = ref(false)
const error     = ref('')

onMounted(load)

async function load () {
  error.value = ''
  try {
    const { data } = await api.get('/vendor/shop')
    shipping_policy.value = data.shipping_policy || ''
    return_policy.value   = data.return_policy || ''
    validateAll()
  } catch (e) {
    error.value = e?.response?.data?.message || e.message || 'Failed to load policies.'
  }
}

function bytes (s) {
  try { return new Blob([s || '']).size } catch { return (s || '').length * 2 }
}

function prettySize (n) {
  if (n >= 1024 * 1024) return (n / (1024 * 1024)).toFixed(2) + ' MB'
  if (n >= 1024) return (n / 1024).toFixed(0) + ' KB'
  return n + ' B'
}

function validateAll () {
  errShipping.value = bytes(shipping_policy.value) > MAX_BYTES ? 'Shipping policy exceeds 2 MB.' : ''
  errReturn.value   = bytes(return_policy.value)   > MAX_BYTES ? 'Return policy exceeds 2 MB.'   : ''
}

watch([shipping_policy, return_policy], validateAll)

async function save () {
  validateAll()
  if (errShipping.value || errReturn.value) return
  saving.value = true
  savedTick.value = false
  error.value = ''
  try {
    await api.patch('/vendor/shop/policies', {
      shipping_policy: shipping_policy.value || null,
      return_policy:   return_policy.value   || null,
    })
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
