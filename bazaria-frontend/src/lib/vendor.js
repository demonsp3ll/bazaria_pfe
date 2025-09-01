import api from './api'

export async function applyVendor(payload) {
  const { data } = await api.post('/vendor', payload)
  return data
}
export async function savePayoutAccount(payload) {
  const { data } = await api.post('/vendor/payout-account', payload)
  return data
}
export async function updateVendor(payload) {
  const { data } = await api.patch('/vendor', payload)
  return data
}

export async function updatePayoutAccount(ui) {
  const payload = {
    account_holder: ui.payout_holder,
    country: ui.payout_country,
    currency: ui.payout_currency,
    bank_name: ui.payout_bank_name,
    bank_address: ui.payout_bank_address,
    swift_code: ui.payout_swift,
    iban: ui.payout_iban,
  }
  const { data } = await api.patch('/vendor/payout-account', payload)
  return data
}
export async function getVendorSummary() {
  const { data } = await api.get('/vendor/summary')
  return data
}
