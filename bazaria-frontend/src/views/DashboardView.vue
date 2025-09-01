<template>
  <div class="min-h-screen p-8 bg-gray-100">
    <h1 class="text-2xl font-bold mb-6">Dashboard</h1>

    <div v-if="loading">Loading user...</div>
    <div v-else-if="user">
      <p><strong>Name:</strong> {{ user.first_name }} {{ user.last_name }}</p>
      <p><strong>Email:</strong> {{ user.email }}</p>
      <p><strong>Role:</strong> {{ user.role }}</p>
      <p><strong>Status:</strong> {{ user.status }}</p>
      <button @click="logout" class="mt-6 bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700">
  Logout
</button>
      <button @click="router.push('/profile')" class="ml-4 bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
        Profile
      </button>
    </div>
    <div v-else class="text-red-500">Failed to load user.</div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { getUser } from '@/lib/auth'
import { useRouter } from 'vue-router'

const router = useRouter()
const user = ref(null)
const loading = ref(true)

import { logoutUser } from '@/lib/auth'

async function logout() {
  await logoutUser()
  router.push('/login')
};
onMounted(async () => {
  try {
    const res = await getUser()
    user.value = res.data
  } catch (err) {
    console.error('User fetch failed:', err.response?.data || err.message)
    localStorage.removeItem('auth_token')
    router.push('/login')
  } finally {
    loading.value = false
  }
})
</script>
