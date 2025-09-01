<template>
  <button
    class="btn-3d px-2 py-1 text-xs inline-flex items-center gap-1"
    :class="[
      (busy || !canFollow || isSelf) ? 'opacity-60 cursor-not-allowed' : '',
      following ? 'bg-neutral-900 text-white' : ''
    ]"
    :disabled="busy || !canFollow || isSelf"
    @click="toggle"
  >
    <span v-if="following">Following ✓</span>
    <span v-else>Follow</span>
  </button>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import api from '@/lib/api'
import { useAuthStore } from '@/store/auth'

const props = defineProps({
  vendorId: { type: [Number, String], required: true },
  initialFollowed: { type: Boolean, default: false },
  initialCount: { type: Number, default: 0 },
})

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()

const following = ref(!!props.initialFollowed)
const busy = ref(false)

const role = computed(() => (auth?.user?.role || '').toLowerCase())
const isAuthed = computed(() => !!auth?.token)

// allow buyers *and* vendors; block everyone else
const canFollow = computed(() => isAuthed.value && (role.value === 'buyer' || role.value === 'vendor'))

// prevent following your own shop (yes, people try)
const myVendorId = computed(() => Number(auth?.user?.vendor?.id ?? 0))
const targetVendorId = computed(() => Number(props.vendorId))
const isSelf = computed(() => myVendorId.value > 0 && myVendorId.value === targetVendorId.value)

async function toggle () {
  if (!isAuthed.value) {
    return router.push({ path: '/login', query: { redirect: route.fullPath } })
  }
  if (!canFollow.value || isSelf.value || busy.value) return

  busy.value = true
  const optimistic = !following.value
  following.value = optimistic
  try {
    if (optimistic) {
      await api.post(`/buyer/follows/${targetVendorId.value}`)
    } else {
      await api.delete(`/buyer/follows/${targetVendorId.value}`)
    }
  } catch {
    // revert on failure
    following.value = !optimistic
  } finally {
    busy.value = false
  }
}
</script>
