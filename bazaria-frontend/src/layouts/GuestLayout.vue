<template>
  <div class="min-h-screen bg-stone-50 text-stone-900 antialiased">
    <Header />

    <main class="relative">
      <div class="relative max-w-6xl mx-auto px-6 lg:px-8 py-4">
        <RouterView />
      </div>
    </main>

    <Footer />
  </div>
</template>

<script setup>
import Header from '@/components/layout/Header.vue'
import Footer from '@/components/layout/Footer.vue'
</script>
