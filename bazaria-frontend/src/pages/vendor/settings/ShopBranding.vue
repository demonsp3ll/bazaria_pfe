<template>
  <section class="space-y-8">
    <header>
      <h1 class="text-xl font-medium text-stone-900">Branding</h1>
      <p class="text-stone-600 text-sm">Upload your shop logo and banner. Changes appear on your public shop page.</p>
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <!-- Logo -->
      <div class="card-3d p-5 border rounded-md">
        <h2 class="text-base font-medium text-stone-900">Logo</h2>
        <p class="text-xs text-stone-500 mt-1">Recommended: square, ≥ 256×256, PNG/JPG/WebP.</p>

        <div class="mt-4 flex items-center gap-4">
          <div class="relative h-24 w-24 rounded-lg border bg-white overflow-hidden">
            <img
              :src="logoPreview || logoUrl || PLACEHOLDER"
              alt="Shop logo"
              class="absolute inset-0 w-full h-full object-cover"
              @error="e => e.target.src = PLACEHOLDER"
            />
            <div v-if="!logoPreview && !logoUrl" class="absolute inset-0 grid place-items-center text-stone-400 text-xs">No logo</div>
          </div>

          <div class="flex flex-col gap-2">
            <div class="flex items-center gap-2">
              <button
                class="px-3 py-2 rounded border bg-white hover:bg-stone-50 text-sm disabled:opacity-50"
                :disabled="busyLogo"
                @click="pickLogo"
                type="button"
              >
                {{ busyLogo ? 'Uploading…' : 'Upload logo' }}
              </button>
              <button
                v-if="logoPreview"
                class="px-3 py-2 rounded border text-sm"
                :disabled="busyLogo"
                @click="cancelLogo"
                type="button"
              >
                Cancel
              </button>
            </div>
            <p v-if="errorLogo" class="text-xs text-red-700">{{ errorLogo }}</p>
          </div>
        </div>

        <input
          ref="logoInput"
          class="sr-only"
          type="file"
          accept="image/png,image/jpeg,image/webp"
          :disabled="busyLogo"
          @change="onLogoSelected"
        />
      </div>

      <!-- Banner -->
      <div class="card-3d p-5 border rounded-md lg:col-span-2">
        <h2 class="text-base font-medium text-stone-900">Banner</h2>
        <p class="text-xs text-stone-500 mt-1">Recommended: ≥ 1200×400, PNG/JPG/WebP.</p>

        <div class="mt-4 relative h-40 sm:h-48 md:h-56 w-full rounded-lg border bg-white overflow-hidden">
          <img
            :src="bannerPreview || bannerUrl || PLACEHOLDER"
            alt="Shop banner"
            class="absolute inset-0 w-full h-full object-cover"
            @error="e => e.target.src = PLACEHOLDER"
          />
          <div v-if="!bannerPreview && !bannerUrl" class="absolute inset-0 grid place-items-center text-stone-400 text-sm">No banner</div>
        </div>

        <div class="mt-4 flex items-center gap-2">
          <button
            class="px-3 py-2 rounded border bg-white hover:bg-stone-50 text-sm disabled:opacity-50"
            :disabled="busyBanner"
            @click="pickBanner"
            type="button"
          >
            {{ busyBanner ? 'Uploading…' : 'Upload banner' }}
          </button>
          <button
            v-if="bannerPreview"
            class="px-3 py-2 rounded border text-sm"
            :disabled="busyBanner"
            @click="cancelBanner"
            type="button"
          >
            Cancel
          </button>
          <p v-if="errorBanner" class="text-xs text-red-700 ml-2">{{ errorBanner }}</p>
        </div>

        <input
          ref="bannerInput"
          class="sr-only"
          type="file"
          accept="image/png,image/jpeg,image/webp"
          :disabled="busyBanner"
          @change="onBannerSelected"
        />
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue'
import api from '@/lib/api'

const logoInput = ref(null)
const bannerInput = ref(null)

const logoUrl = ref('')
const bannerUrl = ref('')

const logoPreview = ref('')
const bannerPreview = ref('')

const busyLogo = ref(false)
const busyBanner = ref(false)

const errorLogo = ref('')
const errorBanner = ref('')

const PLACEHOLDER =
  'data:image/svg+xml;utf8,' +
  encodeURIComponent(
    `<svg xmlns="http:
       <rect width="100%" height="100%" fill="#EEE"/>
       <text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" font-family="sans-serif" font-size="18" fill="#777">No Image</text>
     </svg>`
  )

function normalizeUrl(u) {
  if (!u) return ''
  if (u.startsWith('data:') || /^https?:\/\//i.test(u)) return u
  if (u.startsWith('/')) return u
  const base = (import.meta.env.VITE_API_URL || window.location.origin).replace(/\/$/, '')
  return `${base}/${u.replace(/^\/+/, '')}`
}

function withBust(u) {
  if (!u || u.startsWith('data:')) return u
  const sep = u.includes('?') ? '&' : '?'
  return `${u}${sep}v=${Date.now()}`
}

function explain422(e) {
  const d = e?.response?.data
  if (d?.errors) {
    try { return Object.values(d.errors).flat().join(' | ') } catch {}
  }
  return d?.message || e.message || 'Upload failed.'
}

onMounted(loadShop)
onBeforeUnmount(() => {
  revoke(logoPreview.value)
  revoke(bannerPreview.value)
})

function revoke(url) {
  try { if (url && url.startsWith('blob:')) URL.revokeObjectURL(url) } catch {}
}

async function loadShop() {
  try {
    const { data } = await api.get('/vendor/shop')
    logoUrl.value = normalizeUrl(data.logo_url || data.shop_logo || data.logo || '')
    bannerUrl.value = normalizeUrl(data.banner_url || data.shop_banner || data.banner || '')
  } catch {
    // non-fatal
  }
}

function pickLogo()   { if (!busyLogo.value)   logoInput.value?.click() }
function pickBanner() { if (!busyBanner.value) bannerInput.value?.click() }

function cancelLogo()   { revoke(logoPreview.value); logoPreview.value = ''; errorLogo.value = '' }
function cancelBanner() { revoke(bannerPreview.value); bannerPreview.value = ''; errorBanner.value = '' }


function validateImage(file, { maxMB, minW, minH, types }) {
  if (!file) return Promise.resolve('No file selected.')
  if (file.type === 'image/heic' || /\.heic$/i.test(file.name)) {
    return Promise.resolve('HEIC not supported. Please upload PNG/JPEG/WebP.')
  }
  if (types && !types.includes(file.type)) return Promise.resolve('Unsupported format. Use PNG, JPG, or WebP.')
  const mb = file.size / (1024 * 1024)
  if (maxMB && mb > maxMB) return Promise.resolve(`File too large (${mb.toFixed(2)}MB). Max ${maxMB}MB.`)

  return new Promise(resolve => {
    const img = new Image()
    const url = URL.createObjectURL(file)
    img.onload = () => {
      URL.revokeObjectURL(url)
      if (minW && img.width < minW) return resolve(`Image too small. Needs at least ${minW}×${minH || minW}.`)
      if (minH && img.height < minH) return resolve(`Image too small. Needs at least ${minW || minH}×${minH}.`)
      resolve(null)
    }
    img.onerror = () => { URL.revokeObjectURL(url); resolve('Could not read the image.') }
    img.src = url
  })
}


async function onLogoSelected(e) {
  const file = e.target.files?.[0]
  if (!file) return
  errorLogo.value = ''

  const err = await validateImage(file, {
    maxMB: 4,
    minW: 256,
    minH: 256,
    types: ['image/png', 'image/jpeg', 'image/webp'],
  })
  if (err) { errorLogo.value = err; return }

  revoke(logoPreview.value)
  logoPreview.value = URL.createObjectURL(file)
  await uploadLogo(file)
}

async function uploadLogo(file) {
  if (busyLogo.value) return
  busyLogo.value = true
  try {
    const fd = new FormData()
    fd.set('logo', file, file.name)
    const { data } = await api.post('/vendor/shop/logo', fd)
    const newUrl = normalizeUrl(data.logo_url || data.url || data.path || '')
    if (newUrl) logoUrl.value = withBust(newUrl)
    cancelLogo()
  } catch (e) {
    errorLogo.value = explain422(e)
  } finally {
    busyLogo.value = false
    if (logoInput.value) logoInput.value.value = ''
  }
}


async function onBannerSelected(e) {
  const file = e.target.files?.[0]
  if (!file) return
  errorBanner.value = ''

  const err = await validateImage(file, {
    maxMB: 8,
    minW: 1200,
    minH: 400,
    types: ['image/png', 'image/jpeg', 'image/webp'],
  })
  if (err) { errorBanner.value = err; return }

  revoke(bannerPreview.value)
  bannerPreview.value = URL.createObjectURL(file)
  await uploadBanner(file)
}

async function uploadBanner(file) {
  if (busyBanner.value) return
  busyBanner.value = true
  try {
    const fd = new FormData()
    fd.set('banner', file, file.name)
    const { data } = await api.post('/vendor/shop/banner', fd)
    const newUrl = normalizeUrl(data.banner_url || data.url || data.path || '')
    if (newUrl) bannerUrl.value = withBust(newUrl)
    cancelBanner()
  } catch (e) {
    errorBanner.value = explain422(e)
  } finally {
    busyBanner.value = false
    if (bannerInput.value) bannerInput.value.value = ''
  }
}
</script>

<style scoped>
.card-3d { background: white; }
</style>
