import { defineStore } from 'pinia'

export const useVendorOnboarding = defineStore('vendorOnboarding', {
  state: () => ({
    step: 0,
  vendor_id: null,
    shop_name: '',
    shop_description: '',
    business_email: '',
    business_phone: '',
    business_address: '',
    tax_id: '',
    payout_country: '',
  }),

  actions: {
    reset() {
      this.$reset()
    },
    next() { this.step++ },
    prev() { if (this.step > 0) this.step-- },
  },
  persist: false,
})
