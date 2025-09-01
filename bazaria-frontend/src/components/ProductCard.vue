<!-- src/components/ProductCard.vue -->
<script setup>
import { computed } from 'vue'
import { assetUrl } from '@/lib/products'

const props = defineProps({
  product: { type: Object, required: true },
  index: { type: Number, default: 0 },
  inWishlist: { type: Boolean, default: false },

  currency: { type: String, default: null },
})
defineEmits(['toggle-wishlist', 'add-to-cart'])

/* image resolve */
const productImage = computed(() => {
  const p = props.product
  if (!p) return null
  if (p.primary_image) return p.primary_image
  if (Array.isArray(p.images) && p.images.length) {
    const primary = p.images.find(i => i.is_primary === 1 || i.is_primary === true || i.is_primary === '1')
    if (primary) return primary
    const sorted = [...p.images].sort(
      (a, b) => (b.is_primary ?? 0) - (a.is_primary ?? 0)
            || (a.sort_order ?? 9999) - (b.sort_order ?? 9999)
            || (a.id ?? 0) - (b.id ?? 0)
    )
    return sorted[0] || null
  }
  return null
})
const productImageSrc = computed(() => {
  const img = productImage.value
  if (!img) return '/placeholder.svg'
  if (img.image_url) return img.image_url
  if (img.image_path) return assetUrl(img.image_path)
  return '/placeholder.svg'
})

/* price */
const hasVariants = computed(() => Array.isArray(props.product?.variants) && props.product.variants.length > 0)
const minVariantPrice = computed(() => {
  const p = props.product
  if (!p?.variants?.length) return null
  const nums = p.variants.map(v => Number(v.price)).filter(Number.isFinite)
  return nums.length ? Math.min(...nums) : null
})
const priceNumber = computed(() => {
  const p = props.product || {}
  const raw = p.min_variant_price ?? minVariantPrice.value ?? p.price
  const n = Number(raw)
  return Number.isFinite(n) ? n : null
})

/* currency precedence: product -> prop -> MAD (safe default) */
const currencyCode = computed(() =>
  props.product?.currency || props.currency || 'MAD'
)

const formattedPrice = computed(() => {
  const n = priceNumber.value
  const c = currencyCode.value
  if (n == null || !c) return ''
  try {
    return new Intl.NumberFormat(undefined, { style: 'currency', currency: c }).format(n)
  } catch {

    return `${n.toFixed(2)} ${c}`
  }
})
</script>


<template>
  <article
    v-reveal.parallax="index % 2 ? 'left' : 'right'"
    :style="{ transitionDelay: (index % 8) * 60 + 'ms' }"
    class="h-full group/card rounded-xl border border-neutral-200 bg-white hover:border-neutral-300 hover:shadow-sm transition-all duration-300 overflow-hidden"
  >
    <!-- Image only. No overlays, no badges. -->
    <div class="relative aspect-[4/5] bg-neutral-50">
      <img
        :src="productImageSrc"
        :alt="product.name"
        class="absolute inset-0 w-full h-full object-cover transition-transform duration-500 group-hover/card:scale-[1.03]"
        loading="lazy"
        decoding="async"
      />
    </div>

    <!-- Text below the image -->
    <div class="p-3">
      <h3 class="text-[15px] font-medium text-neutral-900 leading-snug line-clamp-2">
        {{ product.name }}
      </h3>

      <div class="mt-1 text-[13px] text-neutral-600">
        {{ formattedPrice || '' }}
      </div>

      <RouterLink
        :to="{ name: 'public.product.show', params: { idOrSlug: product.slug || product.id } }"
        class="mt-2 inline-flex items-center gap-1 text-[12px] font-medium text-neutral-700 hover:text-neutral-900"
        aria-label="View details"
      >
        View details
        <svg viewBox="0 0 24 24" class="w-3.5 h-3.5"><path fill="currentColor" d="M13.2 6.8 12 8l3 3H6v2h9L12 16l1.2 1.2L19.4 11z"/></svg>
      </RouterLink>
    </div>
  </article>
</template>
