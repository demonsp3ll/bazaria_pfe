<template>
  <div class="bg-white rounded-2xl p-6 w-full max-w-md border">
    <h2 class="text-lg font-semibold mb-4">
      {{ isEditing ? 'Edit category' : 'New category' }}
    </h2>

    <form class="space-y-4" @submit.prevent="onSubmit">
      <!-- Name -->
      <div>
        <label class="block text-sm mb-1">Name</label>
        <input
          v-model.trim="form.name"
          type="text"
          class="w-full border rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
          required
          :disabled="isBusy"
        />
      </div>

      <!-- Slug -->
      <div>
        <label class="block text-sm mb-1">Slug (optional)</label>
        <input
          v-model.trim="form.slug"
          type="text"
          class="w-full border rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
          placeholder="auto from name if blank"
          :disabled="isBusy"
          @input="slugTouched = true"
        />
        <p class="text-xs text-gray-500 mt-1">Leave blank to auto-generate from name (only for new categories).</p>
      </div>

      <!-- Description -->
      <div>
        <label class="block text-sm mb-1">Description</label>
        <textarea
          v-model.trim="form.description"
          class="w-full border rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
          rows="3"
          :disabled="isBusy"
        ></textarea>
      </div>

      <!-- Parent -->
      <div>
        <label class="block text-sm mb-1">Parent</label>
        <select
          v-model="form.parent_id"
          class="w-full border rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
          :disabled="isBusy"
        >
          <option
            v-for="opt in mergedParentOptions"
            :key="opt.value === null ? 'root' : opt.value"
            :value="opt.value"
          >
            {{ opt.label }}
          </option>
        </select>
      </div>

      <!-- Active -->
      <div class="flex items-center gap-2">
        <input id="is_active" type="checkbox" v-model="form.is_active" :disabled="isBusy" />
        <label for="is_active" class="text-sm">Active</label>
      </div>

      <!-- Actions -->
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" class="px-4 py-2 border rounded-xl hover:bg-gray-50" @click="$emit('close')" :disabled="isBusy">
          Cancel
        </button>
        <button type="submit" class="px-4 py-2 rounded-xl bg-black text-white disabled:opacity-50" :disabled="isBusy">
          {{ isBusy ? 'Saving…' : 'Save' }}
        </button>
      </div>
    </form>
  </div>
</template>

<script setup>
import { reactive, watch, computed, ref } from 'vue'

const props = defineProps({

  initial: { type: Object, default: null },


  parents: { type: Array, default: () => [] },
  parentOptions: { type: Array, default: () => [] },


  saving: { type: Boolean, default: false },
  busy: { type: Boolean, default: false },
})

const emit = defineEmits(['close', 'submit'])

const isBusy = computed(() => props.saving || props.busy)
const isEditing = computed(() => Boolean(props.initial?.id))


const mergedParentOptions = computed(() => {
  const list = (props.parents && props.parents.length) ? props.parents : props.parentOptions

  const hasRoot = list.some(o => o.value === null)
  const base = hasRoot ? list : [{ value: null, label: '— Root —' }, ...list]
  return base
})

const form = reactive({
  name: '',
  slug: '',
  description: '',
  parent_id: null,
  is_active: true,
})

const slugTouched = ref(false)


watch(
  () => props.initial,
  (v) => {
    form.name = v?.name ?? ''
    form.slug = v?.slug ?? ''
    form.description = v?.description ?? ''
    form.parent_id = (v?.parent_id ?? null)
    form.is_active = (typeof v?.is_active === 'boolean') ? v.is_active : true
    slugTouched.value = !!(v?.slug)
  },
  { immediate: true }
)


watch(
  () => form.name,
  (val) => {
    if (!isEditing.value && !slugTouched.value && (!form.slug || form.slug.trim() === '')) {
      form.slug = slugify(val || '')
    }
  }
)

function slugify(s) {
  return (s || '')
    .toString()
    .normalize('NFKD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '')
}

function onSubmit() {

  const payload = {
    name: form.name?.trim() || '',
    slug: (form.slug?.trim() || null),
    description: form.description?.trim() || '',
    parent_id: form.parent_id ?? null,
    is_active: !!form.is_active,
  }


  if (!isEditing.value && !payload.slug) {
    delete payload.slug
  }

  emit('submit', payload)
}
</script>
