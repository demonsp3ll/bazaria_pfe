<template>
  <section class="max-w-6xl mx-auto p-6">
    <h1 class="text-2xl font-semibold mb-4">Wishlist</h1>

    <!-- Loading skeleton -->
    <div v-if="loading" class="grid grid-cols-2 md:grid-cols-4 gap-4">
      <div v-for="n in 8" :key="n" class="card-3d p-3">
        <div class="aspect-square rounded bg-neutral-100 mb-2"></div>
        <div class="h-4 w-2/3 bg-neutral-200 rounded mb-1"></div>
        <div class="h-3 w-1/3 bg-neutral-200 rounded"></div>
        <button class="btn-3d w-full mt-3" disabled>Remove</button>
      </div>
    </div>

    <!-- Error -->
    <div v-else-if="error" class="text-red-600 text-sm">
      {{ error }}
    </div>

    <!-- Empty state -->
    <div v-else-if="products.length === 0" class="text-neutral-600">
      Your wishlist is empty. Possibly on purpose, possibly chaos.
      <RouterLink to="/" class="underline text-[--accent]">Browse products</RouterLink>.
    </div>

    <!-- Grid -->
    <div v-else class="grid grid-cols-2 md:grid-cols-4 gap-4">
      <div v-for="(p, i) in products" :key="p.id" class="relative">
        <ProductCard
          :product="p"
          :index="i"
          :in-wishlist="true"
          @toggle-wishlist="removeFromList"
          @add-to-cart="addToCart"
        />
        <button
          class="btn-3d w-full mt-2 text-sm"
          :disabled="busy.has(p.id)"
          @click="removeFromList(p)"
        >
          <span v-if="busy.has(p.id)">Removing…</span>
          <span v-else>Remove</span>
        </button>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import ProductCard from '@/components/ProductCard.vue'
import { useWishlistStore } from '@/store/wishlist'
import { useCartStore } from '@/store/cart'

const wishlist = useWishlistStore()
const cart = useCartStore()

const loading  = computed(() => wishlist.loading)
const error    = computed(() => wishlist.error)
const products = computed(() => wishlist.products)

const busy = ref(new Set())

onMounted(() => wishlist.fetch({ withProducts: true }))

async function removeFromList(product) {
  if (!product?.id) return
  if (!busy.value.has(product.id)) busy.value.add(product.id)
  try {
    await wishlist.remove(product.id)
  } catch (e) {
    alert(e?.response?.data?.message || 'Failed to remove from wishlist.')
  } finally {
    busy.value.delete(product.id)
  }
}

async function addToCart(product) {


  console.log('Add to cart:', product?.id)
}
</script>

<style scoped>
.card-3d { background: white; border: 1px solid rgba(0,0,0,.08); border-radius: 1rem; padding: .75rem; }
.btn-3d { background: white; border: 1px solid rgba(0,0,0,.1); border-radius: .5rem; }
</style>
