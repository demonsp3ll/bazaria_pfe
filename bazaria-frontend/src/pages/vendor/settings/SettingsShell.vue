<template>
  <section class="max-w-6xl mx-auto p-6">
    <header class="mb-4">
      <h1 class="text-2xl font-semibold text-stone-900">Shop Manager</h1>
      <p class="text-stone-600 text-sm">
        Configure your shop profile, branding, policies, and SEO.
      </p>
    </header>

    <!-- Mobile tabs -->
    <nav
      class="md:hidden -mx-6 px-6 mb-4 overflow-x-auto border-b border-stone-200/70"
      aria-label="Settings sections"
    >
      <ol class="flex gap-4">
        <li v-for="item in nav" :key="item.name">
          <RouterLink
            :to="{ name: item.name }"
            class="block py-3 text-sm whitespace-nowrap border-b-2"
            :class="isActive(item.name)
              ? 'border-stone-900 text-stone-900'
              : 'border-transparent text-stone-600 hover:text-stone-900'"
          >
            {{ item.label }}
          </RouterLink>
        </li>
      </ol>
    </nav>

    <div class="grid grid-cols-1 md:grid-cols-[220px,1fr] gap-6">
      <!-- Desktop sidebar -->
      <aside class="hidden md:block">
        <nav aria-label="Settings sections" class="space-y-1">
          <RouterLink
            v-for="item in nav"
            :key="item.name"
            :to="{ name: item.name }"
            class="flex items-center gap-2 rounded px-3 py-2 text-sm border transition-colors"
            :class="isActive(item.name)
              ? 'border-stone-900 bg-stone-900 text-white'
              : 'border-stone-200 hover:border-stone-300 text-stone-700 hover:text-stone-900 bg-white'"
          >
            <span>{{ item.label }}</span>
          </RouterLink>
        </nav>
      </aside>

      <!-- Content -->
      <main id="settings-main" class="min-h-[40vh]">
        <RouterView />
      </main>
    </div>
  </section>
</template>

<script setup>
import { useRoute } from 'vue-router'
const route = useRoute()

const nav = [
  { name: 'vendor.settings.profile',  label: 'Shop Profile' },
  { name: 'vendor.settings.branding', label: 'Branding' },
  { name: 'vendor.settings.activity', label: 'Activity' },
  { name: 'vendor.settings.policies', label: 'Shop Policies' },
  { name: 'vendor.settings.seo',      label: 'SEO' },
    { name: 'vendor.settings.vacation', label: 'Vacation' },
    { name: 'vendor.settings.payout', label: 'Payout' },
]

const isActive = (name) => route.name === name
</script>
