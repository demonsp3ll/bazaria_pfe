<template>
  <div class="max-w-5xl mx-auto p-6">
    <header class="mb-6 flex items-center gap-3">
      <h1 class="text-2xl font-semibold">Tags</h1>
      <button
        class="ml-auto px-4 py-2 rounded-lg bg-black text-white hover:opacity-90"
        @click="openCreate"
      >
        New Tag
      </button>
    </header>

    <!-- List -->
    <div class="border rounded-xl overflow-hidden">
      <table class="min-w-full text-sm">
        <thead class="bg-stone-50">
          <tr>
            <th class="px-4 py-2 text-left">ID</th>
            <th class="px-4 py-2 text-left">Name</th>
            <th class="px-4 py-2 text-left">Slug</th>
            <th class="px-4 py-2 text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="t in rows" :key="t.id" class="border-t">
            <td class="px-4 py-2">{{ t.id }}</td>
            <td class="px-4 py-2">{{ t.name }}</td>
            <td class="px-4 py-2 text-stone-600">{{ t.slug }}</td>
            <td class="px-4 py-2">
              <div class="flex gap-2 justify-end">
                <button class="px-3 py-1 border rounded-lg" @click="openEdit(t)">Edit</button>
                <button class="px-3 py-1 border rounded-lg text-red-600" @click="confirmDelete(t)">Delete</button>
              </div>
            </td>
          </tr>
          <tr v-if="!loading && rows.length === 0">
            <td colspan="4" class="px-4 py-6 text-center text-stone-500">No tags yet.</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Create / Edit Modal -->
    <div
      v-if="showForm"
      class="fixed inset-0 bg-black/30 grid place-items-center z-50"
      @click.self="closeForm"
    >
      <TagForm
        :initial="editing"
        :busy="saving"
        @close="closeForm"
        @submit="submitForm"
      />
    </div>

    <!-- Delete Confirm -->
    <div
      v-if="toDelete"
      class="fixed inset-0 bg-black/30 grid place-items-center z-50"
      @click.self="toDelete = null"
    >
      <div class="bg-white rounded-2xl p-6 w-full max-w-md">
        <h2 class="text-lg font-semibold mb-2">Delete tag</h2>
        <p class="text-sm text-stone-600 mb-4">
          This will permanently delete <b>{{ toDelete.name }}</b>. You sure?
        </p>
        <div class="flex justify-end gap-2">
          <button class="px-4 py-2 border rounded-xl" @click="toDelete = null">Cancel</button>
          <button class="px-4 py-2 rounded-xl bg-red-600 text-white" :disabled="saving" @click="doDelete">
            {{ saving ? 'Deleting…' : 'Delete' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Loading toast -->
    <div v-if="loading" class="fixed bottom-4 right-4 bg-black text-white text-xs px-3 py-2 rounded-lg">
      Loading…
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import TagForm from './TagForm.vue'
import { adminTags } from '@/lib/admintags'

const rows = ref([])
const loading = ref(false)
const saving = ref(false)

const showForm = ref(false)
const editing = ref(null)
const toDelete = ref(null)

async function fetchTags() {
  loading.value = true
  try {

    const data = await adminTags.list()
    rows.value = Array.isArray(data?.data) ? data.data : (Array.isArray(data) ? data : [])
  } catch (e) {
    console.error('Failed to load tags:', e)
    rows.value = []
  } finally {
    loading.value = false
  }
}

function openCreate() {
  editing.value = null
  showForm.value = true
}
function openEdit(tag) {
  editing.value = { ...tag }
  showForm.value = true
}
function closeForm() {
  showForm.value = false
}

async function submitForm(payload) {
  saving.value = true
  try {
    if (editing.value?.id) {
      await adminTags.update(editing.value.id, payload)
    } else {
      await adminTags.create(payload)
    }
    closeForm()
    await fetchTags()
  } catch (e) {
    console.error('Save failed:', e)
  } finally {
    saving.value = false
  }
}

function confirmDelete(t) { toDelete.value = t }
async function doDelete() {
  if (!toDelete.value) return
  saving.value = true
  try {
    await adminTags.destroy(toDelete.value.id)
    toDelete.value = null
    await fetchTags()
  } catch (e) {
    console.error('Delete failed:', e)
  } finally {
    saving.value = false
  }
}

onMounted(fetchTags)
</script>
