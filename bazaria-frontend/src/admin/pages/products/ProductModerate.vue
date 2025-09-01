<!-- src/components/AdminProductModerate.vue -->
<template>
  <div v-if="modelValue" class="fixed inset-0 z-50">
    <div class="absolute inset-0 bg-black/50" @click="close"></div>

    <div class="absolute inset-0 p-4 md:p-8 grid place-items-center">
      <div class="w-full max-w-5xl bg-white rounded-xl shadow-2xl overflow-hidden">
        <!-- header -->
        <header class="px-6 py-4 border-b flex items-center justify-between">
          <div>
            <h3 class="text-lg font-semibold text-neutral-900">Moderate product</h3>
            <p class="text-sm text-neutral-500" v-if="product">
              #{{ product.id }} · {{ product.name }}
              <span class="text-neutral-400">·</span>
              <span class="capitalize">current: {{ product.status }}</span>
            </p>
          </div>
          <button class="text-2xl px-2 leading-none" @click="close" aria-label="Close">×</button>
        </header>

        <!-- body -->
        <div class="p-6 space-y-6 max-h-[80vh] overflow-y-auto">
          <!-- loading / error -->
          <div v-if="loading" class="text-center text-neutral-600 py-16">
            <div class="inline-flex items-center gap-3">
              <div class="w-6 h-6 border-2 border-neutral-300 border-t-neutral-700 rounded-full animate-spin"></div>
              Loading…
            </div>
          </div>
          <div v-else-if="error" class="p-4 rounded-lg bg-red-50 border border-red-200 text-red-800">
            {{ error }}
          </div>

          <template v-else>
            <!-- quick meta -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div class="p-4 rounded-lg border bg-neutral-50">
                <div class="text-xs text-neutral-500">Vendor</div>
                <div class="font-medium text-neutral-900">
                  {{ vendorName }} <span v-if="product.shop_name" class="text-neutral-500">· {{ product.shop_name }}</span>
                </div>
              </div>
              <div class="p-4 rounded-lg border bg-neutral-50">
                <div class="text-xs text-neutral-500">Created</div>
                <div class="font-medium text-neutral-900">{{ formatDate(product.created_at) }}</div>
              </div>
              <div class="p-4 rounded-lg border bg-neutral-50">
                <div class="text-xs text-neutral-500">Price</div>
                <div class="font-medium text-neutral-900">
                  <span v-if="priceRange.min!=null && priceRange.max!=null && priceRange.min===priceRange.max">
                    {{ money(priceRange.min) }}
                  </span>
                  <span v-else-if="priceRange.min!=null">From {{ money(priceRange.min) }}</span>
                  <span v-else>—</span>
                </div>
              </div>
            </div>

            <!-- images -->
            <div>
              <h4 class="font-semibold text-neutral-900 mb-3">Images</h4>
              <div v-if="images.length" class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 gap-3">
                <a
                  v-for="(im,i) in images"
                  :key="im.id || i"
                  :href="im.url"
                  target="_blank"
                  class="block group"
                  :title="im.is_primary ? 'Primary image' : 'Image'"
                >
                  <div class="aspect-square rounded-lg border overflow-hidden bg-neutral-50">
                    <img :src="im.url" class="w-full h-full object-cover group-hover:scale-105 transition-transform" />
                  </div>
                  <div v-if="im.is_primary" class="text-xs mt-1 text-blue-700">Primary</div>
                </a>
              </div>
              <div v-else class="text-sm text-neutral-500">No images.</div>
            </div>

            <!-- variants -->
            <div>
              <h4 class="font-semibold text-neutral-900 mb-3">Variants</h4>
              <div v-if="variants.length" class="overflow-x-auto border rounded-lg">
                <table class="min-w-full text-sm">
                  <thead class="bg-neutral-50 text-neutral-600">
                    <tr>
                      <th class="text-left px-3 py-2">Name</th>
                      <th class="text-left px-3 py-2">SKU</th>
                      <th class="text-left px-3 py-2">Price</th>
                      <th class="text-left px-3 py-2">Stock</th>
                      <th class="text-left px-3 py-2">Active</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="v in variants" :key="v.id" class="border-t">
                      <td class="px-3 py-2">{{ v.name }}</td>
                      <td class="px-3 py-2"><code class="bg-neutral-100 px-1 py-0.5 rounded">{{ v.sku || '—' }}</code></td>
                      <td class="px-3 py-2">{{ money(v.price) }}</td>
                      <td class="px-3 py-2">{{ v.stock_quantity ?? '—' }}</td>
                      <td class="px-3 py-2">{{ v.is_active ? 'Yes' : 'No' }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <div v-else class="text-sm text-neutral-500">No variants.</div>
            </div>

            <!-- moderation form -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div class="md:col-span-1">
                <label class="block text-sm font-medium text-neutral-700 mb-1">New status</label>
                <select
                  v-model="newStatus"
                  class="w-full rounded-lg border border-neutral-300 px-3 py-2 focus:ring-2 focus:ring-blue-500"
                >
                  <option disabled value="">Select…</option>
                  <option v-for="s in STATUSES" :key="s" :value="s" class="capitalize">
                    {{ s }}
                  </option>
                </select>
                <p class="text-xs text-neutral-500 mt-1">Required. One of: {{ STATUSES.join(', ') }}</p>
              </div>
              <div class="md:col-span-2">
                <label class="block text-sm font-medium text-neutral-700 mb-1">Moderation note (optional)</label>
                <textarea
                  v-model.trim="note"
                  rows="3"
                  maxlength="1000"
                  class="w-full rounded-lg border border-neutral-300 px-3 py-2 focus:ring-2 focus:ring-blue-500"
                  placeholder="Why you’re changing the status (visible to the vendor via notification)."
                ></textarea>
                <div class="flex justify-between text-xs mt-1">
                  <span class="text-neutral-500">Max 1000 chars</span>
                  <span :class="note.length>900?'text-amber-600':'text-neutral-400'">{{ note.length }}/1000</span>
                </div>
              </div>
            </div>

            <div v-if="submitError" class="p-3 rounded-lg bg-red-50 border border-red-200 text-red-700">
              {{ submitError }}
            </div>
          </template>
        </div>

        <!-- footer -->
        <footer class="px-6 py-4 border-t flex items-center justify-end gap-3">
          <button class="btn-3d px-4 py-2" @click="close" :disabled="busy">Cancel</button>
          <button
            class="btn-3d-primary px-5 py-2 disabled:opacity-50 disabled:cursor-not-allowed"
            :disabled="busy || !canSubmit"
            @click="submit"
          >
            <span v-if="busy">Saving…</span>
            <span v-else>Update status</span>
          </button>
        </footer>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import api from '@/lib/api'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  productId:  { type: [Number, String], required: true }
})
const emit = defineEmits(['update:modelValue','moderated'])

const STATUSES = ['draft','pending','active','rejected','suspended']


const loading = ref(false)
const busy = ref(false)
const error = ref('')
const submitError = ref('')

const product = ref(null)
const images  = ref([])
const variants= ref([])

const newStatus = ref('')
const note = ref('')


watch(() => props.modelValue, (open) => { open ? load() : reset() })
watch(() => props.productId, (id) => { if (props.modelValue && id) load() })

function close(){ emit('update:modelValue', false) }

function reset () {
  loading.value = false
  busy.value = false
  error.value = ''
  submitError.value = ''
  product.value = null
  images.value = []
  variants.value = []
  newStatus.value = ''
  note.value = ''
}

async function load () {
  reset()
  if (!props.productId) { error.value = 'No product ID.'; return }
  loading.value = true
  try {

    const { data: p } = await api.get(`/admin/products/${props.productId}`)
    product.value = p
    newStatus.value = (p?.status || '').toLowerCase()


    const [imRes, vRes] = await Promise.allSettled([
      api.get(`/products/${props.productId}/images`),
      api.get(`/products/${props.productId}/variants`),
    ])

    if (imRes.status === 'fulfilled') {
      const arr = imRes.value.data?.data || imRes.value.data || []
      images.value = arr.map(m => ({
        id: m.id,
        url: m.image_url || m.url || (m.image_path ? assetUrl(m.image_path) : ''),
        is_primary: !!(m.is_primary || m.is_cover)
      })).filter(x => x.url)
    }

    if (vRes.status === 'fulfilled') {
      const arr = vRes.value.data?.data || vRes.value.data || []
      variants.value = arr
    }

  } catch (e) {
    error.value = e?.response?.data?.message || 'Failed to load product.'
  } finally {
    loading.value = false
  }
}


function assetUrl (p){ if (!p) return ''; try { return new URL(p, import.meta.env.VITE_ASSETS_BASE || '/').toString() } catch { return p } }
function money (n){ return new Intl.NumberFormat(undefined,{style:'currency',currency:'USD'}).format(Number(n||0)) }
function formatDate (d){ try { return new Date(d).toLocaleString() } catch { return String(d||'') } }

const vendorName = computed(() => {
  const u = product.value?.vendor?.user
  if (!u) return product.value?.vendor_name || 'Vendor'
  return [u.first_name, u.last_name].filter(Boolean).join(' ') || u.email || 'Vendor'
})

const priceRange = computed(() => {
  const nums = (variants.value || []).map(v => Number(v?.price)).filter(Number.isFinite)
  if (nums.length) return { min: Math.min(...nums), max: Math.max(...nums) }
  const p = Number(product.value?.price)
  return Number.isFinite(p) ? { min: p, max: p } : { min: null, max: null }
})

const canSubmit = computed(() =>
  !!product.value?.id &&
  !!newStatus.value &&
  STATUSES.includes(String(newStatus.value))
)

async function submit () {
  if (!canSubmit.value || busy.value) return
  busy.value = true
  submitError.value = ''
  try {
    const payload = { status: newStatus.value }
    if (note.value) payload.note = note.value

    const { data } = await api.patch(`/admin/products/${product.value.id}/moderate`, payload)

    product.value.status = newStatus.value
    emit('moderated', { id: product.value.id, status: newStatus.value, response: data })
    close()
  } catch (e) {
    submitError.value = e?.response?.data?.message || 'Failed to update status.'
  } finally {
    busy.value = false
  }
}
</script>

<style scoped>
.btn-3d { @apply rounded-lg border border-neutral-300 bg-white hover:bg-neutral-50 text-neutral-800; }
.btn-3d-primary { @apply rounded-lg bg-blue-600 text-white hover:bg-blue-700; }
.animate-spin { animation: spin 1s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
</style>
