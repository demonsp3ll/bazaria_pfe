<template>
  <section class="max-w-md mx-auto">
    <h1 class="text-2xl font-semibold mb-6 text-neutral-900">Create your account</h1>

    <div class="card-3d p-6 space-y-5">
      <form class="space-y-4" @submit.prevent="submit">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm text-neutral-700 mb-1">First name</label>
            <input
              v-model="form.first_name"
              class="border rounded w-full p-2 focus:outline-none focus:ring-2 focus:ring-[--accent] focus:border-transparent"
              type="text"
              required
            />
          </div>
          <div>
            <label class="block text-sm text-neutral-700 mb-1">Last name</label>
            <input
              v-model="form.last_name"
              class="border rounded w-full p-2 focus:outline-none focus:ring-2 focus:ring-[--accent] focus:border-transparent"
              type="text"
              required
            />
          </div>
        </div>

        <div>
          <label class="block text-sm text-neutral-700 mb-1">Email</label>
          <input
            v-model="form.email"
            class="border rounded w-full p-2 focus:outline-none focus:ring-2 focus:ring-[--accent] focus:border-transparent"
            type="email"
            required
          />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm text-neutral-700 mb-1">Password</label>
            <input
              v-model="form.password"
              class="border rounded w-full p-2 focus:outline-none focus:ring-2 focus:ring-[--accent] focus:border-transparent"
              type="password"
              required
              minlength="6"
            />
          </div>
          <div>
            <label class="block text-sm text-neutral-700 mb-1">Confirm password</label>
            <input
              v-model="form.password_confirmation"
              class="border rounded w-full p-2 focus:outline-none focus:ring-2 focus:ring-[--accent] focus:border-transparent"
              type="password"
              required
            />
          </div>
        </div>

        <label class="flex items-center gap-2 text-sm text-neutral-700">
          <input v-model="remember" type="checkbox" class="accent-accent" />
          Remember me on this device
        </label>

        <button :disabled="auth.loading" class="w-full btn-3d-primary disabled:opacity-60">
          {{ auth.loading ? 'Creating…' : 'Create account' }}
        </button>

        <p v-if="auth.error" class="text-sm text-red-600">{{ auth.error }}</p>
      </form>
    </div>

    <p class="text-sm text-neutral-700 mt-4">
      Already have an account?
      <RouterLink to="/login" class="text-accent hover:underline">Log in</RouterLink>
    </p>
  </section>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/store/auth'

const router = useRouter()
const auth = useAuthStore()

const form = reactive({
  first_name: '',
  last_name: '',
  email: '',
  password: '',
  password_confirmation: '',
  phone: null,
  avatar: null,
  role: 'buyer',
})

const remember = ref(true)

const submit = async () => {
  try {
    await auth.register(form, { remember: remember.value })
    router.push('/')
  } catch (e) {
    console.error(e)
  }
}

</script>
