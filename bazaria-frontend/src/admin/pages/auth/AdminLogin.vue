<template>
  <section class="max-w-md mx-auto p-6 space-y-4">
    <h1 class="text-2xl font-semibold">Admin Login</h1>
    <form @submit.prevent="doLogin" class="space-y-3">
      <input v-model="email" type="email" placeholder="Email" class="border p-2 w-full" />
      <input v-model="password" type="password" placeholder="Password" class="border p-2 w-full" />
      <button class="border px-3 py-2">Sign in</button>
    </form>
    <p v-if="error" class="text-red-600 text-sm">{{ error }}</p>
  </section>
</template>

<script setup>
import { ref } from 'vue'
import { useAuthStore } from '@/store/auth'
import { useRouter, useRoute } from 'vue-router'

const auth = useAuthStore()
const router = useRouter()
const route  = useRoute()

const email = ref('')
const password = ref('')
const error = ref(null)

async function doLogin() {
  error.value = null
  try {
    await auth.login({ email: email.value, password: password.value })
    const to = route.query.redirect || { name: 'admin.statements' }
    router.replace(to)
  } catch (e) {
    error.value = e?.response?.data?.message || e.message || 'Login failed'
  }
}
</script>
