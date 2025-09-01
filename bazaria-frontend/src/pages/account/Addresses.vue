<template>
  <section class="max-w-5xl mx-auto p-6">
    <div class="card-3d p-6">
      <div class="flex items-center justify-between mb-4">
        <h1 class="text-xl font-semibold">Your addresses</h1>
        <button class="bg-blue-500 text-white rounded-md px-4 py-2 hover:bg-blue-600" @click="startCreate">Add address</button>
      </div>

      <div v-if="loading" class="text-sm text-neutral-600">Loading…</div>
      <div v-else-if="!addresses.length" class="text-sm text-neutral-700">No addresses yet.</div>

      <ul v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <li v-for="a in addresses" :key="a.id" class="rounded border p-4">
          <div class="flex items-start justify-between gap-3">
            <div>
              <div class="text-sm font-medium">
                <span v-if="a.label" class="mr-2">{{ a.label }}</span>
                <span v-if="a.is_default" class="inline-block text-xs px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 align-middle">Default</span>
              </div>
              <div class="text-sm mt-1 font-medium">{{ a.full_name }}</div>
              <div class="text-sm text-neutral-600">{{ a.phone || '—' }}</div>

              <div class="text-sm mt-2">
                <div>{{ a.line1 }}</div>
                <div v-if="a.line2">{{ a.line2 }}</div>
                <div>{{ a.city }} <span v-if="a.region">, {{ a.region }}</span> <span v-if="a.postal_code"> {{ a.postal_code }}</span></div>
                <div class="uppercase text-neutral-600">{{ a.country_code }}</div>
              </div>
            </div>

            <div class="flex flex-col gap-2">
              <button class="bg-gray-200 text-gray-800 rounded-md px-3 py-1 text-sm hover:bg-gray-300" @click="startEdit(a)">Edit</button>
              <button class="bg-gray-200 text-gray-800 rounded-md px-3 py-1 text-sm hover:bg-gray-300" :disabled="a.is_default || busyId===a.id" @click="makeDefault(a)">
                <span v-if="busyId===a.id && action==='default'">Setting…</span>
                <span v-else>Make default</span>
              </button>
              <button class="bg-red-600 text-white rounded-md px-3 py-1 text-sm hover:bg-red-700" :disabled="busyId===a.id" @click="remove(a)">
                <span v-if="busyId===a.id && action==='delete'">Deleting…</span>
                <span v-else>Delete</span>
              </button>
            </div>
          </div>
        </li>
      </ul>

      <!-- Drawer-ish form -->
      <div v-if="showForm" class="mt-6 rounded border p-4 bg-neutral-50">
        <h2 class="text-lg font-semibold mb-3">{{ editingId ? 'Edit address' : 'New address' }}</h2>
        <form class="grid grid-cols-1 sm:grid-cols-2 gap-3" @submit.prevent="save">
          <div>
            <label class="text-xs text-neutral-600">Label</label>
            <input v-model.trim="form.label" class="w-full rounded border px-3 py-2" placeholder="Home / Work" />
          </div>
          <div>
            <label class="text-xs text-neutral-600">Full name</label>
            <input v-model.trim="form.full_name" class="w-full rounded border px-3 py-2" required />
          </div>

          <div>
            <label class="text-xs text-neutral-600">Phone</label>
            <input v-model.trim="form.phone" class="w-full rounded border px-3 py-2" />
          </div>
          <div>
            <label class="text-xs text-neutral-600">Country (ISO 2)</label>
            <input v-model.trim="form.country_code" class="w-full rounded border px-3 py-2 uppercase" maxlength="2" required />
          </div>

          <div class="sm:col-span-2">
            <label class="text-xs text-neutral-600">Address line 1</label>
            <input v-model.trim="form.line1" class="w-full rounded border px-3 py-2" required />
          </div>
          <div class="sm:col-span-2">
            <label class="text-xs text-neutral-600">Address line 2</label>
            <input v-model.trim="form.line2" class="w-full rounded border px-3 py-2" />
          </div>

          <div>
            <label class="text-xs text-neutral-600">City</label>
            <input v-model.trim="form.city" class="w-full rounded border px-3 py-2" required />
          </div>
          <div>
            <label class="text-xs text-neutral-600">Region/State</label>
            <input v-model.trim="form.region" class="w-full rounded border px-3 py-2" />
          </div>
          <div>
            <label class="text-xs text-neutral-600">Postal code</label>
            <input v-model.trim="form.postal_code" class="w-full rounded border px-3 py-2" />
          </div>
          <div class="flex items-center gap-2">
            <input id="is_default" type="checkbox" v-model="form.is_default" />
            <label for="is_default" class="text-sm">Set as default</label>
          </div>

          <div v-if="err" class="sm:col-span-2 text-red-700 bg-red-50 border border-red-200 rounded p-3 text-sm whitespace-pre-wrap">{{ err }}</div>
          <div v-if="ok" class="sm:col-span-2 text-green-700 bg-green-50 border border-green-200 rounded p-3 text-sm">{{ ok }}</div>

          <div class="sm:col-span-2 mt-2 flex gap-2">
            <button type="submit" class="bg-blue-500 text-white rounded-md px-4 py-2 hover:bg-blue-600" :disabled="saving">
              <span v-if="saving">Saving…</span>
              <span v-else>Save</span>
            </button>
            <button type="button" class="bg-gray-200 text-gray-800 rounded-md px-4 py-2 text-sm hover:bg-gray-300" :disabled="saving" @click="cancelForm">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import api from '@/lib/api'

const loading = ref(true)
const saving = ref(false)
const busyId = ref(null)
const action = ref('')
const err = ref('')
const ok = ref('')

const addresses = ref([])

const showForm = ref(false)
const editingId = ref(null)
const form = reactive({
  label: '', full_name: '', phone: '',
  line1: '', line2: '', city: '', region: '',
  postal_code: '', country_code: 'MA', is_default: false,
})

function resetForm() {
  editingId.value = null
  Object.assign(form, {
    label:'', full_name:'', phone:'',
    line1:'', line2:'', city:'', region:'',
    postal_code:'', country_code:'MA', is_default:false,
  })
  err.value = ''; ok.value = ''
}

function startCreate() {
  resetForm()
  showForm.value = true
}

function startEdit(a) {
  editingId.value = a.id
  Object.assign(form, {
    label: a.label || '',
    full_name: a.full_name || '',
    phone: a.phone || '',
    line1: a.line1 || '',
    line2: a.line2 || '',
    city: a.city || '',
    region: a.region || '',
    postal_code: a.postal_code || '',
    country_code: (a.country_code || 'MA').toUpperCase(),
    is_default: !!a.is_default,
  })
  err.value = ''; ok.value = ''
  showForm.value = true
}

function cancelForm() {
  if (saving.value) return
  showForm.value = false
  resetForm()
}

async function load() {
  loading.value = true; err.value = ''; ok.value = ''
  try {
    const { data } = await api.get('/buyer/addresses')
    addresses.value = Array.isArray(data) ? data : []
  } catch (e) {
    err.value = e?.response?.data?.message || e?.message || 'Failed to load addresses'
  } finally {
    loading.value = false
  }
}

async function save() {
  if (saving.value) return
  saving.value = true; err.value = ''; ok.value = ''
  try {
    const payload = { ...form, country_code: (form.country_code || '').toUpperCase() }
    if (editingId.value) {
      const { data } = await api.patch(`/buyer/addresses/${editingId.value}`, payload)
      ok.value = data?.message || 'Address updated'
    } else {
      const { data } = await api.post('/buyer/addresses', payload)
      ok.value = data?.message || 'Address created'
    }
    await load()
    showForm.value = false
    resetForm()
  } catch (e) {
    err.value = e?.response?.data?.message || e?.message || 'Failed to save address'
  } finally {
    saving.value = false
  }
}

async function remove(a) {
  if (!confirm('Delete this address?')) return
  busyId.value = a.id; action.value = 'delete'
  try {
    await api.delete(`/buyer/addresses/${a.id}`)
    await load()
  } catch (e) {
    alert(e?.response?.data?.message || e?.message || 'Failed to delete')
  } finally {
    busyId.value = null; action.value = ''
  }
}

async function makeDefault(a) {
  busyId.value = a.id; action.value = 'default'
  try {
    await api.patch(`/buyer/addresses/${a.id}/default`)
    await load()
  } catch (e) {
    alert(e?.response?.data?.message || e?.message || 'Failed to set default')
  } finally {
    busyId.value = null; action.value = ''
  }
}

onMounted(load)
</script>
