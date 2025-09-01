<!-- File: src/pages/vendor/ProductNew.vue -->
<template>
  <section class="max-w-6xl mx-auto p-4 md:p-6">
    <!-- Header -->
    <div class="mb-4 flex items-start justify-between gap-4">
      <div>
        <h1 class="text-2xl font-semibold text-neutral-900">New product</h1>
        <p class="text-neutral-600">Step {{ step }} of 4 — {{ stepTitle }}</p>
      </div>
      <div v-if="created?.id" class="text-sm text-neutral-500">Draft #{{ created.id }}</div>
    </div>

    <div v-if="notice" class="card-3d p-3 mb-4 text-sm">{{ notice }}</div>
    <div v-if="error" class="card-3d p-3 mb-4 border border-red-200 bg-red-50/70 text-red-700">{{ error }}</div>

    <div class="grid md:grid-cols-[220px,1fr] gap-4">
      <!-- Stepper -->
      <aside class="card-3d p-3 md:sticky md:top-4 h-max">
        <ol class="space-y-2 text-sm">
          <li v-for="n in 4" :key="n" class="flex items-center gap-2">
            <div
              :class="[
                'h-7 w-7 rounded-full grid place-items-center text-xs',
                n === step ? 'bg-black text-white' : (n < step ? 'bg-neutral-900 text-white' : 'bg-neutral-200 text-neutral-700')
              ]"
            >{{ n }}</div>
            <span class="font-medium">{{ titles[n] }}</span>
          </li>
        </ol>
      </aside>

      <!-- Content -->
      <div>
        <!-- Step 1: Basics -->
        <div v-show="step === 1" class="card-3d p-4 space-y-4">
          <div>
            <label class="block text-sm text-neutral-700 mb-1">Name *</label>
            <input v-model.trim="form.name" class="w-full rounded border px-3 py-2" placeholder="Product name" />
            <p v-if="fieldError('name')" class="mt-1 text-sm text-red-600">{{ fieldError('name') }}</p>
          </div>

          <div>
            <label class="block text-sm text-neutral-700 mb-1">Category *</label>
            <select v-model.number="form.category_id" class="w-full rounded border px-3 py-2">
              <option :value="null">Select a category…</option>
              <option v-for="c in leafCategories" :key="c.id" :value="c.id">{{ c.path }}</option>
            </select>
            <p v-if="fieldError('category_id')" class="mt-1 text-sm text-red-600">{{ fieldError('category_id') }}</p>
          </div>

          <!-- Product-level (shared) specifications -->
          <div v-if="sharedFields.length" class="card-3d p-3">
            <div class="text-sm font-medium mb-2">Specifications</div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
              <div v-for="f in sharedFields" :key="f.key">
                <label class="block text-sm text-neutral-700 mb-1">
                  {{ f.label }}<span v-if="f.required" class="text-red-600"> *</span>
                </label>

                <input
                  v-if="f.type==='text' || f.type==='color_picker'"
                  v-model.trim="spec[f.key]"
                  class="w-full rounded border px-3 py-2"
                  :placeholder="f.label"
                />

                <label v-else-if="f.type==='boolean'" class="inline-flex items-center gap-2 text-sm">
                  <input type="checkbox" v-model="spec[f.key]" /> {{ f.label }}
                </label>

                <select v-else-if="f.type==='select'" v-model="spec[f.key]" class="w-full rounded border px-3 py-2">
                  <option :value="undefined">Select…</option>
                  <option v-for="opt in f.options" :key="opt" :value="opt">{{ opt }}</option>
                </select>

                <select
                  v-else-if="f.type==='multi_select'"
                  v-model="spec[f.key]"
                  multiple
                  class="w-full rounded border px-3 py-2 min-h-[2.5rem]"
                >
                  <option v-for="opt in f.options" :key="opt" :value="opt">{{ opt }}</option>
                </select>

                <input
                  v-else-if="f.type==='number'"
                  type="number"
                  class="w-full rounded border px-3 py-2"
                  v-model.number="spec[f.key]"
                  :min="f.min ?? undefined"
                  :max="f.max ?? undefined"
                  :step="f.step ?? 'any'"
                />

                <p v-if="specError(f.key)" class="mt-1 text-sm text-red-600">{{ specError(f.key) }}</p>
              </div>
            </div>

          </div>

          <div>
            <label class="block text-sm text-neutral-700 mb-1">Short description</label>
            <input v-model.trim="form.short_description" class="w-full rounded border px-3 py-2" placeholder="A short blurb" />
          </div>
          <div>
            <label class="block text-sm text-neutral-700 mb-1">Description</label>
            <textarea v-model="form.description" rows="6" class="w-full rounded border px-3 py-2" placeholder="Full description"></textarea>
          </div>
          <!-- Tags -->
          <div>
            <label class="block text-sm text-neutral-700 mb-1">Tags</label>
            <select v-model="selectedTags" multiple class="w-full rounded border px-3 py-2 min-h-[2.5rem]">
              <option v-for="t in allTags" :key="t.slug" :value="t.slug">{{ t.name }}</option>
            </select>
            <p class="text-xs text-neutral-500 mt-1">Hold Ctrl/⌘ to select multiple. Leave empty for none.</p>
          </div>
        </div>

        <!-- Step 2: Images -->
        <div v-show="step === 2" class="space-y-4">
          <div class="card-3d p-4">
            <div class="mb-2 text-sm text-neutral-700">
              Upload images (first one becomes cover; you can change later).
            </div>
            <input type="file" multiple accept="image/*" @change="onFiles" />
          </div>

          <div class="card-3d p-4" v-if="images.length">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
              <div v-for="img in images" :key="img.id" class="relative group">
                <img :src="img.url" class="w-full h-32 object-cover rounded" />
                <div class="absolute inset-0 bg-black/0 group-hover:bg-black/30 transition flex items-center justify-center gap-2">
                  <button @click="setCover(img)" class="btn-3d px-2 py-1 text-xs">Set cover</button>
                  <button @click="removeImage(img)" class="btn-3d px-2 py-1 text-xs text-red-700">Delete</button>
                </div>
                <div v-if="img.is_primary" class="absolute top-1 left-1 text-[10px] bg-black text-white px-1 rounded">Cover</div>
              </div>
            </div>
          </div>
        </div>

        <!-- Step 3: Variants (COMPOSER, no auto-matrix) -->
        <div v-show="step === 3" class="space-y-4">
          <div class="card-3d p-4 space-y-4">
            <div>
              <div class="text-sm font-medium mb-2">Variant composer (manual add)</div>
              <div v-if="Object.keys(variantAxes).length === 0" class="text-sm text-neutral-600">
                This category has no variant axes configured.
              </div>

              <!-- Choose axes to use -->
              <div class="flex flex-wrap gap-2 mb-3" v-if="Object.keys(variantAxes).length">
                <button
                  v-for="ax in Object.keys(variantAxes)"
                  :key="ax"
                  type="button"
                  @click="toggleAxis(ax)"
                  :class="[
                    'px-2 py-1 rounded text-xs btn-3d',
                    selectedAxes.includes(ax) ? 'ring-1 ring-black/10' : 'opacity-70'
                  ]"
                >
                  {{ labelize(ax) }}
                </button>
              </div>

              <!-- Pick ONE value per selected axis -->
              <div class="grid grid-cols-1 md:grid-cols-2 gap-3" v-if="selectedAxes.length">
                <div v-for="ax in selectedAxes" :key="ax">
                  <div class="text-sm mb-1">{{ labelize(ax) }}</div>
                  <select v-model="axisSelection[ax]" class="w-full rounded border px-3 py-2">
                    <option :value="''">Select…</option>
                    <option v-for="opt in variantAxes[ax].options" :key="opt" :value="opt">{{ opt }}</option>
                  </select>
                  <div class="text-xs text-red-600 mt-1" v-if="!axisSelection[ax]">Required.</div>
                </div>
              </div>
            </div>

            <!-- Per-variant fields -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
              <div>
                <label class="block text-sm text-neutral-700 mb-1">Price *</label>
                <input v-model.number="addPrice" type="number" min="0" step="0.01" class="w-full rounded border px-3 py-2" />
              </div>
              <div>
                <label class="block text-sm text-neutral-700 mb-1">Stock *</label>
                <input v-model.number="addStock" type="number" min="0" step="1" class="w-full rounded border px-3 py-2" />
              </div>
              <div>
                <label class="block text-sm text-neutral-700 mb-1">SKU (optional)</label>
                <input v-model.trim="addSku" class="w-full rounded border px-3 py-2" placeholder="Leave blank to auto-generate" />
              </div>
              <div>
                <label class="block text-sm text-neutral-700 mb-1">SKU prefix (auto)</label>
                <input v-model.trim="skuPrefix" class="w-full rounded border px-3 py-2" placeholder="e.g., XPS13" />
              </div>
            </div>

            <!-- Current combo preview + duplicate warning -->
            <div v-if="currentComboKey" class="text-sm">
              <span class="text-neutral-600">Attributes:</span>
              <span class="ml-1">{{ prettyCombo(axisSelection) }}</span>
              <span v-if="existingVariantKeys.has(currentComboKey)" class="ml-2 text-amber-600">Already exists</span>
              <span v-else-if="draftKeys.has(currentComboKey)" class="ml-2 text-amber-600">Already in drafts</span>
            </div>

            <div class="flex items-center gap-2">
              <button @click="addVariantToDrafts" class="btn-3d-primary px-3 py-2"
                      :disabled="!canAddVariant">Add to drafts</button>
              <button @click="clearComposer" class="btn-3d px-3 py-2">Clear</button>
              <p v-if="vError" class="text-sm text-red-600 ml-2">{{ vError }}</p>
            </div>
          </div>

          <!-- Drafts table -->
          <div class="card-3d p-0 overflow-x-auto" v-if="variantDrafts.length">
            <div class="p-3 text-sm text-neutral-700 border-b">Drafts ({{ variantDrafts.length }})</div>
            <table class="w-full text-sm table-3d">
              <thead class="bg-neutral-50 text-neutral-700">
                <tr class="text-left">
                  <th class="px-4 py-3 w-16">Include</th>
                  <th class="px-4 py-3">Attributes</th>
                  <th class="px-4 py-3">SKU</th>
                  <th class="px-4 py-3">Price</th>
                  <th class="px-4 py-3">Stock</th>
                  <th class="px-4 py-3 w-20">Status</th>
                  <th class="px-4 py-3 w-24"></th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(row, i) in variantDrafts" :key="comboKey(row.attributes)" class="border-t">
                  <td class="px-4 py-3">
                    <input type="checkbox" v-model="row.include" />
                  </td>
                  <td class="px-4 py-3">{{ prettyCombo(row.attributes) }}</td>
                  <td class="px-4 py-3">
                    <input v-model.trim="row.sku" class="w-40 rounded border px-2 py-1" placeholder="Auto / custom" />
                  </td>
                  <td class="px-4 py-3">
                    <input v-model.number="row.price" type="number" min="0" step="0.01" class="w-28 rounded border px-2 py-1" />
                  </td>
                  <td class="px-4 py-3">
                    <input v-model.number="row.stock_quantity" type="number" min="0" step="1" class="w-24 rounded border px-2 py-1" />
                  </td>
                  <td class="px-4 py-3">
                    <span v-if="existingVariantKeys.has(comboKey(row.attributes))" class="text-amber-600">Exists</span>
                    <span v-else class="text-neutral-500">New</span>
                  </td>
                  <td class="px-4 py-3">
                    <button class="text-xs underline" @click="duplicateDraft(i)">Duplicate</button>
                    <button class="text-xs underline text-red-600 ml-3" @click="removeDraft(i)">Remove</button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="flex items-center gap-2" v-if="variantDrafts.length">
            <button @click="applyPriceToAll" class="btn-3d px-2 py-1 text-xs">Apply price to all</button>
            <button @click="applyStockToAll" class="btn-3d px-2 py-1 text-xs">Apply stock to all</button>
            <button @click="regenerateEmptySkus" class="btn-3d px-2 py-1 text-xs">Fill empty SKUs</button>
            <button @click="clearDrafts" class="btn-3d px-2 py-1 text-xs text-red-700">Clear drafts</button>

            <div class="ml-auto flex items-center gap-2">
              <button @click="bulkCreate" class="btn-3d-primary px-3 py-2" :disabled="busy || !canBulk">
                Save {{ selectedDraftCount }} variants
              </button>
              <div class="text-sm text-neutral-600" v-if="created && created.id">Saved product: #{{ created.id }}</div>
            </div>
          </div>

          <!-- Existing variants -->
          <div class="card-3d p-0 overflow-x-auto" v-if="variants.length">
            <div class="p-3 text-sm text-neutral-700 border-b">Existing variants ({{ variants.length }})</div>
            <table class="w-full text-sm table-3d">
              <thead class="bg-neutral-50 text-neutral-700">
                <tr class="text-left">
                  <th class="px-4 py-3">Name</th>
                  <th class="px-4 py-3">SKU</th>
                  <th class="px-4 py-3">Price</th>
                  <th class="px-4 py-3">Stock</th>
                  <th class="px-4 py-3">Active</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="v in variants" :key="v.id" class="border-t">
                  <td class="px-4 py-3">{{ v.name }}</td>
                  <td class="px-4 py-3">{{ v.sku || '—' }}</td>
                  <td class="px-4 py-3">{{ v.price }}</td>
                  <td class="px-4 py-3">{{ v.stock_quantity }}</td>
                  <td class="px-4 py-3">{{ v.is_active ? 'Yes' : 'No' }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Step 4: Review -->
        <div v-show="step === 4" class="space-y-4">
          <div class="card-3d p-4 text-sm">
            <div class="font-medium mb-2">Review</div>
            <ul class="list-disc pl-5 space-y-1">
              <li><span class="text-neutral-600">Name:</span> {{ created?.name }}</li>
              <li><span class="text-neutral-600">Category:</span> {{ reviewCategoryName }}</li>
              <li><span class="text-neutral-600">Images:</span> {{ images.length }}</li>
              <li><span class="text-neutral-600">Variants:</span> {{ variants.length }}</li>
              <li><span class="text-neutral-600">Total stock:</span> {{ variants.reduce((s,v)=>s+(Number(v.stock_quantity)||0),0) }}</li>
            </ul>
          </div>
        </div>
      </div>
    </div>

    <!-- Sticky action bar -->
    <div class="fixed left-0 right-0 bottom-0 bg-white/80 backdrop-blur border-t border-neutral-200">
      <div class="max-w-6xl mx-auto p-3 flex items-center justify-between">
        <div class="text-sm text-neutral-600">
          {{ stepTitle }}
          <span v-if="dirty" class="ml-2 text-amber-600">Unsaved changes</span>
        </div>
        <div class="flex items-center gap-2">
          <router-link :to="{ name: 'vendor.products' }" class="btn-3d px-3 py-2">Cancel</router-link>
          <button v-if="step>1" @click="prev" class="btn-3d px-3 py-2">Back</button>
          <button v-if="step===1" @click="saveBasics(false)" class="btn-3d px-3 py-2" :disabled="busy">Save draft</button>
          <button v-if="step<4" @click="handleContinue" class="btn-3d-primary px-3 py-2" :disabled="busy">Continue</button>
          <button v-if="step===4" @click="publish" class="btn-3d-primary px-3 py-2" :disabled="busy || !created?.id">Publish</button>
        </div>
      </div>
    </div>
  </section>
</template>
<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue'
import { useRouter, onBeforeRouteLeave } from 'vue-router'
import api from '@/lib/api'

const router = useRouter()


const step = ref(1)
const titles = { 1: 'Basics', 2: 'Images', 3: 'Variants', 4: 'Review' }
const stepTitle = computed(() => titles[step.value])

const busy = ref(false)
const error = ref('')
const notice = ref('')
const validation = ref({})
const dirty = ref(false)

const form = reactive({
  name: '',
  category_id: null,
  short_description: '',
  description: '',
})

const categories = ref([])
const allTags = ref([])
const selectedTags = ref([])
const leafCategories = computed(() => flattenLeaves(categories.value))
const reviewCategoryName = computed(() => {
  const c = leafCategories.value.find(x => x.id === created.value?.category_id)
  return c ? c.path : '—'
})


const sharedFields = ref([])
const variantAxes = reactive({})
const spec = reactive({})

const created = ref(null)
const images = ref([])
const variants = ref([])

const existingVariantKeys = ref(new Set())


const selectedAxes = ref([])
const axisSelection = reactive({})
const addPrice = ref(null)
const addStock = ref(null)
const addSku = ref('')
const skuPrefix = ref('')
const vError = ref('')


const variantDrafts = ref([])


function fieldError(k){ return validation.value?.[k]?.[0] }
function specError(key){ return validation.value?.[`specifications.${key}`]?.[0] }
function labelize(k){ return k.split('_').map(w => w[0]?.toUpperCase()+w.slice(1)).join(' ') }

function flattenLeaves(nodes, pathPrefix = ''){
  const out = []
  for (const n of (nodes || [])){
    const path = pathPrefix ? `${pathPrefix} › ${n.name}` : n.name
    if (n.children && n.children.length){ out.push(...flattenLeaves(n.children, path)) }
    else { out.push({ id: n.id, path }) }
  }
  return out
}

function comboKey(attrs) {
  const obj = {}
  Object.keys(attrs).sort().forEach(k => { if (attrs[k] !== '' && attrs[k] !== undefined) obj[k] = attrs[k] })
  return Object.entries(obj).map(([k,v]) => `${k}=${v}`).join('|')
}
function keyFromServerVariant(v){
  const attrs = v?.attributes || {}
  return comboKey(attrs)
}

function prettyCombo(obj){
  const keys = Object.keys(obj || {}).filter(k => obj[k] !== '' && obj[k] !== undefined).sort()
  if (!keys.length) return '—'
  return keys.map(k => `${labelize(k)}: ${obj[k]}`).join(' / ')
}

const draftKeys = computed(() => new Set(variantDrafts.value.map(r => comboKey(r.attributes))))
const currentComboKey = computed(() => {
  if (!selectedAxes.value.length) return ''
  for (const ax of selectedAxes.value) if (!axisSelection[ax]) return ''
  const attrs = {}
  for (const ax of selectedAxes.value) attrs[ax] = axisSelection[ax]
  return comboKey(attrs)
})


function pickTemplateRow(payload) {
  const list =
    Array.isArray(payload) ? payload
  : Array.isArray(payload?.data) ? payload.data
  : Array.isArray(payload?.templates) ? payload.templates
  : (payload && typeof payload === 'object' && payload.id && payload.specification_fields) ? [payload]
  : []

  if (!list.length) return null

  function score(row) {
    let fields = row.specification_fields
    if (typeof fields === 'string') {
      try { fields = JSON.parse(fields) } catch {}
    }
    const isArr = Array.isArray(fields) ? 1 : 0
    const active = row.is_active ? 1 : 0
    const idNum = Number(row.id) || 0
    return active * 1_000_000 + isArr * 10_000 + idNum
  }

  const best = [...list].sort((a,b) => score(b) - score(a))[0]
  let fields = best?.specification_fields
  if (typeof fields === 'string') {
    try { fields = JSON.parse(fields) } catch {}
  }
  return { row: best, fields }
}


const suggestedPrefix = computed(() => {
  const name = (form.name || '').trim()
  let base = ''
  if (name) {
    const words = name.replace(/[^a-z0-9]+/ig,' ').trim().split(/\s+/)
    if (words.length >= 2) {

      base = words.map(w => w[0]).join('').slice(0,4)
    }
    if (!base) {

      base = words[0]?.slice(0,4) || ''
    }
  }
  base = base.toUpperCase()
  const id2 = created.value?.id ? String(created.value.id % 100).padStart(2,'0') : ''
  if (base && id2) return `${base}${id2}`
  if (base) return base
  if (id2) return `PRD${id2}`
  return ''
})


watch([() => form.name, () => created.value?.id], () => {
  if (!skuPrefix.value?.trim()) skuPrefix.value = suggestedPrefix.value
})


watch(() => skuPrefix.value, (_n, _o) => {
  regenerateEmptySkus()
})


onMounted(() => {
  loadCategories()
  loadTags()
})
watch(() => form.category_id, onCategoryChange)


let autosaveTimer = null
watch([() => form.name, () => form.short_description, () => form.description, spec], () => {
  dirty.value = true
  if (created.value?.id && step.value === 1) {
    clearTimeout(autosaveTimer)
    autosaveTimer = setTimeout(() => saveBasics(true), 700)
  }
}, { deep: true })

onBeforeRouteLeave((_to, _from, next) => {
  if (dirty.value && step.value === 1) {
    if (!confirm('You have unsaved changes. Leave anyway?')) return
  }
  next()
})


async function loadCategories(){
  try{
    const { data } = await api.get('/categories')
    categories.value = Array.isArray(data) ? data : []
  }catch(e){
    error.value = e?.response?.data?.message || e.message || 'Failed to load categories'
  }
}
async function loadTags() {
  try {
    const { data } = await api.get('/tags')
    allTags.value = Array.isArray(data)
      ? data.map(t => ({ id: t.id, name: t.name ?? t.slug, slug: t.slug }))
      : []
  } catch (e) {
    console.warn('Failed to load tags', e?.response?.data || e.message)
  }
}

function hydrateSelectedTagsFromProduct(product) {
  const tags = Array.isArray(product?.tags) ? product.tags : []
  selectedTags.value = tags.map(t => t.slug)
}

async function onCategoryChange(id){
  validation.value = { ...validation.value, category_id: undefined }
  sharedFields.value = []
  Object.keys(spec).forEach(k => delete spec[k])


  selectedAxes.value = []
  Object.keys(axisSelection).forEach(k => delete axisSelection[k])
  Object.keys(variantAxes).forEach(k => delete variantAxes[k])
  variantDrafts.value = []
  existingVariantKeys.value = new Set()

  if (!id) return
  try {
    const { data } = await api.get(`/categories/${id}/specification-template`)
    console.log('[spec-template raw]', JSON.stringify(data, null, 2))


    const picked = pickTemplateRow(data)
    const fields = picked?.fields

    if (Array.isArray(fields)) {

      const { shared, axes } = normalizeArrayTemplate(fields)
      sharedFields.value = shared
      for (const f of sharedFields.value) {
        spec[f.key] = f.type === 'multi_select' ? [] : (f.type === 'boolean' ? false : '')
      }
      for (const [k, cfg] of Object.entries(axes)) {
        variantAxes[k] = {
          type: cfg.type || 'select',
          options: Array.isArray(cfg.options) ? cfg.options : [],
          code_map: cfg.code_map || {},
        }
        axisSelection[k] = ''
      }
      return
    }


    const hasCanonicalKeys =
      !!(data && typeof data === 'object' && (data.shared_fields || data.variant_axes || data.category))

    if (hasCanonicalKeys) {
      const sharedObj = (!Array.isArray(data.shared_fields) && typeof data.shared_fields === 'object')
        ? data.shared_fields : {}
      const axesObj = (!Array.isArray(data.variant_axes) && typeof data.variant_axes === 'object')
        ? data.variant_axes : {}

      sharedFields.value = Object.entries(sharedObj).map(([key, cfg]) => normalizeField(key, cfg))
      for (const f of sharedFields.value) {
        spec[f.key] = f.type === 'multi_select' ? [] : (f.type === 'boolean' ? false : '')
      }
      for (const [k, cfg] of Object.entries(axesObj)) {
        variantAxes[k] = {
          type: cfg.type || 'select',
          options: Array.isArray(cfg.options) ? cfg.options : [],
          code_map: cfg.code_map || {},
        }
        axisSelection[k] = ''
      }
      return
    }


    if (fields && typeof fields === 'object' && !Array.isArray(fields)) {
      const sharedObj = {}
      const axesObj = {}

      for (const [key, cfg] of Object.entries(fields)) {
        if (!cfg || typeof cfg !== 'object') continue
        const type = String(cfg.type || 'string').toLowerCase()
        const isSelectish = type === 'select' || type === 'enum' || type === 'multi_select'
        const isAxis = !!cfg.variant_axis

        if (isAxis && isSelectish) {
          axesObj[key] = {
            type: 'select',
            options: Array.isArray(cfg.options) ? cfg.options : [],
            code_map: cfg.code_map || {},
          }
        } else {
          sharedObj[key] = cfg
        }
      }

      sharedFields.value = Object.entries(sharedObj).map(([key, cfg]) => normalizeField(key, cfg))
      for (const f of sharedFields.value) {
        spec[f.key] = f.type === 'multi_select' ? [] : (f.type === 'boolean' ? false : '')
      }
      for (const [k, cfg] of Object.entries(axesObj)) {
        variantAxes[k] = {
          type: 'select',
          options: Array.isArray(cfg.options) ? cfg.options : [],
          code_map: cfg.code_map || {},
        }
        axisSelection[k] = ''
      }
      return
    }


    sharedFields.value = []
  } catch (e) {
    console.error('Template fetch failed', e)
    if (e?.response?.status !== 404) {
      console.warn('Template fetch failed', e?.response?.data || e.message)
    }
  }
}

function normalizeField(key, cfg) {
  const c = (cfg && typeof cfg === 'object') ? cfg : {}
  const label = c.label || key.split('_').map(w => w.charAt(0).toUpperCase()+w.slice(1)).join(' ')
  const raw = String(c.type ?? 'text').trim().toLowerCase()

  const alias = {
    'string': 'text',
    'colour_picker': 'color_picker',
    'color': 'color_picker',
    'bool': 'boolean',
    'checkbox': 'boolean',
    'dropdown': 'select',
    'list': 'select',
    'multi-select': 'multi_select',
    'multiselect': 'multi_select',
    'numeric': 'number',
    'float': 'number',
    'integer': 'number',
    'int': 'number',
    'decimal': 'number',
    'number_input': 'number',
  }
  const type = alias[raw] || raw

  const out = { key, label, type, required: !!c.required }
  if (type === 'select' || type === 'multi_select') out.options = Array.isArray(c.options) ? c.options : []
  if (type === 'number') {
    if (c.min !== undefined && c.min !== null && c.min !== '') out.min = Number(c.min)
    if (c.max !== undefined && c.max !== null && c.max !== '') out.max = Number(c.max)
    if (c.step !== undefined && c.step !== null && c.step !== '') out.step = Number(c.step)
  }
  return out
}


function normalizeArrayTemplate(fieldsArray) {
  const shared = []
  const axes = {}

  for (const f of fieldsArray) {
    if (!f || typeof f !== 'object') continue
    const key = String(f.key || '').trim()
    if (!key) continue

    const typeRaw = String(f.type || 'string').toLowerCase()
    let type
    if (typeRaw === 'enum') type = 'select'
    else if (typeRaw === 'number') type = 'number'
    else if (typeRaw === 'boolean') type = 'boolean'
    else type = 'text'

    const item = {
      key,
      label: f.label || key.split('_').map(w => w[0]?.toUpperCase() + w.slice(1)).join(' '),
      type,
      required: !!f.required,
    }
    if (type === 'select' || type === 'multi_select') {
      item.options = Array.isArray(f.options) ? f.options : []
    }
    shared.push(item)


    if (type === 'select' && Array.isArray(f.options) && f.options.length) {
      const lowerKey = key.toLowerCase()
      if (f.variant_axis === true || lowerKey === 'color' || lowerKey === 'size') {
        axes[key] = {
          type: 'select',
          options: [...new Set(f.options.map(String))],
          code_map: {},
        }
      }
    }
  }

  return { shared, axes }
}


function prev(){ if(step.value>1) step.value-- }
function handleContinue(){
  if (step.value === 1) {
    saveBasics(false).then(ok => { if (ok) step.value++ })
  } else if (step.value === 2) {
    step.value++
    if (step.value === 3) fetchVariants()
  } else if (step.value === 3) {
    if (!variants.value.length && !canBulk.value) {
      vError.value = 'Add at least one draft and save it.'
      return
    }
    vError.value = ''
    step.value++
  }
}


async function saveBasics(isAutosave = false){
  error.value = ''
  validation.value = {}

  if(!form.name?.trim()) { validation.value = { name: ['Name is required'] }; return false }
  if(!form.category_id) { validation.value = { ...(validation.value||{}), category_id: ['Category is required'] }; return false }
  busy.value = !isAutosave
  try{
    const payload = {
      name: form.name,
      category_id: form.category_id,
      short_description: form.short_description || null,
      description: form.description || null,
      ...(sharedFields.value.length ? { specifications: { ...spec } } : {}),
      tags: [...selectedTags.value],
    }

    if (!created.value?.id) {
      const { data } = await api.post('/vendor/products', payload)
      created.value = data?.product || data
      hydrateSelectedTagsFromProduct(created.value)

      if (!skuPrefix.value?.trim()) skuPrefix.value = suggestedPrefix.value
    } else {
      const { data } = await api.patch(`/vendor/products/${created.value.id}`, payload)
      if (data?.product) {
        created.value = data.product
        hydrateSelectedTagsFromProduct(created.value)
      }
      if (!skuPrefix.value?.trim()) skuPrefix.value = suggestedPrefix.value
    }

    dirty.value = false
    if (!isAutosave) {
      notice.value = 'Basics saved'
      setTimeout(() => notice.value = '', 1200)
    }
    return true
  }catch(e){
    if(e?.response?.status === 422){ validation.value = e.response.data.errors || {} }
    else if (e?.response?.status === 403) { error.value = e?.response?.data?.message || 'Forbidden' }
    else { error.value = e?.response?.data?.message || e.message || 'Failed to save' }
    return false
  }finally{ if (!isAutosave) busy.value = false }
}


async function onFiles(ev){
  if(!created.value) return
  const files = Array.from(ev.target.files || [])
  for(const f of files){
    const fd = new FormData()
    fd.append('image', f)
    try{
      const { data } = await api.post(`/vendor/products/${created.value.id}/images`, fd, { headers: { 'Content-Type': 'multipart/form-data' } })
      const media = data.media || data.image || data
      const imageWithUrl = { ...media, url: media.image_url || (media.image_path ? `/storage/${media.image_path}` : '') }
      images.value.push(imageWithUrl)
    }catch(e){
      error.value = e?.response?.data?.message || e.message || 'Upload failed'
      break
    }
  }
}

async function setCover(img){
  try {
    const { data } = await api.put(`/vendor/products/${created.value.id}/images/${img.id}`, { is_primary: true })
    const updated = data.image || data.media || data
    images.value = images.value.map(i => ({ ...i, is_primary: i.id === img.id ? (updated?.is_primary ?? true) : false }))
  } catch(e){ error.value = e?.response?.data?.message || e.message || 'Failed to set cover' }
}

async function removeImage(img){
  if(!confirm('Delete this image?')) return
  try{
    await api.delete(`/vendor/products/${created.value.id}/images/${img.id}`)
    images.value = images.value.filter(i => i.id !== img.id)
  }catch(e){ error.value = e?.response?.data?.message || e.message || 'Failed to delete image' }
}


function toggleAxis(ax){
  const i = selectedAxes.value.indexOf(ax)
  if (i>=0) {
    selectedAxes.value.splice(i,1)
    axisSelection[ax] = ''
  } else {
    selectedAxes.value.push(ax)
    if (!axisSelection[ax]) axisSelection[ax] = ''
  }
}

const canAddVariant = computed(() => {
  if (!created.value?.id) return false
  if (!selectedAxes.value.length) return false
  for (const ax of selectedAxes.value) if (!axisSelection[ax]) return false
  if (addPrice.value == null || addPrice.value === '' || Number(addPrice.value) < 0) return false
  if (addStock.value == null || addStock.value === '' || Number(addStock.value) < 0) return false
  if (!currentComboKey.value) return false
  if (existingVariantKeys.value.has(currentComboKey.value)) return false
  if (draftKeys.value.has(currentComboKey.value)) return false
  return true
})

function generatedSku(attrs, idx = 0) {
  const explicit = (addSku.value || '').trim()
  if (explicit) return explicit

  const prefix = (skuPrefix.value || suggestedPrefix.value || '').trim()

  const parts = selectedAxes.value.map(ax => {
    const v = attrs[ax]
    const cmap = variantAxes[ax]?.code_map || {}
    const token = (cmap[v] || String(v).replace(/[^a-z0-9]/ig,'').slice(0,3)).toUpperCase()
    return token || 'XXX'
  })
  if (!prefix && !parts.some(Boolean)) return null
  const counter = String(idx + 1).padStart(2, '0')
  return [prefix, parts.join('-'), counter].filter(Boolean).join('-')
}

function addVariantToDrafts(){
  vError.value = ''
  if (!canAddVariant.value) {
    vError.value = 'Complete the variant and fix duplicates.'
    return
  }
  const attrs = {}
  for (const ax of selectedAxes.value) attrs[ax] = axisSelection[ax]
  const key = comboKey(attrs)
  if (existingVariantKeys.value.has(key)) { vError.value = 'Variant already exists.'; return }
  if (draftKeys.value.has(key)) { vError.value = 'Variant already in drafts.'; return }

  const autoSku = generatedSku(attrs, variantDrafts.value.length)

  variantDrafts.value.push({
    include: true,
    attributes: attrs,
    sku: autoSku === null ? '' : autoSku,
    price: Number(addPrice.value) || 0,
    stock_quantity: Number(addStock.value) || 0,
  })
  addSku.value = ''
}

function clearComposer(){
  for (const ax of selectedAxes.value) axisSelection[ax] = ''
  addPrice.value = null
  addStock.value = null
  addSku.value = ''
}

function removeDraft(i){ variantDrafts.value.splice(i,1) }
function duplicateDraft(i){
  const row = variantDrafts.value[i]
  const copy = { ...row, sku: '' }
  const key = comboKey(copy.attributes)
  if (!draftKeys.value.has(key) && !existingVariantKeys.value.has(key)) {
    variantDrafts.value.push(copy)
  }
}

function clearDrafts(){ variantDrafts.value = [] }


function applyPriceToAll(){
  const val = Number(addPrice.value) || 0
  variantDrafts.value.forEach(r => { r.price = val })
}
function applyStockToAll(){
  const val = Number(addStock.value) || 0
  variantDrafts.value.forEach(r => { r.stock_quantity = val })
}
function regenerateEmptySkus(){
  variantDrafts.value.forEach((r, i) => {
    if (!(r.sku && r.sku.trim())) {
      r.sku = generatedSku(r.attributes, i) || ''
    }
  })
}

const selectedDraftCount = computed(() => variantDrafts.value.filter(r => r.include && !existingVariantKeys.value.has(comboKey(r.attributes))).length)

const canBulk = computed(() => {
  if (!created.value) return false
  const rows = variantDrafts.value.filter(r => r.include && !existingVariantKeys.value.has(comboKey(r.attributes)))
  return rows.length > 0
})

async function bulkCreate(){
  vError.value = ''
  if (!canBulk.value){ vError.value = 'Nothing to save.'; return }
  try{
    const rows = variantDrafts.value
      .filter(r => r.include)
      .filter(r => !existingVariantKeys.value.has(comboKey(r.attributes)))

    if (!rows.length){
      notice.value = 'All selected drafts already exist.'
      setTimeout(() => notice.value = '', 1500)
      return
    }

    const payload = {
      axes: [...selectedAxes.value],
      variants: rows.map((r, i) => ({
        attributes: r.attributes,
        price: Number(r.price) || 0,
        stock_quantity: Number(r.stock_quantity) || 0,
        sku: (r.sku && r.sku.trim()) ? r.sku.trim() : (generatedSku(r.attributes, i) || null),
        sort_order: i+1,
      }))
    }
    await api.post(`/vendor/products/${created.value.id}/variants/bulk`, payload)
    await fetchVariants()

    variantDrafts.value = variantDrafts.value.filter(r => !existingVariantKeys.value.has(comboKey(r.attributes)))

    notice.value = `Saved ${rows.length} variant(s)`
    setTimeout(() => notice.value = '', 1500)
  }catch(e){
    vError.value = e?.response?.data?.error || e?.response?.data?.message || e.message || 'Bulk create failed'
  }
}

async function fetchVariants(){
  if (!created.value?.id) return
  try{
    const { data } = await api.get(`/vendor/products/${created.value.id}`)
    const product = data.product || data
    variants.value = Array.isArray(product?.variants) ? product.variants : []
    existingVariantKeys.value = new Set(variants.value.map(keyFromServerVariant))

    if (Array.isArray(product?.tags)) {
      hydrateSelectedTagsFromProduct(product)
    }
  }catch(e){
    console.warn('fetchVariants failed', e?.response?.data || e.message)
  }
}


async function publish(){
  if(!created.value) return
  if (!variants.value.length) {
    error.value = 'Add at least one variant before publishing.'
    return
  }
  busy.value = true
  try{
    await api.post(`/vendor/products/${created.value.id}/publish`)
    router.push({ name: 'vendor.products.show', params: { id: created.value.id } })
  }catch(e){
    error.value = e?.response?.data?.message || e.message || 'Publish failed'
  }finally{ busy.value = false }
}
</script>



<style scoped>
.table-3d th, .table-3d td { border-color: rgba(0,0,0,0.06); }
</style>
