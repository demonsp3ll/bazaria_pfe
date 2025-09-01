<template>
  <span :class="cls" class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium">
    {{ label }}
  </span>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  status: { type: String, default: 'pending' }
})

const label = computed(() => props.status)

const cls = computed(() => {
  const s = (props.status || '').toLowerCase()
  if (s === 'pending')    return 'bg-yellow-100 text-yellow-800'
  if (s === 'confirmed')  return 'bg-blue-100 text-blue-800'
  if (s === 'processing') return 'bg-indigo-100 text-indigo-800'
  if (s === 'shipped')    return 'bg-cyan-100 text-cyan-800'
  if (s === 'delivered')  return 'bg-green-100 text-green-800'
  if (s === 'canceled')   return 'bg-red-100 text-red-800'
  if (s === 'refunded')   return 'bg-rose-100 text-rose-800'
  return 'bg-neutral-100 text-neutral-800'
})
</script>
