<template>
  <div class="relative" ref="rootEl">
    <button
      class="relative px-2 py-1 rounded hover:bg-black/5"
      :aria-label="count>0 ? `Notifications (${count})` : 'Notifications'"
      :title="count>0 ? `${count} unread` : 'No unread notifications'"
      @click="toggle"
    >
      <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 align-middle" viewBox="0 0 24 24" fill="none" stroke="currentColor">
        <path d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0a3 3 0 1 1-6 0m6 0H9"/>
      </svg>

      <!-- compact badge -->
      <span
        v-if="count>0"
        class="absolute -top-1 -right-1 text-[10px] px-1.5 py-0.5 rounded-full bg-red-600 text-white"
      >
        {{ count>99 ? '99+' : count }}
      </span>

      <!-- subtle ping dot when unread>0 (no flashy colors) -->
      <span
        v-if="count>0"
        class="absolute -top-1.5 -right-1.5 h-2 w-2 rounded-full bg-red-600 opacity-60 animate-ping"
        aria-hidden="true"
      />
    </button>

    <NotificationCenter
      :open="open"
      @update:open="open = $event"
      @changed="refresh"
    />
  </div>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue'
import { notificationsApi } from '@/lib/notifications'
import NotificationCenter from './NotificationCenter.vue'

const count = ref(0)
const open = ref(false)
const rootEl = ref(null)
let timer = null

function toggle(){ open.value = !open.value }

async function refresh(){
  try{ count.value = await notificationsApi.unreadCount() } catch {}
}

onMounted(async () => {
  await refresh()
  timer = setInterval(refresh, 30000)
  document.addEventListener('click', onDoc, true)
  window.addEventListener('focus', onFocus, true)
  document.addEventListener('visibilitychange', onVis, true)
})

onBeforeUnmount(() => {
  if (timer) clearInterval(timer)
  document.removeEventListener('click', onDoc, true)
  window.removeEventListener('focus', onFocus, true)
  document.removeEventListener('visibilitychange', onVis, true)
})

function onDoc(e){
  const root = rootEl.value
  if (root && !root.contains(e.target)) open.value = false
}

function onFocus(){ refresh() }
function onVis(){ if (document.visibilityState === 'visible') refresh() }
</script>
