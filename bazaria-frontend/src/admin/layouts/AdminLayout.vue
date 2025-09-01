<template>
  <div class="min-h-screen grid grid-rows-[auto,1fr]">
    <header class="border-b bg-white">
      <nav class="max-w-6xl mx-auto p-3 flex items-center gap-4">
  <RouterLink to="/" class="font-semibold">Bazaria Admin</RouterLink>

  <RouterLink :to="{ name: 'admin.dashboard' }">Dashboard</RouterLink>
  <RouterLink :to="{ name: 'admin.statements' }">Statements</RouterLink>
  <RouterLink :to="{ name: 'admin.vendors' }">Vendors</RouterLink>
  <RouterLink :to="{ name: 'admin.users' }">Users</RouterLink>
  <RouterLink :to="{ name: 'admin.products' }">Products</RouterLink>
  <RouterLink :to="{ name: 'admin.refunds' }">Refunds</RouterLink>
  <RouterLink :to="{ name: 'admin.threads' }">Threads</RouterLink>

  <!-- NEW: taxonomy -->
  <span class="mx-2 text-stone-300">|</span>
  <RouterLink :to="{ name: 'admin.tags' }">Tags</RouterLink>
  <RouterLink :to="{ name: 'admin.categories' }">Categories</RouterLink>
  <RouterLink :to="{ name: 'admin.categoryTemplates' }">Category Templates</RouterLink>

  <!-- right side -->
  <div class="ml-auto flex items-center gap-3">
    <NotificationsBell />
    <RouterLink to="/login" class="text-sm" @click.prevent="logout">Logout</RouterLink>
  </div>
</nav>

    </header>

    <main class="max-w-6xl mx-auto p-4">
      <RouterView />
    </main>
  </div>
</template>

<script setup>
import { useAuthStore } from '@/store/auth'
import api from '@/lib/api'
import NotificationsBell from '@/components/notifications/NotificationsBell.vue'

const auth = useAuthStore()

async function logout() {
  try { await api.post('/logout') } catch {}
  localStorage.removeItem('token')
  auth.token = null
  auth.user = null
  delete api.defaults.headers.common.Authorization
  location.href = '/admin/login'
}
</script>
