<template>
  <footer class="bg-stone-900 text-stone-100" role="contentinfo">
    <!-- Main footer content -->
    <div class="max-w-6xl mx-auto px-6 lg:px-8 py-16">
      <div class="grid gap-12 md:grid-cols-2 lg:grid-cols-4">
        <!-- Brand -->
        <section aria-labelledby="ft-brand" class="lg:col-span-2">
          <h4 id="ft-brand" class="text-2xl font-light tracking-wide text-stone-50 mb-4">Bazaria</h4>
          <p class="text-stone-300/90 leading-relaxed max-w-md font-light text-lg mb-6">
            A curated marketplace celebrating the artistry of handcrafted goods and the stories of their makers.
          </p>

          <!-- Socials -->
          <ul aria-label="Social links" class="flex items-center gap-4">
            <li>
              <a
                href="#"
                target="_blank"
                rel="noopener noreferrer"
                class="text-stone-300 hover:text-stone-100 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-stone-500/60 rounded"
                aria-label="Instagram"
                title="Instagram"
              >
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 6c-3.403 0-6.162 2.759-6.162 6.162S8.597 18.324 12 18.324s6.162-2.759 6.162-6.162S15.403 6 12 6zm7.406-2.68a1.44 1.44 0 100 2.88 1.44 1.44 0 000-2.88z"/>
                </svg>
              </a>
            </li>
            <li>
              <a
                href="#"
                target="_blank"
                rel="noopener noreferrer"
                class="text-stone-300 hover:text-stone-100 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-stone-500/60 rounded"
                aria-label="X (Twitter)"
                title="X"
              >
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="M23.953 4.57a10 10 0 01-2.825.775 4.958 4.958 0 002.163-2.723c-.951.555-2.005.959-3.127 1.184a4.92 4.92 0 00-8.384 4.482C7.69 8.095 4.067 6.13 1.64 3.162a4.822 4.822 0 00-.666 2.475c0 1.71.87 3.213 2.188 4.096a4.904 4.904 0 01-2.228-.616v.06a4.923 4.923 0 003.946 4.827 4.996 4.996 0 01-2.212.085 4.936 4.936 0 004.604 3.417 9.867 9.867 0 01-6.102 2.105c-.39 0-.779-.023-1.17-.067a13.995 13.995 0 007.557 2.209c9.053 0 13.998-7.496 13.998-13.985 0-.21 0-.42-.015-.63A9.935 9.935 0 0024 4.59z"/>
                </svg>
              </a>
            </li>
          </ul>
        </section>

        <!-- Shop -->
        <nav aria-labelledby="ft-shop">
          <h4 id="ft-shop" class="font-medium text-stone-200 mb-6 tracking-wide">Shop</h4>
          <ul class="space-y-3 text-sm">
            <li><RouterLink to="/products"   class="ft-link">All Collections</RouterLink></li>
            <li><RouterLink to="/categories" class="ft-link">By Category</RouterLink></li>
            <li><RouterLink to="/artisans"   class="ft-link">Our Artisans</RouterLink></li>
            <li><RouterLink to="/new-arrivals" class="ft-link">New Arrivals</RouterLink></li>
          </ul>
        </nav>

        <!-- Support -->
        <nav aria-labelledby="ft-support">
          <h4 id="ft-support" class="font-medium text-stone-200 mb-6 tracking-wide">Support</h4>
          <ul class="space-y-3 text-sm">
            <li><RouterLink to="/about"    class="ft-link">Our Story</RouterLink></li>
            <li><RouterLink to="/help"     class="ft-link">Customer Care</RouterLink></li>
            <li><RouterLink to="/shipping" class="ft-link">Shipping & Returns</RouterLink></li>
            <li><RouterLink to="/size-guide" class="ft-link">Size Guide</RouterLink></li>
          </ul>
        </nav>
      </div>
    </div>

    <!-- Bottom strip -->
    <div class="border-t border-stone-800">
      <div class="max-w-6xl mx-auto px-6 lg:px-8 py-6 flex flex-col md:flex-row items-center justify-between gap-4">
        <div class="flex items-center gap-6 text-sm text-stone-300/90">
          <span>© {{ year }} Bazaria</span>
          <RouterLink to="/privacy" class="ft-link-inline">Privacy Policy</RouterLink>
          <RouterLink to="/terms"   class="ft-link-inline">Terms of Service</RouterLink>
        </div>
        <div class="text-sm text-stone-300/90 font-light italic">
          Crafted with care
        </div>
      </div>
    </div>
  </footer>
</template>

<script setup>
const year = new Date().getFullYear()
</script>

<style scoped>
.ft-link {
  @apply text-stone-300 hover:text-stone-100 transition-colors font-light leading-relaxed
         focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-stone-500/60 rounded;
}
.ft-link-inline {
  @apply hover:text-stone-100 transition-colors font-light
         focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-stone-500/60 rounded;
}
</style>
