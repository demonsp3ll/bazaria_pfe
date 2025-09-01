<!-- src/pages/public/ProductShow.vue -->
<template>
  <section class="max-w-6xl mx-auto p-6" v-if="loaded && product">
    <!-- breadcrumb -->
    <nav class="text-sm text-neutral-500 mb-2" aria-label="Breadcrumb">
      <router-link class="hover:underline" :to="{ name: 'public.shop' }">Shop</router-link>
      <span class="mx-1">/</span>
      <span>{{ product.category?.name || 'Category' }}</span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
      <!-- gallery -->
      <div class="card-3d p-4">
        <div class="aspect-square rounded border overflow-hidden bg-neutral-50 mb-3 relative group">
          <img
            :src="activeImage"
            :alt="product.name"
            class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
            loading="eager"
            decoding="async"
            @error="onImgError"
          />
          <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity bg-black/10">
            <div class="bg-white/90 rounded-full p-2">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"></path>
              </svg>
            </div>
          </div>
        </div>
        <div class="grid grid-cols-5 gap-2">
          <button
            v-for="(img, i) in images"
            :key="img.id || i"
            class="h-16 rounded border overflow-hidden bg-neutral-50 focus:outline-none focus:ring-2 focus:ring-blue-400 transition-all hover:ring-2 hover:ring-blue-300"
            :class="i === activeIndex ? 'ring-2 ring-blue-400' : ''"
            @click="activeIndex = i"
            :aria-label="`Select image ${i + 1} of ${images.length}`"
          >
            <img
              :src="img.url"
              :alt="`Product image ${i + 1}`"
              class="w-full h-full object-cover"
              loading="lazy"
              decoding="async"
              @error="onImgError"
            />
          </button>
        </div>
      </div>

      <!-- details -->
      <div class="space-y-6">
        <header>
          <h1 class="text-3xl font-bold text-neutral-900 leading-tight">{{ product.name }}</h1>

          <!-- vendor line -->
          <div class="mt-3 text-sm text-neutral-600 flex items-center gap-2 flex-wrap">
            <span>by</span>
            <router-link
              v-if="shopSlug"
              class="font-medium text-neutral-900 hover:underline transition-colors"
              :to="{ name: 'public.shop.show', params: { slug: shopSlug } }"
              :title="`Visit ${shopName} shop`"
            >
              {{ shopName }}
            </router-link>
            <span v-else class="font-medium text-neutral-900">{{ vendorName }}</span>

            <template v-if="showShopUI">
              <span class="text-neutral-400">·</span>
              <button
                class="text-neutral-700 hover:text-neutral-900 hover:underline focus:outline-none transition-colors"
                :disabled="followBusy"
                @click="toggleFollow"
                :aria-label="following ? 'Unfollow shop' : 'Follow shop'"
              >
                <span v-if="followBusy">{{ following ? 'Unfollowing...' : 'Following...' }}</span>
                <span v-else-if="following">Following ✓</span>
                <span v-else>Follow shop</span>
              </button>
            </template>
          </div>

          <!-- tags -->
          <div v-if="product.tags?.length" class="mt-3 -ml-0.5 flex flex-wrap gap-1.5">
            <span
              v-for="t in product.tags"
              :key="t.id || t.slug"
              class="inline-flex items-center gap-1 rounded-full bg-neutral-100 text-neutral-700 px-3 py-1 text-xs font-medium hover:bg-neutral-200 transition-colors cursor-default"
              :title="t.slug"
            >
              #{{ t.name || t.slug }}
            </span>
          </div>
        </header>

        <!-- price / stock -->
        <div class="border-t border-b border-gray-200 py-4">
          <div class="text-3xl font-bold text-gray-900">
            <span v-if="selectedVariant">
              {{ money(selectedVariant.price) }}
            </span>
            <span v-else-if="priceRange.min != null && priceRange.max != null && priceRange.min === priceRange.max">
              {{ money(priceRange.min) }}
            </span>
            <span v-else-if="priceRange.min != null">
              From {{ money(priceRange.min) }}
            </span>
            <span v-else>—</span>
          </div>
          <div class="flex items-center gap-3 mt-2">
            <div class="text-sm font-medium" :class="inStock ? 'text-green-700' : 'text-red-700'">
              {{ inStock ? '✓ In stock' : '✗ Out of stock' }}
            </div>
            <div
              v-if="inStock && selectedVariant?.stock_quantity != null && selectedVariant.stock_quantity <= 5"
              class="text-xs text-amber-700 bg-amber-50 px-2 py-1 rounded-full font-medium"
            >
              Only {{ selectedVariant.stock_quantity }} left — order soon
            </div>
          </div>
        </div>

        <!-- variant picker -->
        <div v-if="variants.length">
          <label class="block text-sm font-medium text-neutral-700 mb-2">Choose a variant</label>
          <select
            v-model="selectedVariantId"
            class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
            aria-label="Select product variant"
          >
            <option :value="null">Select a variant...</option>
            <option
              v-for="v in variants"
              :key="v.id"
              :value="v.id"
              :disabled="!v.is_active || v.stock_quantity <= 0"
            >
              {{ v.name }} — {{ money(v.price) }}
              <span v-if="v.stock_quantity > 0">({{ v.stock_quantity }} available)</span>
              <span v-else>(Out of stock)</span>
            </option>
          </select>
          <div v-if="selectedVariant?.sku" class="text-xs text-neutral-500 mt-2">
            SKU: <code class="font-mono bg-neutral-100 px-1 py-0.5 rounded">{{ selectedVariant.sku }}</code>
          </div>
        </div>

        <!-- quantity + actions -->
        <div class="space-y-4">
          <div class="flex items-center gap-4">
            <div class="flex items-center">
              <label for="quantity" class="text-sm font-medium text-neutral-700 mr-3">Quantity:</label>
              <div class="inline-flex items-center rounded-lg border border-gray-300">
                <button
                  class="px-3 py-2 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
                  @click="decrement"
                  :disabled="qty <= 1"
                  aria-label="Decrease quantity"
                >−</button>
                <input
                  id="quantity"
                  class="w-16 text-center border-l border-r border-gray-300 py-2 focus:outline-none"
                  type="number"
                  min="1"
                  v-model.number="qty"
                  @change="normalizeQty"
                  :max="selectedVariant?.stock_quantity ?? 999"
                  aria-label="Product quantity"
                />
                <button
                  class="px-3 py-2 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
                  @click="increment"
                  :disabled="selectedVariant?.stock_quantity != null && qty >= selectedVariant.stock_quantity"
                  aria-label="Increase quantity"
                >+</button>
              </div>
            </div>
          </div>

          <div class="flex items-center gap-3">
            <button
              class="btn-3d-primary px-6 py-3 flex-1 disabled:opacity-50 disabled:cursor-not-allowed font-medium"
              :disabled="!canAdd || adding"
              @click="addToCart"
              :aria-label="adding ? 'Adding to cart...' : 'Add to cart'"
            >
              <span v-if="adding">Adding...</span>
              <span v-else>{{ addLabel }}</span>
            </button>

            <button
              class="btn-3d px-4 py-3 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
              :class="inWishlist ? 'text-red-600' : 'text-neutral-700'"
              :disabled="wishBusy"
              @click="toggleWishlist"
              :title="canWishlist ? (inWishlist ? 'Remove from wishlist' : 'Add to wishlist') : 'Login to add to wishlist'"
              :aria-label="wishBusy ? 'Processing...' : (inWishlist ? 'Remove from wishlist' : 'Add to wishlist')"
            >
              <span v-if="wishBusy">⏳</span>
              <span v-else>♥</span>
            </button>
          </div>
        </div>

        <!-- short description -->
        <div v-if="product.short_description" class="text-neutral-700 text-lg leading-relaxed">
          {{ product.short_description }}
        </div>

        <!-- specs -->
        <div v-if="hasSpecs">
          <h3 class="text-lg font-semibold mb-3 text-neutral-900">
            {{ selectedVariant ? 'Variant Specifications' : 'Specifications' }}
          </h3>
          <div class="bg-gray-50 rounded-lg p-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
              <div v-for="(val, key) in specsPairs" :key="key" class="flex justify-between py-2 border-b border-gray-200 last:border-b-0">
                <span class="text-gray-600 font-medium">{{ key }}</span>
                <span class="text-gray-900 text-right">{{ val }}</span>
              </div>
            </div>
          </div>
        </div>

        <!-- long description -->
        <div v-if="product.description">
          <h3 class="text-lg font-semibold mb-3 text-neutral-900">Description</h3>
          <div class="prose max-w-none text-neutral-700">
            <p class="whitespace-pre-line leading-relaxed">{{ product.description }}</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Shop Overview -->
    <div v-if="shop" class="mt-12 card-3d p-6 grid grid-cols-1 sm:grid-cols-[80px,1fr,auto] gap-6 items-center">
      <div class="h-20 w-20 rounded-xl border overflow-hidden bg-white shadow-sm">
        <img v-if="shop.logo_url" :src="shop.logo_url" :alt="`${shop.shop_name} logo`" class="w-full h-full object-cover" @error="onImgError" />
        <div v-else class="w-full h-full grid place-items-center text-neutral-400 text-xs">No logo</div>
      </div>
      <div>
        <div class="flex items-center gap-3 flex-wrap">
          <router-link
            class="text-xl font-bold text-neutral-900 hover:text-blue-600 hover:underline transition-colors"
            :to="{ name: 'public.shop.show', params: { slug: shop.shop_slug } }"
          >
            {{ shop.shop_name }}
          </router-link>
          <span v-if="shop.is_vacation" class="text-xs px-2 py-1 rounded-full bg-amber-100 text-amber-800 border-amber-200 border font-medium">
            On vacation
          </span>
        </div>
        <div class="text-sm text-neutral-600 mt-2 flex items-center gap-4 flex-wrap">
          <span class="flex items-center gap-1">
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            {{ formatNumber(shop.followers_count || 0) }} followers
          </span>
          <span v-if="shop.location" class="flex items-center gap-1">
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"></path>
            </svg>
            {{ shop.location }}
          </span>
          <span v-if="shop.created_at" class="flex items-center gap-1">
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
              <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"></path>
            </svg>
            Joined {{ new Date(shop.created_at).getFullYear() }}
          </span>
        </div>
      </div>
      <div class="flex items-center gap-3">
        <button class="btn-3d px-4 py-2 font-medium hover:bg-neutral-50 transition-colors" @click="goToShop">
          Visit shop
        </button>
        <button
          v-if="canFollow && shopSlug"
          class="btn-3d px-4 py-2 font-medium transition-colors"
          :class="following ? 'bg-blue-50 text-blue-700' : 'hover:bg-neutral-50'"
          :disabled="followBusy"
          @click="toggleFollow"
        >
          {{ followBusy ? 'Processing...' : (following ? 'Following ✓' : 'Follow shop') }}
        </button>
      </div>
    </div>

    <!-- Review Photos strip -->
    <div v-if="reviewPhotos.length" class="mt-12">
      <h3 class="text-xl font-bold mb-4 text-neutral-900">Photos from reviews</h3>
      <div class="grid grid-cols-3 sm:grid-cols-6 gap-3">
        <img
          v-for="(src,i) in reviewPhotos"
          :key="i"
          :src="src"
          alt="Customer review photo"
          class="h-24 w-full object-cover rounded-lg border hover:shadow-lg transition-shadow cursor-pointer"
          loading="lazy"
          decoding="async"
          @error="onImgError"
          @click="openPhotoModal(src)"
        />
      </div>
    </div>

    <!-- Reviews -->
    <div class="mt-12">
      <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-6">
        <div>
          <h3 class="text-xl font-bold text-neutral-900">Customer reviews</h3>
          <div class="text-sm text-gray-600 mt-2 flex items-center gap-3">
            <span class="text-2xl font-bold text-gray-900">{{ reviewSummary.average?.toFixed(1) || '—' }}</span>
            <span class="text-amber-500 text-lg">{{ starString(Math.round(reviewSummary.average || 0)) }}</span>
            <span class="text-gray-400">·</span>
            <span>{{ formatNumber(actualReviewCount || 0) }} reviews</span>
          </div>
        </div>

        <!-- filters + write review CTA -->
        <div class="flex items-center gap-3 flex-wrap">
          <button
            v-if="canWishlist"
            class="btn-3d px-4 py-2 text-sm"
            @click="openReviewModal"
            :disabled="eligibleCheckBusy"
          >
            {{ eligibleCheckBusy ? 'Checking…' : 'Write a review' }}
          </button>

          <select v-model="rSort" class="rounded-lg border border-neutral-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
            <option value="recent">Most recent</option>
            <option value="rating_desc">Highest rated</option>
            <option value="rating_asc">Lowest rated</option>
            <option value="helpful">Most helpful</option>
          </select>
          <select v-model.number="rRating" class="rounded-lg border border-neutral-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
            <option :value="0">All ratings</option>
            <option v-for="n in [5,4,3,2,1]" :key="n" :value="n">{{ n }}★ & up</option>
          </select>
          <label class="inline-flex items-center gap-2 text-sm cursor-pointer">
            <input type="checkbox" v-model="rWithPhotos" class="rounded border-neutral-300 text-blue-600 focus:ring-blue-500" />
            With photos
          </label>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- histogram -->
        <div class="card-3d p-6 lg:col-span-1">
          <h4 class="font-medium mb-4 text-gray-900">Rating breakdown</h4>
          <div class="text-xs text-gray-500 mb-2" v-if="isDev">
            Debug: {{ actualReviewCount }} reviews, Avg: {{ reviewSummary.average }}
          </div>
          <div v-for="n in [5,4,3,2,1]" :key="n" class="flex items-center gap-3 text-sm mb-3">
            <span class="w-12 text-amber-600 font-medium">{{ n }}★</span>
            <div class="flex-1 h-3 bg-gray-100 rounded-full overflow-hidden">
              <div class="h-full bg-amber-400 transition-all duration-500" :style="{ width: histPct(n) + '%' }"></div>
            </div>
            <span class="w-12 text-right text-gray-600 font-medium">{{ reviewSummary.histogram?.[n] || 0 }}</span>
          </div>
        </div>

        <!-- list -->
        <div class="lg:col-span-2 space-y-4">
          <div v-if="rLoading" class="card-3d p-6 text-center text-neutral-600">
            <div class="inline-flex items-center gap-3">
              <div class="w-5 h-5 border-2 border-neutral-300 border-t-neutral-600 rounded-full animate-spin"></div>
              Loading reviews…
            </div>
          </div>
          <div v-else-if="!reviews.length" class="card-3d p-6 text-center text-gray-600">
            {{ rRating || rWithPhotos ? 'No reviews match your filters.' : 'No reviews yet. Be the first to review this product!' }}
          </div>

          <article v-for="rv in reviews" :key="rv.id" class="card-3d p-6 hover:shadow-lg transition-shadow">
            <div class="flex items-center justify-between mb-3">
              <div class="text-amber-500 text-lg">{{ starString(rv.rating || 0) }}</div>
              <div class="text-xs text-neutral-500 bg-neutral-100 px-2 py-1 rounded-full">
                {{ formatDate(rv.created_at) }}
              </div>
            </div>
            <div class="mb-2 text-base font-semibold text-neutral-900" v-if="rv.title">{{ rv.title }}</div>
            <p class="text-sm text-neutral-700 whitespace-pre-line leading-relaxed">{{ rv.comment }}</p>
            <div v-if="rv.images?.length" class="mt-4 flex gap-3">
              <img
                v-for="(im, i) in rv.images"
                :key="i"
                :src="im"
                alt="Review image"
                class="h-20 w-20 object-cover rounded-lg border hover:shadow-lg transition-shadow cursor-pointer"
                loading="lazy"
                decoding="async"
                @error="onImgError"
                @click="openPhotoModal(im)"
              />
            </div>
            <div v-if="rv.vendor_reply" class="mt-4 text-sm">
              <div class="px-4 py-3 rounded-lg bg-blue-50 border border-blue-200 text-neutral-700">
                <span class="font-semibold text-blue-800">Seller reply:</span> {{ rv.vendor_reply }}
              </div>
            </div>
            <div class="mt-4 flex items-center gap-3">
              <button
                class="px-3 py-1.5 text-sm rounded border border-neutral-300 hover:bg-neutral-50 disabled:opacity-60 disabled:cursor-not-allowed"
                :disabled="hasVotedHelpful(rv.id) || Number(auth?.user?.id) === Number(rv.user_id)"
                @click="markHelpful(rv)"
                :title="hasVotedHelpful(rv.id) ? 'You already marked this review as helpful' : 'Mark as helpful'"
              >
                👍 Helpful · {{ rv.helpful_count || 0 }}
              </button>
              <span v-if="Number(auth?.user?.id) === Number(rv.user_id)" class="text-xs text-neutral-500">You can’t vote on your own review.</span>
            </div>
          </article>

          <!-- pager -->
          <div v-if="rTotalPages > 1" class="flex items-center justify-center gap-3 pt-4">
            <button class="btn-3d px-4 py-2 text-sm disabled:opacity-50 disabled:cursor-not-allowed" :disabled="rPage<=1" @click="rPage--">
              Previous
            </button>
            <span class="text-sm text-neutral-600 bg-neutral-100 px-3 py-1 rounded-full">Page {{ rPage }} of {{ rTotalPages }}</span>
            <button class="btn-3d px-4 py-2 text-sm disabled:opacity-50 disabled:cursor-not-allowed" :disabled="rPage>=rTotalPages" @click="rPage++">
              Next
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Recommendations -->
    <div class="mt-16 space-y-10">
      <div v-if="moreFromShop.length">
        <h3 class="text-xl font-bold mb-4 text-neutral-900">More from {{ shopName }}</h3>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
          <ProductCard
            v-for="(p,i) in moreFromShop"
            :key="p.id"
            :product="p"
            :index="i"
            :in-wishlist="false"
            @toggle-wishlist="handleCardToggleWishlist"
            @add-to-cart="handleCardAddToCart"
          />
        </div>
      </div>

      <div v-if="similarProducts.length">
        <h3 class="text-xl font-bold mb-4 text-neutral-900">You may also like</h3>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
          <ProductCard
            v-for="(p,i) in similarProducts"
            :key="p.id"
            :product="p"
            :index="i"
            :in-wishlist="false"
            @toggle-wishlist="handleCardToggleWishlist"
            @add-to-cart="handleCardAddToCart"
          />
        </div>
      </div>
    </div>
  </section>

  <!-- loading / error -->
  <section class="max-w-6xl mx-auto p-6" v-else>
    <div v-if="loading" class="py-20 text-center text-neutral-600">
      <div class="inline-flex items-center gap-3">
        <div class="w-8 h-8 border-4 border-neutral-300 border-t-neutral-600 rounded-full animate-spin"></div>
        <span class="text-lg">Loading product details...</span>
      </div>
    </div>

    <div v-else class="card-3d p-8 text-center text-neutral-700">
      <div class="text-6xl mb-4">📦</div>
      <h2 class="text-2xl font-bold mb-2">Product not found</h2>
      <p class="text-neutral-600 mb-6">The product you're looking for doesn't exist or has been removed.</p>
      <router-link to="/shop" class="btn-3d-primary px-6 py-3 inline-block font-medium">Back to Shop</router-link>
    </div>
  </section>

  <!-- Review Modal -->
  <div v-if="reviewModalOpen" class="fixed inset-0 z-50">
    <div class="absolute inset-0 bg-black/50" @click="closeReviewModal"></div>

    <div class="absolute inset-0 p-4 grid place-items-center">
      <div class="w-full max-w-xl bg-white rounded-xl shadow-2xl overflow-hidden">
        <header class="px-5 py-4 border-b flex items-center justify-between">
          <h4 class="text-lg font-semibold text-neutral-900">Write a review</h4>
          <button class="text-2xl leading-none px-2" @click="closeReviewModal" aria-label="Close">×</button>
        </header>

        <div class="p-5 space-y-4">
          <div v-if="eligibleCheckBusy" class="text-sm text-neutral-600">Checking eligibility…</div>
          <div v-else-if="!eligibleOrderItemId" class="text-sm text-amber-700 bg-amber-50 border border-amber-200 rounded-lg p-3">
            You can review this item after it’s delivered (or you may have already reviewed it).
          </div>

          <div>
            <label class="block text-sm font-medium text-neutral-700 mb-2">Rating</label>
            <div class="flex gap-1 text-2xl">
              <button v-for="n in 5" :key="n" type="button" class="leading-none" @click="reviewForm.rating = n" :aria-label="`Rate ${n} star${n>1?'s':''}`">
                <span :class="n <= reviewForm.rating ? 'text-amber-500' : 'text-neutral-300'">★</span>
              </button>
            </div>
            <p v-if="reviewTouched && !reviewForm.rating" class="mt-1 text-xs text-red-600">Please select a rating.</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-neutral-700 mb-1">Title (optional)</label>
            <input v-model.trim="reviewForm.title" type="text" maxlength="255" class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500" placeholder="Great quality!" />
          </div>

          <div>
            <label class="block text-sm font-medium text-neutral-700 mb-1">Comment</label>
            <textarea v-model.trim="reviewForm.comment" rows="4" class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500" placeholder="Tell others what you liked or didn’t like…"></textarea>
          </div>

          <div>
            <div class="flex items-center justify-between mb-2">
              <label class="block text-sm font-medium text-neutral-700">Photos (up to 6)</label>
              <span class="text-xs text-neutral-500">{{ reviewFiles.length }}/6</span>
            </div>

            <input
              id="review-images"
              type="file"
              accept="image/*"
              multiple
              class="block w-full text-sm text-neutral-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border file:border-neutral-300 file:bg-white file:text-neutral-700 hover:file:bg-neutral-50"
              @change="onReviewFilesSelected"
            />

            <div v-if="reviewFileItems.length" class="mt-3 flex flex-wrap gap-3">
              <div v-for="(it, i) in reviewFileItems" :key="it.id" class="relative h-20 w-20 rounded-lg overflow-hidden border">
                <img :src="it.url" alt="Selected image" class="h-full w-full object-cover" />
                <button type="button" class="absolute top-1 right-1 bg-white/80 hover:bg-white text-xs rounded px-1" @click="removeReviewFile(i)" aria-label="Remove image">×</button>
              </div>
            </div>

            <p v-if="reviewError" class="mt-2 text-xs text-red-600">{{ reviewError }}</p>
          </div>
        </div>

        <footer class="px-5 py-4 border-t flex items-center justify-end gap-2">
          <button class="btn-3d px-4 py-2" @click="closeReviewModal" :disabled="reviewBusy">Cancel</button>
          <button class="btn-3d-primary px-5 py-2" @click="submitReview" :disabled="reviewBusy || !eligibleOrderItemId">
            <span v-if="reviewBusy">Submitting…</span>
            <span v-else>Submit review</span>
          </button>
        </footer>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '@/lib/api'
import { assetUrl } from '@/lib/products'
import { useAuthStore } from '@/store/auth'
import * as guestCart from '@/lib/guestCart'
import ProductCard from '@/components/ProductCard.vue'

const props = defineProps({
  idOrSlug: { type: [String, Number], default: null }
})

const PLACEHOLDER = '/placeholder.svg'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const isDev = import.meta.env.DEV
const shippingOpen = ref(false)
const returnOpen   = ref(false)
const shippingText = computed(() => (shop?.value?.shipping_policy || '').trim())
const returnText   = computed(() => (shop?.value?.return_policy || '').trim())

const isAuthedShopper = computed(
  () => Boolean(auth?.token) && ['buyer','vendor'].includes((auth?.user?.role || '').toLowerCase())
)
const canWishlist = computed(() =>
  Boolean(auth?.token) && ['buyer','vendor'].includes((auth?.user?.role || '').toLowerCase())
)
const canFollow = computed(() =>
  Boolean(auth?.token) && ['buyer','vendor'].includes((auth?.user?.role || '').toLowerCase())
)

const idOrSlug = computed(() => props.idOrSlug ?? route.params.idOrSlug)

const loading = ref(true)
const loaded  = ref(false)
const product = ref(null)
const images  = ref([])
const activeIndex = ref(0)


const vendor = computed(() => product.value?.vendor || null)
const vendorId = computed(() => vendor.value?.id || null)
const shopSlug = computed(() => vendor.value?.shop_slug || '')
const shopName = computed(() => vendor.value?.shop_name || vendorName.value)
const showShopUI = computed(() => Boolean(shopSlug.value))
const shop = ref(null)


const following = ref(false)
const followBusy = ref(false)


const inWishlist = ref(false)

const variants = computed(() => product.value?.variants || [])
const selectedVariantId = ref(null)
const selectedVariant = computed(() =>
  variants.value.find(v => v.id === selectedVariantId.value) || null
)

function toggleShipping() {
  shippingOpen.value = !shippingOpen.value
  if (shippingOpen.value) returnOpen.value = false
}
function toggleReturn() {
  returnOpen.value = !returnOpen.value
  if (returnOpen.value) shippingOpen.value = false
}



const priceRange = computed(() => {
  if (Array.isArray(variants.value) && variants.value.length) {
    const nums = variants.value.map(v => Number(v?.price)).filter(n => Number.isFinite(n))
    if (nums.length) return { min: Math.min(...nums), max: Math.max(...nums) }
  }
  const mv = product.value?.min_variant_price
  if (mv != null && mv !== '') {
    const n = Number(mv); if (Number.isFinite(n)) return { min: n, max: n }
  }
  const p = product.value?.price
  if (p != null && p !== '') {
    const n = Number(p); if (Number.isFinite(n)) return { min: n, max: n }
  }
  return { min: null, max: null }
})

const qty = ref(1)
const adding = ref(false)
const justAdded = ref(0)
const wishBusy = ref(false)

const addLabel = computed(() => (justAdded.value ? 'Added ✓' : 'Add to cart'))


const reviews = ref([])
const reviewSummary = ref({ average: 0, count: 0, histogram: { 5:0, 4:0, 3:0, 2:0, 1:0 } })
const rPage = ref(1)
const rPerPage = ref(5)
const rTotalPages = ref(1)
const rTotalCount = ref(0)
const rSort = ref('recent')
const rRating = ref(0)
const rWithPhotos = ref(false)
const rLoading = ref(false)

const actualReviewCount = computed(() => rTotalCount.value || reviewSummary.value.count || 0)
const reviewPhotos = computed(() => reviews.value.flatMap(r => r.images || []).slice(0, 12))

const moreFromShop = ref([])
const similarProducts = ref([])

watch(() => product.value?.id, (id) => {
  if (id) {
    rPage.value = 1
    fetchReviewSummary()
    fetchReviews()
  }
})
watch([rPage, rSort, rRating, rWithPhotos], fetchReviews)
watch([rSort, rRating, rWithPhotos], () => { rPage.value = 1 })
watch(idOrSlug, () => { if (idOrSlug.value) fetchProduct() })

onMounted(fetchProduct)

async function fetchProduct () {
  loading.value = true; loaded.value = false; product.value = null
  try {
    const param = idOrSlug.value
    let data = null

    if (/^\d+$/.test(String(param))) {
      const res = await api.get(`/products/${param}`)
      data = res.data
    } else {
      const res = await api.get('/products', { params: { q: param } })
      const list = res.data?.data || []
      data = list.find(p => p.slug === param) || list[0]
      if (data?.id) {
        const res2 = await api.get(`/products/${data.id}`)
        data = res2.data
      }
    }

    if (!data || data.status !== 'active') {
      loading.value = false; loaded.value = false
      return
    }


    const imgs = (data.images || []).map(m => ({
      id: m.id,
      url: m.image_url || (m.image_path ? assetUrl(m.image_path) : PLACEHOLDER),
      is_primary: !!(m.is_primary || m.is_cover)
    }))
    images.value = imgs.length ? imgs.sort((a,b) => (b.is_primary - a.is_primary)) : [{
      id: 'ph', url: PLACEHOLDER, is_primary: true
    }]
    product.value = data
    activeIndex.value = 0


    if (variants.value.length) {
      const firstOk = variants.value.find(v => v.is_active && v.stock_quantity > 0) || variants.value[0]
      selectedVariantId.value = firstOk?.id || null
    }

    qty.value = 1


    if (shopSlug.value) {
      try {
        const { data: s } = await api.get(`/shop/${shopSlug.value}`)
        shop.value = s
      } catch (error) {
        console.warn('Failed to fetch shop data:', error)
        shop.value = null
      }
    }


    if (canFollow.value && vendorId.value) {
      try {
        const r = await api.get('/buyer/follows', { params: { per_page: 100 } })
        const list = Array.isArray(r.data?.data) ? r.data.data : (Array.isArray(r.data) ? r.data : [])
        following.value = list.some(it =>
          String((it.vendor?.id) ?? it.vendor_id ?? it.id) === String(vendorId.value)
        )
      } catch (error) {
        console.warn('Failed to fetch follow state:', error)
        following.value = false
      }
    }


    inWishlist.value = false
    if (canWishlist.value && data?.id) {
      try {
        const resp = await api.get('/buyer/wishlist', { params: { with_products: 1 } })
        inWishlist.value = isInWishlist(resp.data, data.id)
      } catch (e) {
        inWishlist.value = false
      }
    }

    loaded.value = true
    trackView(data.id)


    fetchRecommendations()
  } catch (e) {
    console.error('Failed to fetch product:', e)
  } finally {
    loading.value = false
  }
}

function isInWishlist(payload, pid) {
  const arr = Array.isArray(payload?.products) ? payload.products
           : Array.isArray(payload?.data) ? payload.data
           : Array.isArray(payload?.items) ? payload.items
           : Array.isArray(payload) ? payload
           : []
  return arr.some(x => String((x.product?.id) ?? x.id ?? x.product_id) === String(pid))
}

async function fetchReviewSummary () {
  if (!product.value?.id) return
  try {
    const { data } = await api.get(`/products/${product.value.id}/reviews/summary`)
    reviewSummary.value = {
      average: Number(data?.average ?? data?.avg ?? 0),
      count: Number(data?.count ?? data?.total ?? 0),
      histogram: data?.histogram || { 5:0,4:0,3:0,2:0,1:0 }
    }
  } catch (error) {
    console.warn('Failed to fetch review summary:', error)
    reviewSummary.value = { average: 0, count: 0, histogram: { 5:0,4:0,3:0,2:0,1:0 } }
  }
}

async function fetchReviews () {
  if (!product.value?.id) return
  rLoading.value = true
  try {
    const { data } = await api.get(`/products/${product.value.id}/reviews`, {
      params: {
        page: rPage.value,
        per_page: rPerPage.value,
        sort: rSort.value,
        rating_gte: rRating.value || undefined,
        with_photos: rWithPhotos.value ? 1 : undefined,
      }
    })

    const payload = (data && typeof data === 'object') ? data : {}
    const listCandidate =
      Array.isArray(payload.data) ? payload.data :
      Array.isArray(payload.reviews) ? payload.reviews :
      Array.isArray(payload.items) ? payload.items :
      (Array.isArray(data) ? data : [])

    const list = (listCandidate || []).map(r => ({
      ...r,
      images: Array.isArray(r.images) ? r.images : (typeof r.images === 'string' ? [r.images] : [])
    }))

    reviews.value = list
    rTotalPages.value = Number(payload.last_page ?? payload.meta?.last_page ?? payload.pagination?.last_page ?? 1)
    rTotalCount.value = Number(payload.total ?? payload.meta?.total ?? payload.count ?? list.length)

 const providedSum = Object.values(reviewSummary.value.histogram || {})
  .reduce((a, b) => a + Number(b || 0), 0)

if (rTotalCount.value > 0 && (reviewSummary.value.count === 0 || providedSum === 0)) {
  reviewSummary.value.count = rTotalCount.value
  const histogram = { 5: 0, 4: 0, 3: 0, 2: 0, 1: 0 }
  let totalRating = 0
  list.forEach(review => {
    const rating = Math.floor(Number(review.rating || 0))
    if (rating >= 1 && rating <= 5) {
      histogram[rating]++
      totalRating += rating
    }
  })
  reviewSummary.value.histogram = histogram
  if (!reviewSummary.value.average && list.length > 0) {
    reviewSummary.value.average = totalRating / list.length
  }
}

  } catch (error) {
    console.warn('Failed to fetch reviews:', error)
    reviews.value = []
    rTotalPages.value = 1
    rTotalCount.value = 0
  } finally {
    rLoading.value = false
  }
}

async function fetchRecommendations () {
  const id = product.value?.id
  const cat = product.value?.category_id
  const slug = shopSlug.value

  const promises = []

  if (slug) {
    promises.push(
      api.get(`/shop/${slug}/products`, { params: { per_page: 8 } })
        .then(({ data }) => {
          const arr = data?.data || data || []
          moreFromShop.value = arr.filter(p => p.id !== id).slice(0, 8)
        })
        .catch(error => {
          console.warn('Failed to fetch shop products:', error)
          moreFromShop.value = []
        })
    )
  }

  if (cat) {
    promises.push(
      api.get('/products', { params: { category_id: cat, per_page: 8 } })
        .then(({ data }) => {
          const arr = data?.data || data || []
          similarProducts.value = arr.filter(p => p.id !== id).slice(0, 8)
        })
        .catch(error => {
          console.warn('Failed to fetch similar products:', error)
          similarProducts.value = []
        })
    )
  }

  await Promise.allSettled(promises)
}

async function toggleFollow () {
  if (!canFollow.value) {
    return router.push({ path: '/login', query: { redirect: route.fullPath } })
  }
  if (!vendorId.value || followBusy.value) return


  if (Number(auth?.user?.vendor?.id || 0) === Number(vendorId.value)) {
    console.warn('Cannot follow your own shop')
    return
  }

  followBusy.value = true
  const was = following.value
  const delta = was ? -1 : 1


  following.value = !was
  if (shop.value) shop.value.followers_count = Math.max(0, Number(shop.value.followers_count || 0) + delta)
  if (product.value?.vendor) {
    product.value.vendor.followers_count = Math.max(0, Number(product.value.vendor.followers_count || 0) + delta)
  }

  try {
    if (was) {
      await api.delete(`/buyer/follows/${vendorId.value}`)
    } else {
      await api.post(`/buyer/follows/${vendorId.value}`)
    }
  } catch (e) {

    following.value = was
    if (shop.value) shop.value.followers_count = Math.max(0, Number(shop.value.followers_count || 0) - delta)
    if (product.value?.vendor) {
      product.value.vendor.followers_count = Math.max(0, Number(product.value.vendor.followers_count || 0) - delta)
    }

    if (e?.response?.status === 401) {
      return router.push({ path: '/login', query: { redirect: route.fullPath } })
    }
    console.error('Follow toggle failed:', e?.response?.data?.message || e.message)
  } finally {
    followBusy.value = false
  }
}

function goToShop () {
  if (shopSlug.value) {
    router.push({ name: 'public.shop.show', params: { slug: shopSlug.value } })
  }
}

async function trackView (productId) {
  try {
    const origin   = window.location.origin
    const prevPath = sessionStorage.getItem('__prev_path') || ''
    const spaRef   = prevPath ? origin + prevPath : null
    const headerRef= document.referrer || null

    const { data, status } = await api.post('/products/views', {
      product_id: productId,
      referer_url: headerRef || spaRef || null,
    })


    console.debug('[views] product', productId, { status, created: !!data?.created })
  } catch (e) {
    const s = e?.response?.status
    console.warn('[views] failed', { status: s, data: e?.response?.data, msg: e?.message })
  }
}



function onImgError (e) {
  if (e?.target && e.target.src !== location.origin + PLACEHOLDER) {
    e.target.src = PLACEHOLDER
  }
}
const activeImage = computed(() => images.value[activeIndex.value]?.url || PLACEHOLDER)

const vendorName = computed(() => {
  const u = product.value?.vendor?.user
  if (!u) return 'Vendor'
  return [u.first_name, u.last_name].filter(Boolean).join(' ') || u.email || 'Vendor'
})

const inStock = computed(() => {
  if (!variants.value.length) return product.value?.stock_quantity > 0 || true
  return !!(selectedVariant.value && selectedVariant.value.stock_quantity > 0)
})


const helpfulKey = computed(() => `helpful_reviews_u${Number(auth?.user?.id) || 'guest'}`);

function loadHelpfulSet () {
  try {
    const raw = localStorage.getItem(helpfulKey.value);
    return new Set(raw ? JSON.parse(raw) : []);
  } catch {
    return new Set();
  }
}
const helpfulVoted = ref(loadHelpfulSet());
watch(() => auth?.user?.id, () => { helpfulVoted.value = loadHelpfulSet(); });

const hasVotedHelpful = (rid) => helpfulVoted.value.has(Number(rid));


async function markHelpful (rv) {
  if (!auth?.token) {
    return router.push({ path: '/login', query: { redirect: route.fullPath } });
  }

  const rid = Number(rv.id);
  const isSelf = Number(auth?.user?.id) === Number(rv.user_id);
  if (isSelf || hasVotedHelpful(rid)) return;

  try {
    const { data } = await api.post(`/buyer/reviews/${rid}/helpful`);
    rv.helpful_count = Number(data?.helpful_count ?? (rv.helpful_count || 0) + 1);
    helpfulVoted.value.add(rid);
    localStorage.setItem(helpfulKey.value, JSON.stringify([...helpfulVoted.value]));
  } catch (e) {
    const status = e?.response?.status;
    const msg = String(e?.response?.data?.message || '');
    if (status === 422 && /already/i.test(msg)) {
      helpfulVoted.value.add(rid);
      localStorage.setItem(helpfulKey.value, JSON.stringify([...helpfulVoted.value]));
      const serverCount = Number(e?.response?.data?.helpful_count);
      if (Number.isFinite(serverCount)) rv.helpful_count = serverCount;
      return;
    }
    console.error('Helpful vote failed:', e?.response?.data || e);
  }
}



const reviewModalOpen   = ref(false)
const reviewBusy        = ref(false)
const reviewTouched     = ref(false)
const reviewError       = ref('')
const eligibleOrderItemId = ref(null)
const eligibleCheckBusy = ref(false)

const reviewFiles = ref([])
const reviewFileItems = ref([])

const reviewForm = ref({
  rating: 0,
  title: '',
  comment: ''
})

function resetReviewState () {
  for (const it of reviewFileItems.value) {
    try { URL.revokeObjectURL(it.url) } catch {}
  }
  reviewFileItems.value = []
  reviewFiles.value = []
  reviewForm.value = { rating: 0, title: '', comment: '' }
  reviewTouched.value = false
  reviewError.value = ''
  eligibleOrderItemId.value = null
}

async function openReviewModal () {
  if (!canWishlist.value) {
    return router.push({ path: '/login', query: { redirect: route.fullPath } })
  }
  resetReviewState()
  reviewModalOpen.value = true
  eligibleCheckBusy.value = true
  try {
    const { data } = await api.get('/buyer/reviews/eligible')
    const items = Array.isArray(data?.data) ? data.data : (Array.isArray(data) ? data : [])
    const match = items.find(it => String(it.product_id) === String(product.value?.id))
    // prefer explicit order_item_id; fall back to the item's own id
    eligibleOrderItemId.value = match ? Number(match.order_item_id ?? match.id) : null
  } catch (e) {
    console.warn('Eligibility check failed:', e)
    eligibleOrderItemId.value = null
  } finally {
    eligibleCheckBusy.value = false
  }
}


function closeReviewModal () {
  reviewModalOpen.value = false
  resetReviewState()
}

function onReviewFilesSelected (e) {
  const files = Array.from(e.target.files || [])
  const room = Math.max(0, 6 - reviewFiles.value.length)
  const picked = files.slice(0, room)

  for (const f of picked) {
    if (f.size > 6 * 1024 * 1024) {
      reviewError.value = 'One or more files are over 6MB.'
      return
    }
  }

  let counter = reviewFileItems.value.length
  for (const f of picked) {
    const url = URL.createObjectURL(f)
    reviewFiles.value.push(f)
    reviewFileItems.value.push({ id: ++counter, file: f, url })
  }
  reviewError.value = ''
  e.target.value = ''
}

function removeReviewFile (idx) {
  const it = reviewFileItems.value[idx]
  if (it) {
    try { URL.revokeObjectURL(it.url) } catch {}
  }
  reviewFileItems.value.splice(idx, 1)
  reviewFiles.value.splice(idx, 1)
}

async function submitReview () {
  reviewTouched.value = true
  reviewError.value = ''

  if (!eligibleOrderItemId.value) {
    reviewError.value = 'You’re not eligible to review this item yet.'
    return
  }
  if (!reviewForm.value.rating) {
    reviewError.value = 'Please select a rating.'
    return
  }

  reviewBusy.value = true
  try {
    const fd = new FormData()
    fd.append('product_id', String(product.value.id))
    fd.append('order_item_id', String(eligibleOrderItemId.value))
    fd.append('rating', String(reviewForm.value.rating))
    if (reviewForm.value.title)   fd.append('title', reviewForm.value.title)
    if (reviewForm.value.comment) fd.append('comment', reviewForm.value.comment)

    for (const f of reviewFiles.value) {
      fd.append('images[]', f)
    }

    await api.post('/buyer/reviews', fd, { headers: { 'Content-Type': 'multipart/form-data' } })

    await Promise.all([fetchReviews(), fetchReviewSummary()])
    closeReviewModal()
} catch (e) {
  const resp = e?.response?.data;
  // show the backend's exact validation errors (field -> message)
  const errs = resp?.errors || {};
  console.error('Validation errors:', errs);
  // put something human-readable on screen
  reviewError.value =
    Object.entries(errs)
      .map(([field, msgs]) => `${field}: ${Array.isArray(msgs) ? msgs[0] : msgs}`)
      .join('\n') ||
    resp?.message ||
    'Failed to submit review.';
} finally {
  reviewBusy.value = false;
}

}



const specsPairs = computed(() => {
  const v = selectedVariant.value
  let raw =
    v?.specifications ??
    v?.attributes ??
    v?.options ??
    product.value?.specifications ??
    product.value?.attributes ??
    {}

  if (typeof raw === 'string') { try { raw = JSON.parse(raw) } catch {} }

  if (Array.isArray(raw)) {
    const entries = raw
      .map(item => Array.isArray(item) ? item : [item?.key ?? item?.name, item?.value ?? item?.val])
      .filter(([k, val]) => k && val != null && String(val).length)
    return Object.fromEntries(entries)
  }

  if (raw && typeof raw === 'object') {
    return Object.fromEntries(Object.entries(raw).filter(([, val]) => val != null && String(val).length))
  }

  return {}
})
const hasSpecs = computed(() => Object.keys(specsPairs.value).length > 0)


function money (n) {
 return new Intl.NumberFormat(undefined, { style: 'currency', currency: 'MAD' }).format(Number(n || 0))}
function formatNumber (n) {
  try { return new Intl.NumberFormat().format(Number(n || 0)) } catch { return String(n || 0) }
}
function starString (n) {
  const x = Math.max(0, Math.min(5, Math.floor(Number(n) || 0)))
  return '★'.repeat(x) + '☆'.repeat(5 - x)
}
function histPct (stars) {
  const total = actualReviewCount.value || 0
  const v = reviewSummary.value.histogram?.[stars] || 0
  return total ? Math.round((v / total) * 100) : 0
}
function formatDate (d) {
  if (!d) return ''
  try {
    return new Date(d).toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' })
  } catch {
    return String(d)
  }
}


function increment () { qty.value = clampQty(qty.value + 1) }
function decrement () { qty.value = clampQty(qty.value - 1) }
function normalizeQty () { qty.value = clampQty(qty.value) }
function clampQty (q) {
  let max = 999
  if (selectedVariant.value?.stock_quantity > 0) {
    max = Math.max(1, selectedVariant.value.stock_quantity)
  } else if (product.value?.stock_quantity > 0) {
    max = Math.max(1, product.value.stock_quantity)
  }
  return Math.max(1, Math.min(max, Math.floor(Number(q) || 1)))
}
const canAdd = computed(() => (variants.value.length && !selectedVariant.value) ? false : (inStock.value && qty.value >= 1))

async function addToCart () {
  if (!canAdd.value || adding.value) return
  adding.value = true
  justAdded.value = Date.now()
  const payload = { product_id: product.value.id, variant_id: selectedVariant.value?.id || null, quantity: qty.value }

  try {
    if (isAuthedShopper.value) {
      await api.post('/buyer/cart/items', payload)
    } else {
      guestCart.addItem(payload)
    }
    setTimeout(() => { if (Date.now() - justAdded.value >= 1500) justAdded.value = 0 }, 1600)
  } catch (e) {
    console.error('Add to cart failed:', e)
  } finally {
    adding.value = false
  }
}

async function toggleWishlist () {
  if (!canWishlist.value) {
    return router.push({ path: '/login', query: { redirect: route.fullPath } })
  }
  if (wishBusy.value || !product.value?.id) return

  wishBusy.value = true
  const was = inWishlist.value

  inWishlist.value = !was
  try {
    if (was) {
      await api.delete(`/buyer/wishlist/${product.value.id}`)
    } else {
      await api.post(`/buyer/wishlist/${product.value.id}`)
    }
  } catch (e) {
    inWishlist.value = was
    console.error('Wishlist toggle failed:', e?.response?.data?.message || e.message)
  } finally {
    wishBusy.value = false
  }
}

async function handleCardToggleWishlist (p) {
  if (!canWishlist.value) { return router.push({ path: '/login', query: { redirect: route.fullPath } }) }
  try {
    await api.post(`/buyer/wishlist/${p.id}`)
  } catch {
    try { await api.delete(`/buyer/wishlist/${p.id}`) } catch (e2) {
      console.error('Wishlist toggle (card) failed:', e2)
    }
  }
}
async function handleCardAddToCart (p) {
  try {
    const v = Array.isArray(p?.variants) && p.variants.length
      ? (p.variants.find(x => x.is_active && Number(x.stock_quantity) > 0) || p.variants[0])
      : null
    const payload = { product_id: p.id, variant_id: v?.id || null, quantity: 1 }
    if (isAuthedShopper.value) {
      await api.post('/buyer/cart/items', payload)
    } else {
      guestCart.addItem(payload)
    }
  } catch (e) {
    console.error('Add to cart (card) failed:', e)
  }
}

function openPhotoModal (src) {
  try { window.open(src, '_blank', 'noopener') } catch {}
}


watch(route, (to) => {
  sessionStorage.setItem('__prev_path', to.fullPath)
}, { immediate: true })
</script>

<style scoped>
.prose :where(p):not(:where([class~="not-prose"] *)) { margin: 0; }
.line-clamp-1 { display: -webkit-box; -webkit-line-clamp: 1; -webkit-box-orient: vertical; overflow: hidden; }
.line-clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.hover\:scale-105:hover { transform: scale(1.05); }
.hover\:-translate-y-1:hover { transform: translateY(-0.25rem); }
.focus\:ring-2:focus { outline: 2px solid transparent; outline-offset: 2px; box-shadow: 0 0 0 2px #3b82f6; }
.transition-transform { transition: transform 0.3s ease; }
.transition-colors { transition: color 0.3s ease, background-color 0.3s ease; }
.transition-shadow { transition: box-shadow 0.3s ease; }
.transition-all { transition: all 0.3s ease; }
.btn-3d:disabled, .btn-3d-primary:disabled { opacity: 0.6; cursor: not-allowed; transform: none; }
@keyframes spin { to { transform: rotate(360deg); } }
.animate-spin { animation: spin 1s linear infinite; }
.mini-collapse-enter-active,
.mini-collapse-leave-active { transition: all .18s ease; }
.mini-collapse-enter-from,
.mini-collapse-leave-to { max-height: 0; opacity: 0; }
.mini-collapse-enter-to,
.mini-collapse-leave-from { max-height: 10rem; opacity: 1; }
</style>
