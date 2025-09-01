<!-- src/pages/vendor/settings/ShopSEO.vue -->
<template>
  <section class="space-y-8">
    <header>
      <h1 class="text-xl font-medium text-stone-900">Search Engine Optimization</h1>
      <p class="text-stone-600 text-sm">
        Set how your shop appears in search engines and social previews.
      </p>
    </header>

    <form class="card-3d p-5 border rounded-md space-y-5" @submit.prevent="save" novalidate>
      <!-- SEO title -->
      <div>
        <div class="flex items-center justify-between mb-1">
          <label for="seo_title" class="block text-sm text-stone-700">SEO title</label>
          <span
            class="text-xs"
            :class="titleLen > TITLE_MAX ? 'text-red-600' : 'text-stone-500'"
          >{{ titleLen }}/{{ TITLE_MAX }}</span>
        </div>
        <input
          id="seo_title"
          v-model="form.seo_title"
          type="text"
          :maxlength="HARD_CAP_TITLE"
          class="w-full rounded border px-3 py-2"
          placeholder="e.g. Bloom — Handcrafted home decor & gifts"
          :aria-invalid="(titleLen > TITLE_MAX).toString()"
        />
        <p v-if="titleLen > TITLE_MAX" class="text-xs text-red-600 mt-1">
          Keep it under {{ TITLE_MAX }} characters for best results.
        </p>
      </div>

      <!-- SEO description -->
      <div>
        <div class="flex items-center justify-between mb-1">
          <label for="seo_description" class="block text-sm text-stone-700">Meta description</label>
          <span
            class="text-xs"
            :class="descLen > DESC_MAX ? 'text-red-600' : 'text-stone-500'"
          >{{ descLen }}/{{ DESC_MAX }}</span>
        </div>
        <textarea
          id="seo_description"
          v-model="form.seo_description"
          :maxlength="HARD_CAP_DESC"
          rows="4"
          class="w-full rounded border px-3 py-2"
          placeholder="A short, compelling summary of your shop (shows under the title in search results)…"
          :aria-invalid="(descLen > DESC_MAX).toString()"
        ></textarea>
        <p v-if="descLen > DESC_MAX" class="text-xs text-red-600 mt-1">
          Keep it under {{ DESC_MAX }} characters for best results.
        </p>
      </div>

      <!-- Preview -->
      <div class="rounded-md border bg-white p-4">
        <div class="text-xs text-stone-500 mb-2">Preview</div>
        <div class="space-y-0.5">
          <div class="text-[15px] leading-snug text-[#1a0dab] hover:underline">
            {{ previewTitle || 'Your Shop Title — Brand' }}
          </div>
          <div class="text-[#006621] text-xs">
            bazaria.local/shop/{{ shopSlug || 'your-shop' }}
          </div>
          <div class="text-[#545454] text-sm">
            {{ previewDesc || 'Write a concise description so shoppers quickly understand what your store offers.' }}
          </div>
        </div>
      </div>

      <!-- Actions -->
      <div class="flex items-center gap-3 pt-2">
        <button
          type="submit"
          :disabled="saving || invalid || !isDirty"
          class="px-4 py-2 rounded bg-stone-900 text-white hover:bg-stone-800 disabled:opacity-50"
        >
          {{ saving ? 'Saving…' : 'Save SEO' }}
        </button>
        <span v-if="savedTick" class="text-green-700 text-sm">Saved ✓</span>
        <span v-if="error" class="text-red-700 text-sm">{{ error }}</span>
        <span v-if="!invalid && !isDirty && !error" class="text-stone-500 text-sm">No changes</span>
      </div>
    </form>
  </section>
</template>

<script setup>
import { reactive, ref, computed, onMounted } from 'vue'
import api from '@/lib/api'


const TITLE_MAX = 70
const DESC_MAX  = 160

const HARD_CAP_TITLE = 120
const HARD_CAP_DESC  = 320

const form = reactive({
  seo_title: '',
  seo_description: '',
})

const originalJson = ref('')
const error = ref('')
const saving = ref(false)
const savedTick = ref(false)
const shopSlug = ref('')

const titleLen = computed(() => (form.seo_title || '').length)
const descLen  = computed(() => (form.seo_description || '').length)
const invalid  = computed(() => titleLen.value > TITLE_MAX || descLen.value > DESC_MAX)
const isDirty  = computed(() => JSON.stringify(form) !== originalJson.value)

const previewTitle = computed(() => (form.seo_title || '').trim())
const previewDesc  = computed(() => (form.seo_description || '').trim())

onMounted(load)

async function load () {
  error.value = ''
  try {
    const { data } = await api.get('/vendor/shop')
    form.seo_title = data.seo_title || ''
    form.seo_description = data.seo_description || ''
    shopSlug.value = data.shop_slug || ''
    originalJson.value = JSON.stringify(form)
  } catch (e) {
    error.value = e?.response?.data?.message || e.message || 'Failed to load current SEO.'
  }
}

async function save () {
  if (saving.value || invalid.value || !isDirty.value) return
  error.value = ''
  saving.value = true
  savedTick.value = false
  try {
    await api.patch('/vendor/shop/seo', {
      seo_title: form.seo_title || null,
      seo_description: form.seo_description || null,
    })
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
