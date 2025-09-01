<template>
  <div class="bg-white rounded-2xl p-6 w-full max-w-md border">
    <h2 class="text-lg font-semibold mb-4">
      {{ initial?.id ? 'Edit tag' : 'New tag' }}
    </h2>

    <form class="space-y-4" @submit.prevent="submit">
      <div>
        <label class="block text-sm mb-1">Name</label>
        <input
          v-model="form.name"
          type="text"
          class="w-full border rounded-lg px-3 py-2"
          required
        />
      </div>

      <div>
        <label class="block text-sm mb-1">Slug (optional)</label>
        <input
          v-model="form.slug"
          type="text"
          class="w-full border rounded-lg px-3 py-2"
          placeholder="auto from name if blank"
        />
      </div>

      <div class="flex justify-end gap-2 pt-2">
        <button type="button" class="px-4 py-2 border rounded-xl" @click="$emit('close')">
          Cancel
        </button>
        <button type="submit" class="px-4 py-2 rounded-xl bg-black text-white" :disabled="busy">
          {{ busy ? 'Saving…' : 'Save' }}
        </button>
      </div>
    </form>
  </div>
</template>

<script setup>
import { reactive, watch } from 'vue'

const props = defineProps({
  initial: { type: Object, default: null },
  busy: { type: Boolean, default: false },
})
const emit = defineEmits(['close', 'submit'])

const form = reactive({ name: '', slug: '' })

watch(
  () => props.initial,
  (v) => {
    form.name = v?.name ?? ''
    form.slug = v?.slug ?? ''
  },
  { immediate: true }
)

function submit() {
  const payload = {
    name: (form.name || '').trim(),
    slug: (form.slug || '').trim() || undefined,
  }
  emit('submit', payload)
}
</script>
