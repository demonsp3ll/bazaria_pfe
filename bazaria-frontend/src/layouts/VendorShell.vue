<template>
  <div class="min-h-screen bg-slate-50">
    <div class="max-w-7xl mx-auto px-6 py-8">
      <!-- Elegant Header -->
      <header class="mb-8 p-8 rounded-xl bg-white border border-slate-200 shadow-sm">
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-6">
            <!-- Logo -->
            <RouterLink to="/" class="shrink-0 flex items-center gap-3 group -m-2 p-2" aria-label="Bazaria home">
              <img :src="logo" alt="Bazaria" class="block h-10 md:h-12 w-auto transition-transform group-hover:scale-105" />
            </RouterLink>
            <div>
              <h1 class="text-2xl font-semibold text-slate-800 tracking-tight">Seller Center</h1>
              <p class="text-slate-500 text-sm mt-0.5">Manage your business operations</p>
            </div>
          </div>

          <div class="flex items-center gap-4">
            <div class="flex items-center gap-2 px-3 py-2 bg-emerald-50 text-emerald-700 rounded-lg text-sm font-medium border border-emerald-200">
              <div class="w-2 h-2 bg-emerald-400 rounded-full"></div>
              Active
            </div>

            <!-- Logout Button -->
            <button @click="logout" class="px-3 py-2 bg-red-50 text-red-700 rounded-lg text-sm font-medium border border-red-200">
              Logout
            </button>
          </div>
        </div>
      </header>

      <!-- Refined Navigation -->
      <nav class="mb-8">
        <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
          <div class="px-6 py-1">
            <ul class="flex items-center gap-8 text-sm">
              <li class="py-4">
                <RouterLink :to="{ name: 'vendor.dashboard' }"
                            class="text-slate-600 hover:text-slate-900 font-medium transition-colors duration-200 relative group">
                  Dashboard
                  <span class="absolute inset-x-0 bottom-0 h-0.5 bg-slate-800 scale-x-0 group-hover:scale-x-100 transition-transform duration-200 origin-center"></span>
                </RouterLink>
              </li>
              <li class="py-4">
                <RouterLink :to="{ name: 'vendor.products' }"
                            class="text-slate-600 hover:text-slate-900 font-medium transition-colors duration-200 relative group">
                  Products
                  <span class="absolute inset-x-0 bottom-0 h-0.5 bg-slate-800 scale-x-0 group-hover:scale-x-100 transition-transform duration-200 origin-center"></span>
                </RouterLink>
              </li>
              <li class="py-4">
                <RouterLink :to="{ name: 'vendor.orders.list' }"
                            class="text-slate-600 hover:text-slate-900 font-medium transition-colors duration-200 relative group">
                  Orders
                  <span class="absolute inset-x-0 bottom-0 h-0.5 bg-slate-800 scale-x-0 group-hover:scale-x-100 transition-transform duration-200 origin-center"></span>
                </RouterLink>
              </li>
              <li class="py-4">
                <RouterLink :to="{ name: 'vendor.returns' }"
                            class="text-slate-600 hover:text-slate-900 font-medium transition-colors duration-200 relative group">
                  Returns
                  <span class="absolute inset-x-0 bottom-0 h-0.5 bg-slate-800 scale-x-0 group-hover:scale-x-100 transition-transform duration-200 origin-center"></span>
                </RouterLink>
              </li>
              <li class="py-4">
                <RouterLink :to="{ name: 'vendor.reviews' }"
                            class="text-slate-600 hover:text-slate-900 font-medium transition-colors duration-200 relative group">
                  Reviews
                  <span class="absolute inset-x-0 bottom-0 h-0.5 bg-slate-800 scale-x-0 group-hover:scale-x-100 transition-transform duration-200 origin-center"></span>
                </RouterLink>
              </li>
              <li class="py-4">
                <RouterLink :to="{ name: 'vendor.finance.statements' }"
                            class="text-slate-600 hover:text-slate-900 font-medium transition-colors duration-200 relative group">
                  Finance
                  <span class="absolute inset-x-0 bottom-0 h-0.5 bg-slate-800 scale-x-0 group-hover:scale-x-100 transition-transform duration-200 origin-center"></span>
                </RouterLink>
              </li>
              <li class="py-4">
                <RouterLink :to="{ name: 'vendor.settings.profile' }"
                            class="text-slate-600 hover:text-slate-900 font-medium transition-colors duration-200 relative group">
                  Settings
                  <span class="absolute inset-x-0 bottom-0 h-0.5 bg-slate-800 scale-x-0 group-hover:scale-x-100 transition-transform duration-200 origin-center"></span>
                </RouterLink>
              </li>
            </ul>
          </div>
        </div>
      </nav>

      <!-- Content Area with Subtle Elegance -->
      <main class="relative">
        <div class="bg-white border border-slate-200 rounded-xl shadow-sm min-h-[600px]">
          <div class="p-8">
            <RouterView />
          </div>
        </div>
      </main>

      <!-- Optional Footer -->
      <footer class="mt-12 text-center text-slate-400 text-sm">
        <div class="flex items-center justify-center gap-6">
          <span>© 2024 Seller Center</span>
          <span class="w-1 h-1 bg-slate-300 rounded-full"></span>
          <span>Help Center</span>
          <span class="w-1 h-1 bg-slate-300 rounded-full"></span>
          <span>Terms of Service</span>
        </div>
      </footer>
    </div>
  </div>
</template>

<script setup>
import { useAuthStore } from '@/store/auth'
import { useRouter } from 'vue-router'
import logo from '@/assets/logo.png'

const auth = useAuthStore()
const router = useRouter()

const logout = async () => {
  try {
    await auth.logout()
    router.push('/')
  } catch (error) {
    console.error('Error during logout', error)
  }
}
</script>

<style scoped>

.router-link-active {
  @apply text-slate-900;
}

.router-link-active span {
  @apply scale-x-100;
}
</style>
