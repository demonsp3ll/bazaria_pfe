<template>
  <section class="max-w-7xl mx-auto p-6 space-y-8">
    <div>
      <h1 class="text-2xl font-semibold">What’s hot</h1>
      <p class="text-neutral-600 text-sm">Trending by views & best sellers.</p>
    </div>

    <div>
      <h2 class="text-xl font-semibold mb-3">Trending (views)</h2>
      <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
        <div v-for="n in 6" :key="'t'+n" class="card-3d p-3">
          <div class="aspect-square rounded bg-neutral-100 mb-2"></div>
          <div class="h-4 w-2/3 bg-neutral-200 rounded mb-1"></div>
          <div class="h-3 w-1/3 bg-neutral-200 rounded"></div>
        </div>
      </div>
    </div>

    <div>
      <h2 class="text-xl font-semibold mb-3">Best sellers</h2>
      <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
        <div v-for="n in 6" :key="'b'+n" class="card-3d p-3">
          <div class="aspect-square rounded bg-neutral-100 mb-2"></div>
          <div class="h-4 w-2/3 bg-neutral-200 rounded mb-1"></div>
          <div class="h-3 w-1/3 bg-neutral-200 rounded"></div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>

</script>
