<!-- src/pages/vendor/settings/ShopVacation.vue -->
<template>
  <section class="space-y-8">
    <header>
      <h1 class="text-xl font-medium text-stone-900">Vacation</h1>
      <p class="text-stone-600 text-sm">
        Pause your shop temporarily. While on vacation, your shop page shows a message to buyers.
      </p>
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <!-- Form -->
      <form class="lg:col-span-2 card-3d p-5 border rounded-md" @submit.prevent="save" novalidate>
        <div class="flex items-center justify-between">
          <div>
            <h2 class="text-base font-medium text-stone-900">Vacation mode</h2>
            <p class="text-xs text-stone-500 mt-0.5">
              Toggle to show a notice on your public shop page.
            </p>
          </div>

          <label class="inline-flex items-center gap-2 cursor-pointer select-none">
            <input type="checkbox" v-model="form.is_vacation" class="peer sr-only" />
            <span
              class="w-10 h-6 rounded-full border relative transition
                     border-stone-300 bg-stone-200
                     peer-checked:bg-emerald-500 peer-checked:border-emerald-600"
            >
              <span
                class="absolute top-0.5 left-0.5 w-5 h-5 rounded-full bg-white shadow
                       transition-transform peer-checked:translate-x-4"
              ></span>
            </span>
            <span class="text-sm text-stone-800">{{ form.is_vacation ? 'On' : 'Off' }}</span>
          </label>
        </div>

        <div class="mt-5">
          <label class="block text-sm text-stone-700 mb-1">Vacation message</label>
          <textarea
            v-model.trim="form.vacation_message"
            rows="4"
            :maxlength="maxLen"
            class="w-full rounded border px-3 py-2"
            placeholder="We’re away right now, but we’ll be back on Sept 5. Orders placed will ship after we return."
          ></textarea>
          <div class="mt-1 text-xs text-stone-500">
            {{ remaining }} characters left
          </div>
        </div>

        <div class="mt-6 flex items-center gap-3">
          <button
            type="submit"
            :disabled="saving || !isDirty"
            class="px-4 py-2 rounded bg-stone-900 text-white hover:bg-stone-800 disabled:opacity-50"
          >
            {{ saving ? 'Saving…' : 'Save changes' }}
          </button>
          <span v-if="savedTick" class="text-green-700 text-sm">Saved ✓</span>
          <span v-if="error" class="text-red-700 text-sm">{{ error }}</span>
          <span v-if="!isDirty && !error" class="text-stone-500 text-sm">No changes</span>
        </div>
      </form>

      <!-- Preview / meta -->
      <aside class="card-3d p-5 border rounded-md space-y-4">
        <h3 class="text-base font-medium text-stone-900">Public preview</h3>

        <div class="text-sm">
          <div class="text-stone-500">Status</div>
          <div class="mt-1">
            <span
              v-if="form.is_vacation"
              class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200"
            >Vacation (On)</span>
            <span
              v-else
              class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200"
            >Active</span>
          </div>
        </div>

        <div class="text-sm">
          <div class="text-stone-500">Public URL</div>
          <div class="mt-1 flex items-center gap-2">
            <RouterLink
              v-if="shopSlug"
              :to="{ name: 'public.shop.show', params: { slug: shopSlug } }"
              class="text-stone-900 underline"
              target="_blank"
            >
              /shop/{{ shopSlug }}
            </RouterLink>
            <span v-else class="text-stone-500">—</span>
          </div>
        </div>
      </aside>
    </div>
  </section>
</template>

<script setup>
import { reactive, ref, computed, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import api from '@/lib/api'

const form = reactive({
  is_vacation: false,
  vacation_message: '',
})

const shopSlug = ref('')
const saving = ref(false)
const savedTick = ref(false)
const error = ref('')
const originalJson = ref('')

const maxLen = 300
const remaining = computed(() => Math.max(0, maxLen - (form.vacation_message?.length || 0)))
const isDirty = computed(() => JSON.stringify(form) !== originalJson.value)

onMounted(load)

async function load () {
  error.value = ''
  try {
    const { data } = await api.get('/vendor/shop')
    form.is_vacation = Boolean(data.is_vacation)
    form.vacation_message = data.vacation_message || ''
    shopSlug.value = data.shop_slug || ''
    originalJson.value = JSON.stringify(form)
  } catch (e) {
    error.value = e?.response?.data?.message || e.message || 'Failed to load shop.'
  }
}

async function save () {
  if (saving.value || !isDirty.value) return
  saving.value = true
  error.value = ''
  savedTick.value = false

  try {
    await api.patch('/vendor/shop', {
      is_vacation: !!form.is_vacation,
      vacation_message: form.vacation_message || null,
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
