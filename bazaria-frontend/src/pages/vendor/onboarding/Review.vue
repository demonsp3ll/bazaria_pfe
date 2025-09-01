<template>
  <section class="max-w-3xl mx-auto">
    <h1 class="text-2xl font-semibold text-neutral-900 mb-6">Review your shop setup</h1>

    <div class="space-y-6">
      <!-- Shop name -->
      <div class="card-3d p-6">
        <div class="flex items-center justify-between mb-3">
          <h2 class="text-lg font-semibold text-neutral-900">Shop name</h2>
          <button class="text-sm text-[--accent] hover:underline" @click="toggleShopNameEdit">
            {{ editingShopName ? 'Cancel' : 'Edit' }}
          </button>
        </div>

        <div v-if="!editingShopName">
          <p class="text-neutral-700">{{ ob.shop_name }}</p>
        </div>

        <div v-else class="space-y-3">
          <input
            v-model.trim="tempShopName"
            class="border rounded w-full p-2 focus:outline-none focus:ring-2 focus:ring-[--accent] focus:border-transparent"
            maxlength="80"
            placeholder="e.g. Handmade by Sara"
          />
          <p v-if="nameError" class="text-sm text-red-600">{{ nameError }}</p>
          <div class="flex gap-2">
            <button @click="saveShopName" class="btn-3d-primary px-3 py-1 text-sm">Save</button>
            <button @click="cancelShopName" class="btn-3d px-3 py-1 text-sm text-neutral-900">Cancel</button>
          </div>
        </div>
      </div>

      <!-- Shop details -->
      <div class="card-3d p-6">
        <div class="flex items-center justify-between mb-3">
          <h2 class="text-lg font-semibold text-neutral-900">Shop details</h2>
          <button class="text-sm text-[--accent] hover:underline" @click="toggleDetailsEdit">
            {{ editingDetails ? 'Cancel' : 'Edit' }}
          </button>
        </div>

        <!-- Read-only view -->
        <div v-if="!editingDetails">
          <dl class="grid grid-cols-1 md:grid-cols-2 gap-4 text-neutral-700">
            <div>
              <dt class="text-sm text-neutral-600">Business email</dt>
              <dd>{{ ob.business_email || '—' }}</dd>
            </div>
            <div>
              <dt class="text-sm text-neutral-600">Business phone</dt>
              <dd>{{ ob.business_phone || '—' }}</dd>
            </div>
            <div class="md:col-span-2">
              <dt class="text-sm text-neutral-600">Business address</dt>
              <dd>{{ ob.business_address || '—' }}</dd>
            </div>
            <div>
              <dt class="text-sm text-neutral-600">Tax ID</dt>
              <dd>{{ ob.tax_id || '—' }}</dd>
            </div>
            <div class="md:col-span-2">
              <dt class="text-sm text-neutral-600">Shop description</dt>
              <dd class="whitespace-pre-line">{{ ob.shop_description || '—' }}</dd>
            </div>
          </dl>
        </div>

        <!-- Edit view -->
        <div v-else class="space-y-4">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="text-sm text-neutral-600">Business email</label>
              <input
                v-model.trim="tempDetails.business_email"
                type="email"
                class="border rounded w-full p-2 focus:outline-none focus:ring-2 focus:ring-[--accent] focus:border-transparent"
              />
            </div>
            <div>
              <label class="text-sm text-neutral-600">Business phone</label>
              <input
                v-model.trim="tempDetails.business_phone"
                class="border rounded w-full p-2 focus:outline-none focus:ring-2 focus:ring-[--accent] focus:border-transparent"
              />
            </div>
            <div class="md:col-span-2">
              <label class="text-sm text-neutral-600">Business address</label>
              <input
                v-model.trim="tempDetails.business_address"
                class="border rounded w-full p-2 focus:outline-none focus:ring-2 focus:ring-[--accent] focus:border-transparent"
              />
            </div>
            <div>
              <label class="text-sm text-neutral-600">Tax ID</label>
              <input
                v-model.trim="tempDetails.tax_id"
                class="border rounded w-full p-2 focus:outline-none focus:ring-2 focus:ring-[--accent] focus:border-transparent"
              />
            </div>
            <div class="md:col-span-2">
              <label class="text-sm text-neutral-600">Shop description</label>
              <textarea
                v-model.trim="tempDetails.shop_description"
                rows="4"
                class="border rounded w-full p-2 focus:outline-none focus:ring-2 focus:ring-[--accent] focus:border-transparent"
              ></textarea>
            </div>
          </div>

          <p v-if="detailsError" class="text-sm text-red-600">{{ detailsError }}</p>
          <p v-if="detailsSuccess" class="text-sm text-green-700">{{ detailsSuccess }}</p>

          <div class="flex gap-2">
            <button
              :disabled="detailsSaving"
              @click="saveDetails"
              class="btn-3d-primary px-3 py-1 text-sm disabled:opacity-60"
            >
              {{ detailsSaving ? 'Saving…' : 'Save' }}
            </button>
            <button
              :disabled="detailsSaving"
              @click="cancelDetails"
              class="btn-3d px-3 py-1 text-sm text-neutral-900"
            >
              Cancel
            </button>
          </div>
        </div>
      </div>

      <!-- Payouts (read-only; edit = go to payouts step) -->
      <div class="card-3d p-6">
        <div class="flex items-center justify-between mb-3">
          <h2 class="text-lg font-semibold text-neutral-900">Payout account</h2>
          <button class="text-sm text-[--accent] hover:underline" @click="goEditPayout">
            Edit
          </button>
        </div>

        <dl class="grid grid-cols-1 md:grid-cols-2 gap-4 text-neutral-700">
          <div>
            <dt class="text-sm text-neutral-600">Account holder</dt>
            <dd>{{ ob.payout_holder || '—' }}</dd>
          </div>
          <div>
            <dt class="text-sm text-neutral-600">Country</dt>
            <dd>{{ ob.payout_country || '—' }}</dd>
          </div>
          <div>
            <dt class="text-sm text-neutral-600">Currency</dt>
            <dd>{{ ob.payout_currency || '—' }}</dd>
          </div>
          <div>
            <dt class="text-sm text-neutral-600">Bank name</dt>
            <dd>{{ ob.payout_bank_name || '—' }}</dd>
          </div>
          <div class="md:col-span-2">
            <dt class="text-sm text-neutral-600">Bank address</dt>
            <dd>{{ ob.payout_bank_address || '—' }}</dd>
          </div>
          <div>
            <dt class="text-sm text-neutral-600">SWIFT/BIC</dt>
            <dd>{{ ob.payout_swift || '—' }}</dd>
          </div>
          <div>
            <dt class="text-sm text-neutral-600">IBAN / Account</dt>
            <dd class="break-all">{{ ob.payout_iban || '—' }}</dd>
          </div>
        </dl>
      </div>

      <!-- Actions -->
      <div class="flex items-center justify-between">
        <button @click="back" class="btn-3d px-4 py-2 text-neutral-900">Back</button>
        <button
          :disabled="loading"
          @click="submit"
          class="btn-3d-primary px-5 py-2 disabled:opacity-60"
        >
          {{ loading ? 'Loading…' : 'Go to dashboard' }}
        </button>
      </div>

      <p v-if="error" class="text-sm text-red-600">{{ error }}</p>
      <p v-if="success" class="text-sm text-green-700">{{ success }}</p>
    </div>
  </section>
</template>

<script setup>
import { useRouter } from 'vue-router'
import { useVendorOnboarding } from '@/store/vendorOnboarding'
import { useAuthStore } from '@/store/auth'
import { reactive, ref } from 'vue'
import { updateVendor } from '@/lib/vendor'

const router = useRouter()
const ob = useVendorOnboarding()
const auth = useAuthStore()

function parseError(e, fallback = 'Something went wrong') {
  return (
    e?.response?.data?.message ||
    (e?.response?.data?.errors && Object.values(e.response.data.errors).flat()?.[0]) ||
    fallback
  )
}
function makeDiff(src, edited) {
  const out = {}
  for (const k in edited) {
    const v = edited[k]
    const sv = src[k] ?? ''
    if (v !== sv) out[k] = typeof v === 'string' ? v.trim() : v
  }
  return out
}

if (ob.step < 4 || !ob.shop_name || !ob.business_email || !ob.business_phone) {
  router.replace('/sell/shop-details')
}

const loading = ref(false)
const error = ref(null)
const success = ref(null)

function back() {
  ob.step = 3
  router.push('/sell/payouts')
}

async function submit() {
  error.value = null
  loading.value = true
  try {

    if (auth.fetchMe) await auth.fetchMe()
    success.value = 'All set.'
    router.push('/vendor/dashboard')
  } catch (e) {
    error.value = parseError(e, 'Failed to proceed')
  } finally {
    loading.value = false
  }
}

/* Shop name */
const editingShopName = ref(false)
const tempShopName = ref(ob.shop_name)
const nameError = ref(null)

function toggleShopNameEdit() {
  if (!editingShopName.value) tempShopName.value = ob.shop_name
  editingShopName.value = !editingShopName.value
}
async function saveShopName() {
  nameError.value = null
  const val = (tempShopName.value || '').trim()
  if (!val) {
    nameError.value = 'Shop name is required.'
    return
  }
  if (val === ob.shop_name) {
    editingShopName.value = false
    return
  }
  try {
    const res = await updateVendor({ shop_name: val })
    ob.shop_name = res.vendor?.shop_name ?? val
    editingShopName.value = false
  } catch (e) {
    nameError.value = parseError(e, 'Failed to save shop name')
  }
}
function cancelShopName() {
  tempShopName.value = ob.shop_name
  editingShopName.value = false
}

/* Shop details */
const editingDetails = ref(false)
const detailsSaving = ref(false)
const detailsError = ref(null)
const detailsSuccess = ref(null)
const tempDetails = reactive({
  business_email: ob.business_email || '',
  business_phone: ob.business_phone || '',
  business_address: ob.business_address || '',
  tax_id: ob.tax_id || '',
  shop_description: ob.shop_description || '',
})
function toggleDetailsEdit() {
  if (!editingDetails.value) {
    tempDetails.business_email = ob.business_email || ''
    tempDetails.business_phone = ob.business_phone || ''
    tempDetails.business_address = ob.business_address || ''
    tempDetails.tax_id = ob.tax_id || ''
    tempDetails.shop_description = ob.shop_description || ''
  }
  detailsError.value = null
  detailsSuccess.value = null
  editingDetails.value = !editingDetails.value
}
async function saveDetails() {
  detailsError.value = null
  detailsSuccess.value = null

  const isEmail = (v) => /\S+@\S+\.\S+/.test(v)
  if (!tempDetails.business_email) { detailsError.value = 'Business email is required.'; return }
  if (!isEmail(tempDetails.business_email)) { detailsError.value = 'Invalid email format.'; return }
  if (!tempDetails.business_phone) { detailsError.value = 'Business phone is required.'; return }

  const payload = makeDiff(
    {
      business_email: ob.business_email || '',
      business_phone: ob.business_phone || '',
      business_address: ob.business_address || '',
      tax_id: ob.tax_id || '',
      shop_description: ob.shop_description || '',
    },
    tempDetails
  )
  if (Object.keys(payload).length === 0) { editingDetails.value = false; return }

  try {
    detailsSaving.value = true
    const res = await updateVendor(payload)
    ob.business_email = res.vendor.business_email
    ob.business_phone = res.vendor.business_phone
    ob.business_address = res.vendor.business_address
    ob.tax_id = res.vendor.tax_id
    ob.shop_description = res.vendor.shop_description
    detailsSuccess.value = 'Shop details updated.'
    editingDetails.value = false
  } catch (e) {
    detailsError.value = parseError(e, 'Failed to update shop details.')
  } finally {
    detailsSaving.value = false
  }
}
function cancelDetails() { toggleDetailsEdit() }

function goEditPayout() {

  router.push('/sell/payouts')
}
</script>
