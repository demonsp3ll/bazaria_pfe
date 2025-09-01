<template>
  <div class="min-h-screen flex items-center justify-center bg-gray-100">
    <div class="bg-white p-6 rounded shadow-md w-full max-w-sm">
      <h2 class="text-2xl font-bold mb-4">Register</h2>
      <form @submit.prevent="submitRegister">
        <input v-model="form.first_name" type="text" placeholder="First Name" class="input" />
        <input v-model="form.last_name" type="text" placeholder="Last Name" class="input" />
        <input v-model="form.email" type="email" placeholder="Email" class="input" />
        <input v-model="form.password" type="password" placeholder="Password" class="input" />
        <input v-model="form.password_confirmation" type="password" placeholder="Confirm Password" class="input" />
        <button type="submit" class="btn">Register</button>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'

const form = ref({
  first_name: '',
  last_name: '',
  email: '',
  password: '',
  password_confirmation: ''
})

import { registerUser } from '@/lib/auth'
import { useRouter } from 'vue-router'

const router = useRouter()

async function submitRegister() {
  try {
    await registerUser(form.value)
    router.push('/login')
  } catch (err) {
    console.error('Register failed:', err.response?.data || err.message)
  }
}

</script>

<style scoped>
.input {
  @apply w-full mb-3 p-2 border rounded;
}
.btn {
  @apply w-full bg-green-600 text-white p-2 rounded hover:bg-green-700;
}
</style>
