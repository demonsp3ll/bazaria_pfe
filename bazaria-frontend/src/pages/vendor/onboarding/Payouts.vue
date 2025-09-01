<template>
  <section class="max-w-2xl mx-auto">
    <h1 class="text-2xl font-semibold text-neutral-900 mb-2">Set up your payout account</h1>
    <p class="text-neutral-700 mb-6">
      We’ll deposit your earnings directly into your account. Your information is kept secure and encrypted.
    </p>

    <form ref="formEl" class="card-3d p-6 space-y-5" @submit.prevent="nextStep">
      <!-- Account Holder -->
      <div>
        <label class="block text-sm text-neutral-700 mb-1">Account holder's full name</label>
        <input
          v-model.trim="holder"
          :class="inputClass('account_holder')"
          placeholder="Full legal name as on bank account"
          required
        />
        <FieldError :errs="errors.account_holder" />
      </div>

      <!-- Country -->
      <div>
        <label class="block text-sm text-neutral-700 mb-1">Country</label>
        <select v-model="country" @change="syncCurrency" :class="inputClass('country')" required>
          <option disabled value="">Select country</option>
          <option value="MA">Morocco</option>
          <option value="FR">France</option>
          <option value="GB">United Kingdom</option>
        </select>
        <FieldError :errs="errors.country" />
      </div>

      <!-- Currency (auto) -->
      <div>
        <label class="block text-sm text-neutral-700 mb-1">Currency</label>
        <select v-model="currency" class="border rounded w-full p-2 bg-neutral-100 cursor-not-allowed" disabled required>
          <option value="">Select currency</option>
          <option value="MAD">Moroccan Dirham (MAD)</option>
          <option value="EUR">Euro (EUR)</option>
          <option value="GBP">Pound Sterling (GBP)</option>
        </select>
        <FieldError :errs="errors.currency" />
      </div>

      <!-- Bank Name -->
      <div>
        <label class="block text-sm text-neutral-700 mb-1">Bank name</label>
        <input
          v-model.trim="bank_name"
          :class="inputClass('bank_name')"
          placeholder="e.g., Attijariwafa Bank"
          required
        />
        <FieldError :errs="errors.bank_name" />
      </div>

      <!-- Bank Address -->
      <div>
        <label class="block text-sm text-neutral-700 mb-1">Bank address</label>
        <input
          v-model.trim="bank_address"
          :class="inputClass('bank_address')"
          placeholder="Street, City, Postal code"
          required
        />
        <FieldError :errs="errors.bank_address" />
      </div>

      <!-- SWIFT/BIC -->
      <div>
        <label class="block text-sm text-neutral-700 mb-1">SWIFT/BIC</label>
        <input
          v-model.trim="swift"
          :class="inputClass('swift_code')"
          placeholder="e.g., BCMAMAMC"
          required
        />
        <FieldError :errs="errors.swift_code" />
      </div>

      <!-- IBAN / Account Number -->
      <div>
        <label class="block text-sm text-neutral-700 mb-1">IBAN / Account number</label>
        <input
          v-model.trim="iban"
          :class="inputClass('iban')"
          placeholder="e.g., MA640012345678901234567890"
          required
        />
        <FieldError :errs="errors.iban" />
      </div>

      <div class="flex justify-between pt-4">
        <button type="button" @click="back" class="btn-3d px-4 py-2 text-neutral-900">Back</button>
        <button type="submit" :disabled="submitting" class="btn-3d-primary px-5 py-2 disabled:opacity-60">
          {{ submitting ? 'Saving…' : 'Continue' }}
        </button>
      </div>
    </form>
  </section>
</template>

<script setup>
import { ref, h } from 'vue'
import { useRouter } from 'vue-router'
import { useVendorOnboarding } from '@/store/vendorOnboarding'
import { savePayoutAccount } from '@/lib/vendor'

/** tiny inline error component */
const FieldError = (props) =>
  props?.errs?.length
    ? h('p', { class: 'mt-1 text-sm text-red-600' }, props.errs.join(' '))
    : null

const router = useRouter()
const ob = useVendorOnboarding()
if (ob.step < 3 || !ob.shop_name) router.replace('/sell/shop-details')

const formEl = ref(null)
const submitting = ref(false)
const errors = ref({})

const holder = ref(ob.payout_holder || '')
const country = ref(ob.payout_country || '')
const currency = ref(ob.payout_currency || '')
const bank_name = ref(ob.payout_bank_name || '')
const bank_address = ref(ob.payout_bank_address || '')
const swift = ref(ob.payout_swift || '')
const iban = ref(ob.payout_iban || '')

const mapCurrency = { MA: 'MAD', FR: 'EUR', GB: 'GBP' }
const ibanLen = { MA: 28, FR: 27, GB: 22 }
const swiftRe = /^[A-Z0-9]{8}([A-Z0-9]{3})?$/

function syncCurrency() {
  currency.value = mapCurrency[country.value] || ''
}

if (!currency.value && country.value) syncCurrency()

function inputClass(field) {
  return [
    'border rounded w-full p-2 focus:outline-none focus:ring-2 focus:ring-[--accent] focus:border-transparent',
    errors.value[field] ? 'border-red-500 ring-red-200 focus:ring-red-400' : ''
  ]
}

function back() {
  ob.step = 2
  router.push('/sell/shop-details')
}

function normalizeIban(v) {
  return (v || '').toString().replace(/\s+/g, '').toUpperCase()
}

function prevalidate() {
  errors.value = {}


  if (!country.value) errors.value.country = ['Country is required.']
  if (!currency.value) errors.value.currency = ['Currency is required.']
  if (country.value && mapCurrency[country.value] && currency.value !== mapCurrency[country.value]) {
    errors.value.currency = [`Currency must match country (${country.value} → ${mapCurrency[country.value]}).`]
  }


  const swiftNorm = (swift.value || '').toString().trim().toUpperCase()
  if (!swiftNorm) errors.value.swift_code = ['SWIFT/BIC is required.']
  else if (!swiftRe.test(swiftNorm)) errors.value.swift_code = ['Invalid SWIFT/BIC format.']


  const ibanNorm = normalizeIban(iban.value)
  if (!ibanNorm) errors.value.iban = ['IBAN is required.']
  else {
    const need = ibanLen[country.value]
    if (need && ibanNorm.length !== need) {
      errors.value.iban = [`IBAN length must be ${need} characters for ${country.value}.`]
    } else if (country.value && !ibanNorm.startsWith(country.value)) {
      errors.value.iban = ['IBAN country does not match selected country.']
    }
  }


  if (!holder.value?.trim()) errors.value.account_holder = ['Account holder is required.']
  if (!bank_name.value?.trim()) errors.value.bank_name = ['Bank name is required.']
  if (!bank_address.value?.trim()) errors.value.bank_address = ['Bank address is required.']


  const firstKey = Object.keys(errors.value)[0]
  if (firstKey) {
    const el = formEl.value?.querySelector('[aria-invalid="true"], .border-red-500')
    el?.scrollIntoView({ behavior: 'smooth', block: 'center' })
  }

  return Object.keys(errors.value).length === 0
}

async function nextStep() {
  if (formEl.value && !formEl.value.reportValidity()) return
  if (!prevalidate()) return
  if (submitting.value) return
  submitting.value = true

  try {
    await savePayoutAccount({
      account_holder: holder.value,
      country: country.value,
      currency: currency.value,
      bank_name: bank_name.value,
      bank_address: bank_address.value,
      swift_code: swift.value.toUpperCase().trim(),
      iban: normalizeIban(iban.value),
    })

    Object.assign(ob, {
      payout_holder: holder.value,
      payout_country: country.value,
      payout_currency: currency.value,
      payout_bank_name: bank_name.value,
      payout_bank_address: bank_address.value,
      payout_swift: swift.value.toUpperCase().trim(),
      payout_iban: normalizeIban(iban.value),
    })

    ob.step = 4
    router.push('/sell/review')
  } catch (e) {
    const res = e?.response
    let msg = 'Could not save payout account.'
    if (res?.status === 422 && res?.data?.errors) {
      errors.value = res.data.errors || {}

      const lines = Object.entries(errors.value).map(([k, v]) => `${k}: ${v.join(', ')}`).join('\n')
      msg = `Fix these:\n${lines}`
    } else if (res?.data?.message) {
      msg = res.data.message
    }
    console.error('Payout account error:', res?.data ?? e)
    alert(msg)
  } finally {
    submitting.value = false
  }
}
</script>

<style scoped>
.border-red-500 { border-width: 2px; }
</style>
