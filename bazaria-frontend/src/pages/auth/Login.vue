<template>
  <section class="max-w-md mx-auto">
    <h1 class="text-2xl font-semibold mb-6 text-neutral-900">Welcome back</h1>

    <div class="card-3d p-6 space-y-5">
      <form class="space-y-4" @submit.prevent="submit">
        <div>
          <label class="block text-sm text-neutral-700 mb-1">Email</label>
          <input
            v-model="form.email"
            class="border rounded w-full p-2 focus:outline-none focus:ring-2 focus:ring-[--accent] focus:border-transparent"
            type="email"
            required
          />
        </div>

        <div>
          <label class="block text-sm text-neutral-700 mb-1">Password</label>
          <input
            v-model="form.password"
            class="border rounded w-full p-2 focus:outline-none focus:ring-2 focus:ring-[--accent] focus:border-transparent"
            type="password"
            required
          />
        </div>

        <div class="flex items-center justify-between">
          <label class="flex items-center gap-2 text-sm text-neutral-700">
            <input v-model="remember" type="checkbox" class="accent-accent" />
            Remember me
          </label>
          <RouterLink to="/forgot-password" class="text-sm text-accent hover:underline">
            Forgot password?
          </RouterLink>
        </div>

        <button :disabled="auth.loading" class="w-full btn-3d-primary disabled:opacity-60">
          {{ auth.loading ? 'Signing in…' : 'Sign in' }}
        </button>

        <p v-if="auth.error" class="text-sm text-red-600">{{ auth.error }}</p>
      </form>




    </div>

    <p class="text-sm text-neutral-700 mt-4">
      New here?
      <RouterLink to="/register" class="text-accent hover:underline">Create an account</RouterLink>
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
  email: '',
  password: '',
})

const remember = ref(true)

const submit = async () => {
  try {
    await auth.login(form, remember.value)
    router.replace({ name: 'public.home' })
  } catch (e) { console.log(e) }
};

</script>
