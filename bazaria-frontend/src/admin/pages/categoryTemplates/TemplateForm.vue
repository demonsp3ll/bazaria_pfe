<!-- File: src/admin/pages/categoryTemplates/TemplateForm.vue -->
<template>
  <div class="bg-white rounded-2xl w-full max-w-5xl grid lg:grid-cols-[1fr,420px] h-[80vh] overflow-hidden">
    <!-- Builder -->
    <section class="p-6 overflow-y-auto">
      <h2 class="text-lg font-semibold mb-4">
        {{ initial?.id ? 'Edit Template' : 'New Template' }}
      </h2>

      <form @submit.prevent="submit" class="space-y-4">
        <!-- Name -->
        <div>
          <label class="block text-sm mb-1">Template name *</label>
          <input v-model="form.template_name" class="w-full border rounded px-3 py-2" required />
        </div>

        <!-- Category -->
        <div>
          <label class="block text-sm mb-1">Category *</label>
          <select v-model="form.category_id" class="w-full border rounded px-3 py-2" required>
            <option v-for="c in categoryOptions" :key="c.value" :value="c.value">
              {{ c.label }}
            </option>
          </select>
        </div>

        <!-- Fields builder -->
        <div>
          <div class="flex items-baseline justify-between">
            <label class="block text-sm font-medium mb-2">Fields</label>
            <button type="button" class="btn-3d px-3 py-1" @click="addField">+ Add Field</button>
          </div>

          <div v-for="(f, i) in form.fields" :key="i" class="border rounded-lg p-3 mb-2 space-y-2">
            <div class="grid grid-cols-2 gap-2">
              <input v-model.trim="f.key" placeholder="key (e.g., color)" class="border rounded px-2 py-1" />
              <input v-model.trim="f.label" placeholder="Label (optional)" class="border rounded px-2 py-1" />
            </div>

            <div class="grid grid-cols-2 gap-2">
              <select v-model="f.type" class="border rounded px-2 py-1">
                <option value="string">String</option>
                <option value="enum">Enum (select)</option>
                <option value="select">Select</option>
                <option value="multi_select">Multi Select</option>
                <option value="number">Number</option>
                <option value="boolean">Boolean</option>
              </select>
              <label class="inline-flex items-center gap-2 text-sm">
                <input type="checkbox" v-model="f.required" />
                Required
              </label>
            </div>

            <!-- Number config -->
            <div v-if="f.type === 'number'" class="grid grid-cols-3 gap-2">
              <input v-model.number="f.min" type="number" step="any" placeholder="Min" class="border rounded px-2 py-1" />
              <input v-model.number="f.max" type="number" step="any" placeholder="Max" class="border rounded px-2 py-1" />
              <input v-model.number="f.step" type="number" step="any" placeholder="Step" class="border rounded px-2 py-1" />
            </div>

            <!-- Variant axis toggle -->
            <label class="inline-flex items-center gap-2 text-sm">
              <input type="checkbox" v-model="f.variant_axis" />
              Use as Variant Axis
            </label>
            <p v-if="f.variant_axis && !isSelectableType(f.type)" class="text-xs text-amber-700">
              Axes must be <code>select</code>/<code>enum</code>. I’ll coerce it on save.
            </p>

            <!-- Options editor when select/multi_select OR axis -->
            <div v-if="isSelectableType(f.type) || f.variant_axis">
              <label class="block text-sm mb-1">Options (comma separated)</label>
              <input v-model="f._options" class="w-full border rounded px-2 py-1" placeholder="e.g., XS,S,M,L,XL" />
              <p class="text-xs text-stone-500 mt-1">
                Required for <code>select</code>/<code>multi_select</code> and all variant axes.
              </p>
            </div>

            <button type="button" class="text-xs text-red-600 underline" @click="removeField(i)">
              Remove field
            </button>
          </div>
        </div>

        <!-- Errors -->
        <div v-if="errors.length" class="rounded-lg border border-red-200 bg-red-50 p-3">
          <ul class="list-disc list-inside text-red-700 text-sm space-y-1">
            <li v-for="(e, idx) in errors" :key="idx">{{ e }}</li>
          </ul>
        </div>

        <div class="flex justify-end gap-2">
          <button type="button" class="px-4 py-2 border rounded" @click="$emit('close')">Cancel</button>
          <button type="submit" class="px-4 py-2 rounded bg-black text-white disabled:opacity-50" :disabled="busy">
            {{ busy ? 'Saving…' : 'Save Template' }}
          </button>
        </div>
      </form>
    </section>

    <!-- Live JSON Preview -->
    <aside class="border-l bg-stone-50 p-4 overflow-y-auto">
      <div class="flex items-center justify-between mb-2">
        <h3 class="text-sm font-semibold">Preview JSON (flat map)</h3>
        <div class="flex items-center gap-2">
          <button type="button" class="text-xs underline" @click="copyJson" :disabled="!previewJson">Copy</button>
          <button type="button" class="text-xs underline" @click="downloadJson" :disabled="!previewJson">Download</button>
        </div>
      </div>
      <p class="text-xs text-stone-600 mb-2">
        This is exactly what will be saved in <code>specification_fields</code>.
      </p>
      <pre class="text-xs leading-relaxed whitespace-pre-wrap break-words border rounded-md bg-white p-3">{{ previewJson }}</pre>
    </aside>
  </div>
</template>

<script setup>
import { reactive, computed, ref } from 'vue'

const props = defineProps({
  initial: Object,
  busy: Boolean,
  categoryOptions: Array,
})
const emit = defineEmits(['submit','close'])

const errors = ref([])

const form = reactive({
  template_name: props.initial?.template_name || '',
  category_id:
    props.initial?.category_id ??
    (Array.isArray(props.categoryOptions) && props.categoryOptions.length
      ? props.categoryOptions[0].value
      : ''),
  fields: [],
})

;(function hydrateFromInitial() {
  let parsed = props.initial?.specification_fields
  if (!parsed) return
  if (typeof parsed === 'string') {
    try { parsed = JSON.parse(parsed) } catch { parsed = null }
  }
  if (!parsed || typeof parsed !== 'object') return

  const isCanonical = !!(parsed.shared_fields || parsed.variant_axes || parsed.category)
  if (isCanonical) {
    const shared = parsed.shared_fields || {}
    const axes = parsed.variant_axes || {}
    const rows = []

    for (const [key, cfg] of Object.entries(shared)) {
      rows.push({
        key,
        label: cfg.label || key,
        type: normalizeToEditorType(cfg.type),
        required: !!cfg.required,
        variant_axis: !!axes[key],
        _options: Array.isArray(cfg.options) ? cfg.options.join(',') : '',
        min: isFiniteNum(cfg.min) ? cfg.min : undefined,
        max: isFiniteNum(cfg.max) ? cfg.max : undefined,
        step: isFiniteNum(cfg.step) ? cfg.step : undefined,
      })
    }
    for (const [k, ax] of Object.entries(axes)) {
      if (!rows.find(r => r.key === k)) {
        rows.push({
          key: k,
          label: k,
          type: 'enum',
          required: false,
          variant_axis: true,
          _options: Array.isArray(ax.options) ? ax.options.join(',') : '',
        })
      }
    }
    form.fields = rows
    return
  }

  const rows = []
  for (const [key, cfg] of Object.entries(parsed)) {
    if (!cfg || typeof cfg !== 'object') continue
    rows.push({
      key,
      label: cfg.label || key,
      type: normalizeToEditorType(cfg.type),
      required: !!cfg.required,
      variant_axis: !!cfg.variant_axis,
      _options: Array.isArray(cfg.options) ? cfg.options.join(',') : '',
      min: isFiniteNum(cfg.min) ? cfg.min : undefined,
      max: isFiniteNum(cfg.max) ? cfg.max : undefined,
      step: isFiniteNum(cfg.step) ? cfg.step : undefined,
    })
  }
  form.fields = rows
})()

function normalizeToEditorType(t) {
  const raw = String(t || 'string').toLowerCase()
  if (raw === 'select' || raw === 'enum') return 'enum'
  if (raw === 'multi_select') return 'multi_select'
  if (raw === 'boolean' || raw === 'bool' || raw === 'checkbox') return 'boolean'
  if (['number','numeric','integer','int','decimal'].includes(raw)) return 'number'
  return 'string'
}
function exportType(t) {
  return t === 'enum' ? 'select' : t
}
function isFiniteNum(v) {
  return typeof v === 'number' && Number.isFinite(v)
}
function isSelectableType(t) {
  return t === 'enum' || t === 'select' || t === 'multi_select'
}

function addField(){
  form.fields.push({ key:'', label:'', type:'string', required:false, variant_axis:false, _options:'', min:undefined, max:undefined, step:undefined })
}
function removeField(i){ form.fields.splice(i,1) }

function buildFlatSpec() {
  const newErrors = []
  const out = {}
  const seen = new Set()

  if (!form.template_name?.trim()) newErrors.push('Template name is required.')
  if (!form.category_id && form.category_id !== 0) newErrors.push('Category is required.')

  for (const f of form.fields) {
    const key = (f.key || '').trim()
    if (!key) continue
    if (seen.has(key)) { newErrors.push(`Duplicate field key: "${key}".`); continue }
    seen.add(key)

    let type = exportType(f.type)
    if (!['string','select','multi_select','number','boolean'].includes(type)) {
      newErrors.push(`Unsupported type for "${key}".`); continue
    }

    let opts = (f._options || '')
      .split(',')
      .map(s => s.trim())
      .filter(Boolean)

    if ((type === 'select' || type === 'multi_select') && opts.length === 0) {
      newErrors.push(`Field "${key}" requires options.`)
    }
    if (f.variant_axis && opts.length === 0) {
      newErrors.push(`Variant axis "${key}" must provide options.`)
    }

    if (f.variant_axis && type !== 'select') {
      type = 'select'
    }

    const entry = { type, required: !!f.required }
    if ((type === 'select' || type === 'multi_select') && opts.length) entry.options = opts

    if (type === 'number') {
      if (isFiniteNum(f.min)) entry.min = Number(f.min)
      if (isFiniteNum(f.max)) entry.max = Number(f.max)
      if (isFiniteNum(f.step)) entry.step = Number(f.step)
    }

    if (f.variant_axis) {
      entry.variant_axis = true
      entry.code_map = buildCodeMap(opts)
    }

    out[key] = entry
  }

  if (Object.keys(out).length === 0) newErrors.push('Add at least one field.')
  errors.value = newErrors
  return { flat: out, ok: newErrors.length === 0 }
}

const previewJson = computed(() => {
  const { flat } = buildFlatSpec()
  try { return JSON.stringify(flat, null, 2) } catch { return '' }
})

async function copyJson() {
  try { await navigator.clipboard.writeText(previewJson.value || '') } catch {}
}
function downloadJson() {
  const blob = new Blob([previewJson.value || ''], { type: 'application/json' })
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = (form.template_name?.trim() || 'template') + '.json'
  document.body.appendChild(a); a.click(); a.remove()
  URL.revokeObjectURL(url)
}

function submit(){
  const { flat, ok } = buildFlatSpec()
  if (!ok) return
  emit('submit', {
    template_name: form.template_name,
    category_id: form.category_id,
    specification_fields: flat,
  })
}

function buildCodeMap(options = []) {
  const map = {}
  for (const opt of options) {
    if (/^\d+$/.test(opt)) { map[opt] = String(opt).padStart(2,'0'); continue }
    const parts = String(opt).split(/\s+/).map(w => w.replace(/[^a-z0-9]/ig,'').slice(0,3).toUpperCase())
    const code = parts.join('').slice(0,3) || opt.toUpperCase().slice(0,3)
    map[opt] = code
  }
  return map
}
</script>
