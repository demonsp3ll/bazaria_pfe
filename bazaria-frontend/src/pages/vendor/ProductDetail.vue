<template>
  <section class="max-w-6xl mx-auto p-6">
    <!-- header -->
    <div class="flex items-center justify-between mb-4">
      <div>
        <div class="text-sm text-neutral-500 mb-1">
          <router-link class="hover:underline" :to="{ name: 'vendor.products' }">Products</router-link>
          <span class="mx-1">/</span>
          <span>{{ product?.name || 'Loading…' }}</span>
          <span v-if="product?.id" class="ml-2 text-neutral-400">#{{ product.id }}</span>
        </div>
        <h1 class="text-2xl font-semibold text-neutral-900 flex items-center gap-3">
          {{ product?.name || 'Product' }}
          <span v-if="product" :class="statusPillClass(product.status)" class="inline-flex items-center gap-2 rounded-full px-2 py-0.5 text-xs">
            <span class="h-1.5 w-1.5 rounded-full" :class="statusDotClass(product.status)"></span>
            {{ product.status }}
          </span>
        </h1>
        <div v-if="product?.tags?.length" class="mt-1 -ml-0.5 flex flex-wrap gap-1.5">
  <span
    v-for="t in product.tags"
    :key="t.id || t.slug"
    class="inline-flex items-center gap-1 rounded-full bg-neutral-100 text-neutral-700 px-2 py-0.5 text-xs"
    :title="t.slug"
  >
    #{{ t.name || t.slug }}
  </span>
</div>
      </div>
      <div class="flex items-center gap-2">
        <button @click="onPublish" class="btn-3d-primary px-3 py-2 relative" :disabled="busy || !product || product.status === 'active'">
          <span v-if="publishing" class="absolute inset-0 flex items-center justify-center">
            <div class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
          </span>
          <span :class="{ 'opacity-0': publishing }">Publish</span>
        </button>
        <button @click="onToggleStatus" class="btn-3d px-3 py-2" :disabled="busy || !product">
          {{ product?.status === 'active' ? 'Deactivate' : 'Activate' }}
        </button>
        <button v-if="product && !product.deleted_at" @click="onDelete" class="btn-3d px-3 py-2 text-red-700" :disabled="busy">Delete</button>
        <button v-else-if="product && product.deleted_at" @click="onRestore" class="btn-3d px-3 py-2" :disabled="busy">Restore</button>
        <router-link :to="{ name: 'vendor.products' }" class="btn-3d px-3 py-2">Back</router-link>
      </div>
    </div>

    <!-- Error notification -->
    <div v-if="error" class="mb-4 p-4 rounded-lg border border-red-200 bg-red-50 text-red-700 flex items-start gap-3">
      <div class="w-5 h-5 rounded-full bg-red-100 flex items-center justify-center mt-0.5">!</div>
      <div>
        <div class="font-medium">Error</div>
        <div class="text-sm">{{ error }}</div>
      </div>
      <button @click="error = ''" class="ml-auto text-red-400 hover:text-red-600">×</button>
    </div>

    <!-- Success notification -->
    <div v-if="successMessage" class="mb-4 p-4 rounded-lg border border-green-200 bg-green-50 text-green-700 flex items-start gap-3">
      <div class="w-5 h-5 rounded-full bg-green-100 flex items-center justify-center mt-0.5">✓</div>
      <div class="text-sm">{{ successMessage }}</div>
      <button @click="successMessage = ''" class="ml-auto text-green-400 hover:text-green-600">×</button>
    </div>

    <!-- KPIs -->
    <div v-if="product" class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-4">
      <div class="card-3d p-3">
        <div class="text-xs text-neutral-500">Variants</div>
        <div class="text-lg font-semibold">{{ product.variants?.length || 0 }}</div>
      </div>
      <div class="card-3d p-3">
        <div class="text-xs text-neutral-500">Total stock</div>
        <div class="text-lg font-semibold">{{ totalStock }}</div>
      </div>
      <div class="card-3d p-3">
        <div class="text-xs text-neutral-500">Updated</div>
        <div class="text-lg font-semibold">{{ formatDate(product.updated_at) }}</div>
      </div>
      <div class="card-3d p-3">
        <div class="text-xs text-neutral-500">Slug</div>
        <div class="text-sm font-mono break-all">{{ product.slug }}</div>
      </div>
    </div>

    <div v-if="product && product.deleted_at" class="mb-4 p-3 rounded border border-yellow-200 bg-yellow-50 text-yellow-800">
      This product is archived (soft-deleted). You can restore it to make changes.
    </div>

    <div v-if="loading" class="py-16 text-center text-neutral-600">
      <div class="inline-flex items-center gap-3">
        <div class="w-6 h-6 border-2 border-neutral-300 border-t-neutral-600 rounded-full animate-spin"></div>
        Loading…
      </div>
    </div>

    <template v-else-if="product">
      <div class="flex items-center gap-2 mb-3">
        <button @click="activeTab = 'details'" :class="tabBtnClass('details')">Details</button>
        <button @click="activeTab = 'images'" :class="tabBtnClass('images')">
          Images
          <span v-if="product.images?.length" class="ml-1 text-xs bg-neutral-200 rounded-full px-1.5 py-0.5">
            {{ product.images.length }}
          </span>
        </button>
        <button @click="activeTab = 'variants'" :class="tabBtnClass('variants')">
          Variants
          <span v-if="product.variants?.length" class="ml-1 text-xs bg-neutral-200 rounded-full px-1.5 py-0.5">
            {{ product.variants.length }}
          </span>
        </button>
        <button @click="activeTab = 'insights'" :class="tabBtnClass('insights')">Insights</button>
        <div class="ml-auto flex items-center gap-2">
          <div class="text-sm text-amber-600" v-if="isDirty">● Unsaved changes</div>
          <button @click="onSave" class="btn-3d-primary px-3 py-2 relative" :disabled="busy || !isDirty">
            <span v-if="saving" class="absolute inset-0 flex items-center justify-center">
              <div class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
            </span>
            <span :class="{ 'opacity-0': saving }">Save</span>
          </button>
        </div>
      </div>

      <!-- Details -->
      <div v-show="activeTab === 'details'" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="card-3d p-4">
          <div class="mb-3">
            <label class="block text-sm text-neutral-700 mb-1">
              Name <span class="text-red-500">*</span>
            </label>
            <input
              v-model.trim="form.name"
              class="w-full rounded border px-3 py-2 transition-colors"
              :class="fieldError('name') ? 'border-red-300 focus:border-red-500' : 'border-neutral-300 focus:border-blue-500'"
              placeholder="Product name"
              maxlength="255"
            />
            <p v-if="fieldError('name')" class="mt-1 text-sm text-red-600">{{ fieldError('name') }}</p>
          </div>

          <div class="mb-3">
            <label class="block text-sm text-neutral-700 mb-1">Short description</label>
            <input
              v-model.trim="form.short_description"
              class="w-full rounded border border-neutral-300 px-3 py-2 focus:border-blue-500 transition-colors"
              placeholder="A short blurb"
              maxlength="500"
            />
            <div class="mt-1 text-xs text-neutral-500">
              {{ form.short_description?.length || 0 }}/500 characters
            </div>
          </div>
          <!-- Read-only tags in Details -->
<div class="pt-3 border-t">
  <label class="block text-sm text-neutral-700 mb-1">Tags</label>
  <div v-if="product?.tags?.length" class="flex flex-wrap gap-1.5">
    <span
      v-for="t in product.tags"
      :key="t.id || t.slug"
      class="inline-flex items-center gap-1 rounded-full bg-neutral-100 text-neutral-700 px-2 py-0.5 text-xs"
      :title="t.slug"
    >
      #{{ t.name || t.slug }}
    </span>
  </div>
  <div v-else class="text-xs text-neutral-500">No tags</div>
</div>

          <div class="mb-3">
            <label class="block text-sm text-neutral-700 mb-1">Description</label>
            <textarea
              v-model="form.description"
              rows="6"
              class="w-full rounded border border-neutral-300 px-3 py-2 focus:border-blue-500 transition-colors"
              placeholder="Full description"
              maxlength="2000"
            ></textarea>
            <div class="mt-1 text-xs text-neutral-500">
              {{ form.description?.length || 0 }}/2000 characters
            </div>
          </div>
        </div>

        <div class="card-3d p-4">
          <div class="mb-3">
            <label class="block text-sm text-neutral-700 mb-1">Category</label>
            <div class="flex gap-2">
              <input
                :value="product?.category?.name || '—'"
                disabled
                class="flex-1 rounded border px-3 py-2 bg-neutral-50 text-neutral-600"
              />
              <button
                @click="showCategoryModal = true"
                class="btn-3d px-3 py-2 text-sm"
                :disabled="busy"
              >
                Change
              </button>
            </div>
          </div>

          <div class="mb-3">
            <label class="block text-sm text-neutral-700 mb-1">Slug</label>
            <input
              :value="product?.slug"
              disabled
              class="w-full rounded border px-3 py-2 bg-neutral-50 text-neutral-600 font-mono"
            />
            <div class="mt-1 text-xs text-neutral-500">
              Slug is auto-generated from the name.
            </div>
          </div>

          <div class="space-y-3">
            <div>
              <label class="block text-sm text-neutral-700 mb-1">SEO Title</label>
              <input
                v-model.trim="form.seo_title"
                class="w-full rounded border border-neutral-300 px-3 py-2 text-sm"
                placeholder="SEO optimized title"
                maxlength="60"
              />
              <div class="mt-1 text-xs text-neutral-500">{{ form.seo_title?.length || 0 }}/60 characters</div>
            </div>

            <div>
              <label class="block text-sm text-neutral-700 mb-1">Meta Description</label>
              <textarea
                v-model="form.meta_description"
                rows="3"
                class="w-full rounded border border-neutral-300 px-3 py-2 text-sm"
                placeholder="SEO meta description"
                maxlength="160"
              ></textarea>
              <div class="mt-1 text-xs text-neutral-500">{{ form.meta_description?.length || 0 }}/160 characters</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Images -->
      <div v-show="activeTab === 'images'" class="space-y-4">
        <div class="card-3d p-4">
          <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-medium">Product Images</h3>
            <button @click="triggerImageUpload" class="btn-3d-primary px-3 py-2" :disabled="uploading">
              <span v-if="uploading">Uploading...</span>
              <span v-else>Add Images</span>
            </button>
          </div>

          <input
            ref="imageInput"
            type="file"
            multiple
            accept="image/*"
            @change="handleImageUpload"
            class="hidden"
          />

          <div v-if="product.images?.length" class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div
              v-for="(image, index) in product.images"
              :key="image.id || index"
              class="relative group aspect-square border rounded-lg overflow-hidden bg-neutral-50"
            >
              <img
                :src="image.url"
                :alt="image.alt || 'Product image'"
                class="w-full h-full object-cover"
              />
              <div class="absolute inset-0 bg-black/50 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center gap-2">
                <button
                  @click="setCoverImage(image)"
                  class="btn-3d px-2 py-1 text-xs"
                  :class="image.is_primary ? 'bg-blue-500 text-white' : ''"
                >
                  {{ image.is_primary ? 'Cover' : 'Set Cover' }}
                </button>
                <button @click="removeImage(image)" class="btn-3d px-2 py-1 text-xs text-red-700">Delete</button>
              </div>
              <div v-if="image.is_primary" class="absolute top-2 left-2 bg-blue-500 text-white px-2 py-1 text-xs rounded">
                Cover
              </div>
            </div>
          </div>

          <div v-else class="text-center py-12 text-neutral-500">
            <div class="text-4xl mb-2">📷</div>
            <div>No images uploaded yet</div>
            <button @click="triggerImageUpload" class="btn-3d-primary px-4 py-2 mt-3">Upload Images</button>
          </div>
        </div>
      </div>

      <!-- Variants -->
      <div v-show="activeTab === 'variants'" class="space-y-4">
        <div class="card-3d p-4 space-y-3">
          <div class="text-sm font-medium">Bulk add variants</div>
          <div class="text-xs text-neutral-600">Pick axes & values from category template.</div>

          <div class="flex flex-wrap gap-2" v-if="Object.keys(variantAxes).length">
            <button
              v-for="ax in Object.keys(variantAxes)"
              :key="ax"
              @click="toggleAxis(ax)"
              :class="[
                'px-2 py-1 rounded text-xs btn-3d',
                selectedAxes.includes(ax) ? 'ring-1 ring-black/10 bg-blue-50' : 'opacity-70'
              ]"
            >
              {{ labelize(ax) }}
            </button>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-3" v-if="selectedAxes.length">
            <div v-for="ax in selectedAxes" :key="ax">
              <div class="text-sm mb-1">{{ labelize(ax) }}</div>
              <div class="flex flex-wrap gap-2">
                <label
                  v-for="opt in variantAxes[ax].options"
                  :key="opt"
                  class="inline-flex items-center gap-2 text-xs border rounded px-2 py-1 cursor-pointer hover:bg-neutral-50"
                >
                  <input type="checkbox" :value="opt" v-model="axisValues[ax]" />
                  {{ opt }}
                </label>
              </div>
            </div>
          </div>

          <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-2">
            <div>
              <label class="block text-sm text-neutral-700 mb-1">
                Base price <span class="text-red-500">*</span>
              </label>
              <input
                v-model.number="basePrice"
                type="number"
                min="0"
                step="0.01"
                class="w-full rounded border px-3 py-2"
              />
            </div>
            <div>
              <label class="block text-sm text-neutral-700 mb-1">
                Base stock <span class="text-red-500">*</span>
              </label>
              <input
                v-model.number="baseStock"
                type="number"
                min="0"
                step="1"
                class="w-full rounded border px-3 py-2"
              />
            </div>
            <div class="md:col-span-2">
              <label class="block text-sm text-neutral-700 mb-1">SKU prefix (optional)</label>
              <input
                v-model.trim="skuPrefix"
                class="w-full rounded border px-3 py-2"
                placeholder="e.g., XPS13"
              />
            </div>
          </div>

          <div class="flex items-center gap-2">
            <button @click="bulkCreate" class="btn-3d px-3 py-2" :disabled="!canBulk || creatingVariants">
              <span v-if="creatingVariants">Creating...</span>
              <span v-else>Create</span>
            </button>
            <span class="text-xs text-neutral-600" v-if="combos.length">
              Will create {{ combos.length }} variants
            </span>
          </div>
          <div class="text-xs text-red-600" v-if="vError">{{ vError }}</div>
        </div>

        <div class="card-3d p-0 overflow-x-auto">
          <table class="w-full text-sm table-3d">
            <thead class="bg-neutral-50 text-neutral-700">
              <tr class="text-left">
                <th class="px-4 py-3">Name</th>
                <th class="px-4 py-3">SKU</th>
                <th class="px-4 py-3">Price</th>
                <th class="px-4 py-3">Stock</th>
                <th class="px-4 py-3">Active</th>
                <th class="px-4 py-3 text-right">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="v in product.variants || []" :key="v.id" class="border-t hover:bg-neutral-50">
                <td class="px-4 py-3 font-medium">{{ v.name }}</td>
                <td class="px-4 py-3 font-mono text-xs">{{ v.sku || '—' }}</td>
                <td class="px-4 py-3">MAD{{ v.price }}</td>
                <td class="px-4 py-3">
                  <span :class="v.stock_quantity <= 0 ? 'text-red-600' : v.stock_quantity < 10 ? 'text-amber-600' : 'text-green-600'">
                    {{ v.stock_quantity }}
                  </span>
                </td>
                <td class="px-4 py-3">
                  <span :class="v.is_active ? 'text-green-600' : 'text-neutral-500'">
                    {{ v.is_active ? 'Yes' : 'No' }}
                  </span>
                </td>
                <td class="px-4 py-3 text-right space-x-1">
                  <button @click="editVariant(v)" class="btn-3d px-2 py-1 text-xs">Edit</button>
                  <button
                    @click="toggleVariant(v)"
                    class="btn-3d px-2 py-1 text-xs"
                    :class="v.is_active ? 'text-amber-700' : 'text-green-700'"
                  >
                    {{ v.is_active ? 'Deactivate' : 'Activate' }}
                  </button>
                  <button @click="removeVariant(v)" class="btn-3d px-2 py-1 text-xs text-red-700">Delete</button>
                </td>
              </tr>
              <tr v-if="!product.variants?.length" class="border-t">
                <td colspan="6" class="px-4 py-8 text-center text-neutral-500">
                  No variants created yet. Use the bulk creator above to get started.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Insights -->
      <div v-show="activeTab === 'insights'" class="space-y-4">
        <div v-if="insightsLoading" class="text-sm text-neutral-500">Loading insights…</div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div class="card-3d p-4">
            <div class="text-sm text-neutral-600 mb-1">Views (30 days)</div>
            <div class="text-2xl font-bold text-blue-600">{{ insights.views || '—' }}</div>
          </div>
          <div class="card-3d p-4">
            <div class="text-sm text-neutral-600 mb-1">Orders (30 days)</div>
            <div class="text-2xl font-bold text-green-600">{{ insights.orders || '—' }}</div>
          </div>
          <div class="card-3d p-4">
            <div class="text-sm text-neutral-600 mb-1">Revenue (30 days)</div>
            <div class="text-2xl font-bold text-purple-600">MAD{{ insights.revenue || '0.00' }}</div>
          </div>
        </div>
      </div>

      <!-- Toast notifications -->
      <div v-if="notice" class="fixed bottom-4 right-4 card-3d px-4 py-3 text-sm bg-white shadow-lg z-50">
        {{ notice }}
      </div>

      <!-- Category Modal (placeholder) -->
      <div v-if="showCategoryModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50" @click="showCategoryModal = false">
        <div class="card-3d p-6 max-w-md w-full mx-4" @click.stop>
          <h3 class="text-lg font-medium mb-4">Change Category</h3>
          <div class="text-sm text-neutral-600 mb-4">Category selection UI would go here</div>
          <div class="flex justify-end gap-2">
            <button @click="showCategoryModal = false" class="btn-3d px-3 py-2">Cancel</button>
            <button class="btn-3d-primary px-3 py-2">Save</button>
          </div>
        </div>
      </div>
    </template>
  </section>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue'
import { useRoute, useRouter, onBeforeRouteLeave } from 'vue-router'
import { useProductStore } from '@/store/product'
import api from '@/lib/api'

const route = useRoute()
const router = useRouter()
const store = useProductStore()

const product = ref(null)
const original = ref(null)
const form = reactive({
  name: '',
  short_description: '',
  description: '',
  seo_title: '',
  meta_description: ''
})

const loading = ref(true)
const busy = ref(false)
const saving = ref(false)
const publishing = ref(false)
const uploading = ref(false)
const creatingVariants = ref(false)
const error = ref('')
const successMessage = ref('')
const notice = ref('')
const activeTab = ref('details')
const validation = ref({})


const showCategoryModal = ref(false)
const imageInput = ref(null)
const insights = reactive({ views: null, orders: null, revenue: '0.00', days: 30 })
const insightsLoading = ref(false)

const id = computed(() => route.params.id)


const variantAxes = reactive({})
const selectedAxes = ref([])
const axisValues = reactive({})
const basePrice = ref(null)
const baseStock = ref(null)
const skuPrefix = ref('')
const vError = ref('')

onMounted(load)
watch(id, load)

async function load() {
  loading.value = true
  error.value = ''
  validation.value = {}
  try {
    const data = await store.getOne(id.value)
    product.value = normalizeProduct(data)
    original.value = snapshot(product.value)
    hydrateForm(product.value)


    if (!product.value.images || product.value.images.length === 0) {
      await loadImages(product.value.id)
    }

    await loadTemplateAxes(product.value?.category_id)
    await loadInsights(30)
  } catch (e) {
    error.value = e?.response?.data?.message || e.message || 'Failed to load product'
  } finally {
    loading.value = false
  }
}


function normalizeProduct(p) {
  const out = { ...p }
  if (Array.isArray(out.images)) {
    out.images = out.images.map(m => ({
      id: m.id,
      url: m.url || m.image_url || (m.image_path ? `/storage/${m.image_path}` : ''),
      is_primary: !!(m.is_primary || m.is_cover)
    }))
  }
  return out
}

async function loadImages(productId) {
  try {
    const { data } = await api.get(`/vendor/products/${productId}/images`)
    const list = data?.images || data || []
    product.value.images = list.map(m => ({
      id: m.id,
      url: m.url || m.image_url || (m.image_path ? `/storage/${m.image_path}` : ''),
      is_primary: !!(m.is_primary || m.is_cover)
    }))
  } catch {/* ignore */}
}

async function loadTemplateAxes(categoryId) {
  Object.keys(variantAxes).forEach(k => delete variantAxes[k])
  Object.keys(axisValues).forEach(k => delete axisValues[k])
  selectedAxes.value = []
  if (!categoryId) return
  try {
    const { data } = await api.get(`/categories/${categoryId}/specification-template`)
    const axes = data?.variant_axes || {}
    for (const [k, cfg] of Object.entries(axes)) {
      variantAxes[k] = {
        type: cfg.type || 'select',
        options: Array.isArray(cfg.options) ? cfg.options : [],
        code_map: cfg.code_map || {}
      }
      axisValues[k] = []
    }
  } catch (e) { /* ignore */ }
}

function hydrateForm(p) {
  form.name = p?.name ?? ''
  form.short_description = p?.short_description ?? ''
  form.description = p?.description ?? ''
  form.seo_title = p?.seo_title ?? ''
  form.meta_description = p?.meta_description ?? ''
}

function snapshot(p) {
  return {
    name: p?.name ?? '',
    short_description: p?.short_description ?? '',
    description: p?.description ?? '',
    seo_title: p?.seo_title ?? '',
    meta_description: p?.meta_description ?? '',
    status: p?.status,
    deleted_at: p?.deleted_at ?? null
  }
}

const isDirty = computed(() => {
  if (!product.value) return false
  const s = original.value
  return form.name !== s.name ||
         form.short_description !== s.short_description ||
         form.description !== s.description ||
         form.seo_title !== s.seo_title ||
         form.meta_description !== s.meta_description
})

onBeforeRouteLeave((to, from, next) => {
  if (isDirty.value && !confirm('You have unsaved changes. Leave anyway?'))
    return next(false)
  next()
})

const totalStock = computed(() => {
  if (!product.value) return 0
  if (typeof product.value.total_stock === 'number') return product.value.total_stock
  return (product.value.variants || []).reduce((s, v) => s + (Number(v.stock_quantity) || 0), 0)
})

function statusPillClass(s) {
  switch (s) {
    case 'active': return 'bg-green-100 text-green-700'
    case 'inactive': return 'bg-yellow-100 text-yellow-700'
    case 'out_of_stock': return 'bg-neutral-100 text-neutral-700'
    default: return 'bg-neutral-100 text-neutral-700'
  }
}

function statusDotClass(s) {
  return {
    'bg-green-500': s === 'active',
    'bg-yellow-500': s === 'inactive',
    'bg-neutral-400': s !== 'active' && s !== 'inactive'
  }
}

function tabBtnClass(key) {
  return [
    'px-3 py-1.5 rounded btn-3d transition-all',
    activeTab.value === key ? 'ring-1 ring-black/10 bg-blue-50' : 'opacity-80 hover:opacity-100'
  ]
}

function formatDate(d) {
  return d ? new Date(d).toLocaleString() : '—'
}

function fieldError(k) {
  return validation.value?.[k]?.[0]
}

function showSuccess(message) {
  successMessage.value = message
  setTimeout(() => successMessage.value = '', 3000)
}

function showNotice(message) {
  notice.value = message
  setTimeout(() => notice.value = '', 2000)
}

async function onSave() {
  if (!product.value) return

  validation.value = {}
  if (!form.name?.trim()) {
    validation.value = { name: ['Name is required'] }
    return
  }

  saving.value = true
  try {
    const payload = {
      name: form.name,
      short_description: form.short_description || null,
      description: form.description || null,
      seo_title: form.seo_title || null,
      meta_description: form.meta_description || null
    }

    const { data } = await api.put(`/vendor/products/${product.value.id}`, payload)

    const updated = data?.product || data
    product.value = normalizeProduct({ ...product.value, ...updated })
    original.value = snapshot(product.value)
    hydrateForm(product.value)
    showSuccess('Product saved successfully')
  } catch (e) {
    if (e?.response?.status === 422) {
      validation.value = e.response.data.errors || {}
    } else {
      error.value = 'Save failed: ' + (e?.response?.data?.message || e.message)
    }
  } finally {
    saving.value = false
  }
}

async function onToggleStatus() {
  if (!product.value) return
  const next = product.value.status === 'active' ? 'inactive' : 'active'

  try {
    busy.value = true
    await store.updateStatus(product.value.id, next)
    product.value.status = next
    showSuccess(`Status changed to ${next}`)
  } catch (e) {
    error.value = 'Status update failed: ' + (e?.response?.data?.message || e.message)
  } finally {
    busy.value = false
  }
}

async function onPublish() {
  if (!product.value) return

  try {
    publishing.value = true
    const updated = await store.publish(product.value.id)
    product.value = normalizeProduct(updated?.product || updated)
    original.value = snapshot(product.value)
    showSuccess('Product published successfully')
  } catch (e) {
    error.value = 'Publish failed: ' + (e?.response?.data?.message || e.message)
  } finally {
    publishing.value = false
  }
}

async function onDelete() {
  if (!product.value) return
  if (!confirm('Archive (soft-delete) this product? This action can be undone.')) return

  try {
    busy.value = true
    await api.delete(`/vendor/products/${product.value.id}`)
    router.push({ name: 'vendor.products' })
  } catch (e) {
    error.value = 'Delete failed: ' + (e?.response?.data?.message || e.message)
  } finally {
    busy.value = false
  }
}

async function onRestore() {
  if (!product.value) return

  try {
    busy.value = true
    await api.patch(`/vendor/products/${product.value.id}/restore`)
    product.value.deleted_at = null
    showSuccess('Product restored successfully')
  } catch (e) {
    error.value = 'Restore failed: ' + (e?.response?.data?.message || e.message)
  } finally {
    busy.value = false
  }
}


function triggerImageUpload() {
  imageInput.value?.click()
}

async function handleImageUpload(event) {
  const files = Array.from(event.target.files || [])
  if (!files.length) return

  const maxSize = 5 * 1024 * 1024
  const validTypes = ['image/jpeg', 'image/png', 'image/webp']

  for (const file of files) {
    if (file.size > maxSize) { error.value = `File ${file.name} is too large. Maximum size is 5MB.`; return }
    if (!validTypes.includes(file.type)) { error.value = `File ${file.name} has invalid type. Only JPEG, PNG, and WebP are allowed.`; return }
  }

  uploading.value = true
  try {
    for (const file of files) {
      const formData = new FormData()
      formData.append('image', file)
      const { data } = await api.post(`/vendor/products/${product.value.id}/images`, formData, {
        headers: { 'Content-Type': 'multipart/form-data' }
      })
      const media = data.media || data.image || data
      const normalized = {
        id: media.id,
        url: media.image_url || media.url || (media.image_path ? `/storage/${media.image_path}` : ''),
        is_primary: !!(media.is_primary || media.is_cover)
      }
      product.value.images = [...(product.value.images || []), normalized]
    }

    showSuccess(`${files.length} image(s) uploaded successfully`)
  } catch (e) {
    error.value = 'Image upload failed: ' + (e?.response?.data?.message || e.message)
  } finally {
    uploading.value = false
    event.target.value = ''
  }
}

async function setCoverImage(image) {
  try {
    await api.put(`/vendor/products/${product.value.id}/images/${image.id}`, { is_primary: true })
    if (product.value.images) {
      product.value.images.forEach(img => { img.is_primary = img.id === image.id })
    }
    showNotice('Cover image updated')
  } catch (e) {
    error.value = 'Cover image update failed: ' + (e?.response?.data?.message || e.message)
  }
}

async function removeImage(image) {
  if (!confirm('Delete this image? This action cannot be undone.')) return

  try {
    await api.delete(`/vendor/products/${product.value.id}/images/${image.id}`)
    product.value.images = (product.value.images || []).filter(img => img.id !== image.id)
    showNotice('Image deleted')
  } catch (e) {
    error.value = 'Image delete failed: ' + (e?.response?.data?.message || e.message)
  }
}


function labelize(k) {
  return k.split('_').map(w => w[0]?.toUpperCase() + w.slice(1)).join(' ')
}

function toggleAxis(ax) {
  const i = selectedAxes.value.indexOf(ax)
  if (i >= 0) selectedAxes.value.splice(i, 1)
  else selectedAxes.value.push(ax)
}

const combos = computed(() => {
  if (!selectedAxes.value.length) return []
  const lists = []

  for (const ax of selectedAxes.value) {
    const vals = (axisValues[ax] || []).filter(Boolean)
    if (!vals.length) return []
    lists.push(vals.map(v => ({ [ax]: v })))
  }

  return lists.reduce((acc, arr) => {
    const nxt = []
    for (const a of acc) {
      for (const b of arr) {
        nxt.push({ ...a, ...b })
      }
    }
    return nxt
  }, [{}])
})

const canBulk = computed(() =>
  combos.value.length > 0 &&
  basePrice.value != null &&
  baseStock.value != null
)

function generatedSku(attrs, idx) {
  if (!skuPrefix.value) return ''
  const parts = []

  for (const ax of selectedAxes.value) {
    const v = attrs[ax]
    const cmap = variantAxes[ax]?.code_map || {}
    parts.push((cmap[v] || String(v).replace(/[^a-z0-9]/ig, '').slice(0, 3)).toUpperCase())
  }

  return `${skuPrefix.value}-${parts.join('-')}-${String(idx + 1).padStart(2, '0')}`
}

async function bulkCreate() {
  vError.value = ''
  if (!product.value) return

  if (!canBulk.value) {
    vError.value = 'Pick axis values and base price/stock.'
    return
  }

  creatingVariants.value = true
  try {
    const payload = {
      axes: [...selectedAxes.value],
      variants: combos.value.map((attrs, i) => ({
        attributes: attrs,
        price: Number(basePrice.value) || 0,
        stock_quantity: Number(baseStock.value) || 0,
        sku: generatedSku(attrs, i) || null,
        sort_order: i + 1
      }))
    }

    const { data } = await api.post(`/vendor/products/${product.value.id}/variants/bulk`, payload)
    const createdRows = data.created || []

    product.value.variants = [...(product.value.variants || []), ...createdRows]
      .sort((a, b) => (a.sort_order || 0) - (b.sort_order || 0))

    selectedAxes.value = []
    Object.keys(axisValues).forEach(k => axisValues[k] = [])
    basePrice.value = null
    baseStock.value = null
    skuPrefix.value = ''

    showSuccess(`Created ${createdRows.length} variants successfully`)
  } catch (e) {
    vError.value = e?.response?.data?.message || e.message || 'Bulk create failed'
  } finally {
    creatingVariants.value = false
  }
}

async function editVariant(variant) {
  const newPrice = prompt('Enter new price:', variant.price)
  if (newPrice === null) return

  const newStock = prompt('Enter new stock:', variant.stock_quantity)
  if (newStock === null) return

  try {
    const { data } = await api.patch(
      `/vendor/products/${product.value.id}/variants/${variant.id}`,
      {
        price: parseFloat(newPrice) || 0,
        stock_quantity: parseInt(newStock) || 0
      }
    )
    Object.assign(variant, data.variant || data)
    showNotice('Variant updated')
  } catch (e) {
    error.value = 'Variant update failed: ' + (e?.response?.data?.message || e.message)
  }
}

async function toggleVariant(v) {
  try {
    const { data } = await api.patch(`/vendor/products/${product.value.id}/variants/${v.id}`, {
      is_active: !v.is_active
    })
    Object.assign(v, data.variant || data)
    showNotice(`Variant ${v.is_active ? 'activated' : 'deactivated'}`)
  } catch (e) {
    error.value = 'Variant update failed: ' + (e?.response?.data?.message || e.message)
  }
}

async function removeVariant(v) {
  if (!confirm('Delete this variant? This action cannot be undone.')) return

  try {
    await api.delete(`/vendor/products/${product.value.id}/variants/${v.id}`)
    product.value.variants = (product.value.variants || []).filter(x => x.id !== v.id)
    showNotice('Variant deleted')
  } catch (e) {
    error.value = 'Variant delete failed: ' + (e?.response?.data?.message || e.message)
  }
}



async function loadInsights(days = 30) {
  if (!product.value?.id) return
  insightsLoading.value = true
  try {
    const { data } = await api.get(`/vendor/products/${product.value.id}/insights`, { params: { days } })
    insights.views   = data?.views ?? 0
    insights.orders  = data?.orders ?? 0
    insights.revenue = (data?.revenue ?? '0.00').toString()
    insights.days    = data?.days ?? days
  } catch (e) {
    error.value = e?.response?.data?.message || 'Failed to load insights'
    insights.views = 0; insights.orders = 0; insights.revenue = '0.00'
  } finally {
    insightsLoading.value = false
  }
}
</script>

<style scoped>
.table-3d th, .table-3d td { border-color: rgba(0,0,0,0.06); }
</style>
