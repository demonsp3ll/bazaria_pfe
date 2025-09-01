<!-- src/admin/pages/products/AdminProductsSearch.vue -->
<template>
  <div class="p-6 bg-white rounded-lg shadow-sm">
    <div class="mb-2">
      <h2 class="text-2xl font-bold text-gray-900 mb-2">Products Management</h2>
      <p class="text-gray-600">Search and filter products to manage approval, moderation, and listings</p>
    </div>

    <div v-if="uiError" class="mb-4 p-3 rounded border border-red-200 bg-red-50 text-red-700 text-sm">
      {{ uiError }}
    </div>
    <div v-if="uiSuccess" class="mb-4 p-3 rounded border border-green-200 bg-green-50 text-green-700 text-sm">
      {{ uiSuccess }}
    </div>

    <!-- Search & Filter Form -->
    <div class="bg-gray-50 p-4 rounded-lg mb-6">
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
        <!-- Search Input -->
        <div class="lg:col-span-2">
          <label class="block text-sm font-medium text-gray-700 mb-1">Search Products</label>
          <input
            v-model="filters.search"
            type="text"
            placeholder="Product name, slug, or variant SKU…"
            @keyup.enter="onSearchClick"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
          />
        </div>

        <!-- Status Filter -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
          <select
            v-model="filters.status"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          >
            <option value="">All Statuses</option>
            <option value="draft">Draft</option>
            <option value="pending">Pending</option>
            <option value="active">Active</option>
            <option value="rejected">Rejected</option>
            <option value="suspended">Suspended</option>
          </select>
        </div>

        <!-- Category Filter (parent or child) -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Category</label>
          <select
            v-model="filters.category_id"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          >
            <option value="">All Categories</option>
            <option v-for="c in flatCategories" :key="c.id" :value="String(c.id)">
              {{ c.label }}
            </option>
          </select>
        </div>
      </div>

      <!-- Additional Filters Row -->
      <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-4 mb-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Vendor (shop/person)</label>
          <input
            v-model="filters.vendor_name"
            type="text"
            placeholder="e.g. bloom"
            @keyup.enter="onSearchClick"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Featured</label>
          <select
            v-model="filters.is_featured"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          >
            <option value="">All</option>
            <option value="1">Featured only</option>
            <option value="0">Non-featured</option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Min Views</label>
          <input
            v-model.number="filters.views_min"
            type="number"
            min="0"
            placeholder="0"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">From (YYYY-MM-DD)</label>
          <input
            v-model="filters.from"
            type="date"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">To (YYYY-MM-DD)</label>
          <input
            v-model="filters.to"
            type="date"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-3">
        <button
          @click="onSearchClick"
          :disabled="loading"
          class="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-2"
        >
          <svg v-if="loading" class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
          </svg>
          Search Products
        </button>
<button
  @click="exportCsvCurrentPage"
  :disabled="loading || !results.products.length"
  class="bg-emerald-600 text-white px-6 py-2 rounded-md hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-2"
  title="Export current page to CSV"
>
  Export CSV
</button>
        <button @click="clearFilters" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-300">
          Clear Filters
        </button>

        <div class="ml-auto flex items-center gap-2">
          <label class="text-sm text-gray-600">Per page</label>
          <select v-model.number="perPage" class="px-2 py-1 border border-gray-300 rounded-md">
            <option :value="10">10</option>
            <option :value="20">20</option>
            <option :value="50">50</option>
            <option :value="100">100</option>
          </select>
        </div>
      </div>
    </div>

    <!-- Quick Stats -->
    <div v-if="hasResults" class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
      <div class="bg-blue-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-blue-600">{{ results.total }}</div>
        <div class="text-sm text-blue-800">Total Found</div>
      </div>
      <div class="bg-gray-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-gray-600">{{ results.inactive }}</div>
        <div class="text-sm text-gray-800">Inactive</div>
      </div>
      <div class="bg-green-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-green-600">{{ results.active }}</div>
        <div class="text-sm text-green-800">Active</div>
      </div>
      <div class="bg-yellow-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-yellow-600">{{ results.pending }}</div>
        <div class="text-sm text-yellow-800">Pending Review</div>
      </div>
      <div class="bg-red-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-red-600">{{ results.rejected }}</div>
        <div class="text-sm text-red-800">Rejected</div>
      </div>
    </div>

    <!-- Empty/No Results -->
    <div v-if="!hasResults && !loading && !hasSearched" class="text-center py-12">
      <div class="mx-auto h-24 w-24 text-gray-400 mb-4">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
        </svg>
      </div>
      <h3 class="text-lg font-medium text-gray-900 mb-2">Search Products</h3>
      <p class="text-gray-600 mb-4">Use the filters above to search and manage products</p>
      <p class="text-sm text-gray-500">Start by entering a product name or vendor</p>
    </div>

    <div v-if="!hasResults && !loading && hasSearched" class="text-center py-12">
      <div class="mx-auto h-24 w-24 text-gray-400 mb-4">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9.172 16.172a4 4 0 015.656 0M9 12h6m-6-4h6m2 5.291A7.962 7.962 0 0118 12M6 20.09A7.962 7.962 0 016 12a8 8 0 1116 0 8 8 0 01-16 0z"></path>
        </svg>
      </div>
      <h3 class="text-lg font-medium text-gray-900 mb-2">No products found</h3>
      <p class="text-gray-600">Try adjusting your search criteria or filters</p>
    </div>

    <!-- Results Table -->
    <div v-if="hasResults" class="bg-white rounded-lg border overflow-x-auto">
      <div class="p-4 border-b flex items-center justify-between">
        <h3 class="text-lg font-medium text-gray-900">Search Results ({{ results.total }})</h3>
        <div class="text-sm text-gray-500">Page {{ page }} of {{ lastPage }}</div>
      </div>

      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
  <tr>
    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">ID</th>
    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Product</th>
    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Vendor</th>
    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Shop</th>
    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Category</th>
    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Price</th>
    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Featured</th>
    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Status</th>
    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Created</th>
    <th class="px-4 py-2 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Actions</th>
  </tr>
</thead>
        <tbody class="bg-white divide-y divide-gray-100">
          <tr v-for="p in results.products" :key="p.id" class="hover:bg-gray-50">
  <td class="px-4 py-2 text-sm text-gray-700">{{ p.id }}</td>
  <td class="px-4 py-2">
    <div class="text-sm font-medium text-gray-900">{{ p.name }}</div>
    <div class="text-xs text-gray-500">{{ p.slug }}</div>
  </td>

  <!-- Vendor (person/email only) -->
  <td class="px-4 py-2">
    <div class="text-sm text-gray-900">{{ p.vendor_name || '—' }}</div>
  </td>

  <!-- NEW: Shop column -->
  <td class="px-4 py-2 text-sm text-gray-700">
    {{ p.shop_name || '—' }}
  </td>

  <td class="px-4 py-2 text-sm text-gray-700">
    {{ categoryName(p.category_id) }}
  </td>
  <td class="px-4 py-2 text-sm text-gray-700">
    {{ formatPrice(p.price) }}
  </td>
  <td class="px-4 py-2">
    <span
      class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium"
      :class="p.is_featured ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600'"
    >
      {{ p.is_featured ? 'Yes' : 'No' }}
    </span>
  </td>
  <td class="px-4 py-2">
    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium" :class="statusClass(p.status)">
      {{ p.status }}
    </span>
  </td>
  <td class="px-4 py-2 text-sm text-gray-700">
    {{ formatDate(p.created_at) }}
  </td>

            <!-- Actions / Moderation menu -->
            <td class="px-4 py-2 text-right relative">
              <div class="inline-flex items-center gap-2">
                <button
                  class="px-3 py-1.5 text-sm rounded border border-gray-300 hover:bg-gray-50"
                  @click.stop="goShow(p)"
                  :disabled="loading"
                >
                  View
                </button>

                <div class="relative">
                  <button
                    class="px-3 py-1.5 text-sm rounded border border-gray-300 hover:bg-gray-50"
                    @click.stop="toggleMenu(p.id)"
                    :aria-expanded="openMenuId === p.id"
                    aria-haspopup="true"
                  >
                    Moderate ▾
                  </button>

                  <div
                    v-if="openMenuId === p.id"
                    @click.stop
                    @keydown.esc="closeMenu"
                    class="absolute right-0 mt-2 w-56 bg-white border border-gray-200 rounded-md shadow-lg z-10"
                  >
                    <div class="py-1">
                      <button
                        class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50"
                        @click.stop="goShow(p)"
                      >
                        Open details
                      </button>
                      <div class="my-1 border-t border-gray-100"></div>

                      <button
                        class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50"
                        @click.stop="quickModerate(p, 'active')"
                        :disabled="moderatingId === p.id"
                      >
                        Approve (Active)
                      </button>
                      <button
                        class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50"
                        @click.stop="quickModerate(p, 'pending')"
                        :disabled="moderatingId === p.id"
                      >
                        Set Pending
                      </button>
                      <button
                        class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50"
                        @click.stop="quickModerate(p, 'draft')"
                        :disabled="moderatingId === p.id"
                      >
                        Set Draft
                      </button>
                      <button
                        class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50 text-amber-700"
                        @click.stop="quickModerate(p, 'suspended')"
                        :disabled="moderatingId === p.id"
                      >
                        Suspend
                      </button>
                      <button
                        class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50 text-red-700"
                        @click.stop="quickModerate(p, 'rejected')"
                        :disabled="moderatingId === p.id"
                      >
                        Reject
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </td>

          </tr>
        </tbody>
      </table>

      <!-- Pagination Controls -->
      <div class="p-4 border-t flex items-center justify-between">
        <div class="text-sm text-gray-600">
          Showing
          <span class="font-medium">{{ pageFrom }}</span>
          to
          <span class="font-medium">{{ pageTo }}</span>
          of
          <span class="font-medium">{{ results.total }}</span>
          results
        </div>

        <div class="flex items-center gap-2">
          <button
            class="px-3 py-1.5 border rounded-md text-sm"
            :class="page <= 1 ? 'text-gray-400 border-gray-200 cursor-not-allowed' : 'hover:bg-gray-50'"
            :disabled="page <= 1 || loading"
            @click="goPrev"
          >
            ‹ Prev
          </button>

          <input
            type="number"
            class="w-16 px-2 py-1 border rounded-md text-sm"
            :min="1"
            :max="lastPage"
            v-model.number="pageInput"
            @keyup.enter="jumpToPage"
          />

          <span class="text-sm text-gray-600">/ {{ lastPage }}</span>

          <button
            class="px-3 py-1.5 border rounded-md text-sm"
            :class="page >= lastPage ? 'text-gray-400 border-gray-200 cursor-not-allowed' : 'hover:bg-gray-50'"
            :disabled="page >= lastPage || loading"
            @click="goNext"
          >
            Next ›
          </button>
        </div>
      </div>
    </div>

    <!-- Slide-over product panel -->
    <div
      v-if="panel.open"
      class="fixed inset-0 z-[60] flex"
      aria-modal="true"
      role="dialog"
    >
      <!-- Backdrop -->
      <div class="flex-1 bg-black/30" @click="closePanel"></div>

      <!-- Drawer -->
      <div class="w-full max-w-[920px] h-full bg-white shadow-xl overflow-auto">
        <div class="border-b p-4 flex items-center justify-between">
          <div>
            <h3 class="text-lg font-semibold">
              Product #{{ panel.product?.id || panel.id }}
            </h3>
            <div class="text-sm text-gray-500" v-if="panel.product">{{ panel.product.name }}</div>
          </div>
          <div class="flex items-center gap-2">
            <button
              class="text-sm px-3 py-1.5 rounded border"
              @click="openModeration(panel.product?.id)"
              :disabled="!panel.product"
              title="Open full moderation page"
            >
              Full Moderation
            </button>
            <button class="text-sm px-3 py-1.5 rounded border" @click="closePanel">Close</button>
          </div>
        </div>

        <div class="p-4">
          <div v-if="panel.loading" class="py-12 text-center text-gray-600">Loading…</div>
          <div v-else-if="panel.error" class="p-3 bg-red-50 border border-red-200 rounded text-red-700 text-sm">
            {{ panel.error }}
          </div>
          <div v-else-if="panel.product" class="space-y-6">
            <!-- Quick Actions & Status -->
            <div class="bg-white rounded-lg shadow border p-4">
              <div class="flex items-center justify-between mb-4">
                <div class="text-xl font-semibold">Quick Actions</div>
                <div class="flex items-center gap-2">
                  <span class="text-sm text-gray-500">Current Status:</span>
                  <span
                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                    :class="statusClass(panel.product.status)"
                  >
                    {{ panel.product.status }}
                  </span>
                </div>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2">
                  <label class="block text-sm font-medium text-gray-700 mb-2">Change Status</label>
                  <select
                    v-model="panel.state.newStatus"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                  >
                    <option value="">Select new status...</option>
                    <option value="draft">Draft</option>
                    <option value="pending">Pending</option>
                    <option value="active">Active (Approved)</option>
                    <option value="rejected">Rejected</option>
                    <option value="suspended">Suspended</option>
                  </select>
                  <textarea
                    v-model="panel.state.moderationNote"
                    rows="3"
                    class="w-full mt-2 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    placeholder="Optional note to vendor about this status change..."
                  ></textarea>
                </div>
                <div class="flex flex-col justify-end">
                  <button
                    @click="panelUpdateStatus"
                    :disabled="!panel.state.newStatus || panel.state.updating"
                    class="w-full bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center"
                  >
                    <svg v-if="panel.state.updating" class="animate-spin -ml-1 mr-3 h-4 w-4" fill="none" viewBox="0 0 24 24">
                      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    Update Status
                  </button>

                  <div v-if="panel.state.updateMessage" class="mt-2 text-sm text-green-600">{{ panel.state.updateMessage }}</div>
                  <div v-if="panel.state.updateError" class="mt-2 text-sm text-red-600">{{ panel.state.updateError }}</div>
                </div>
              </div>
            </div>

            <!-- Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
              <!-- Main Product Info -->
              <div class="lg:col-span-2 space-y-6">
                <div class="bg-white rounded-lg shadow border p-4">
                  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                      <label class="block text-sm font-medium text-gray-700">Product Name</label>
                      <p class="mt-1 text-sm text-gray-900">{{ panel.product.name }}</p>
                    </div>
                    <div>
                      <label class="block text-sm font-medium text-gray-700">Slug</label>
                      <p class="mt-1 text-sm text-gray-500 font-mono">{{ panel.product.slug }}</p>
                    </div>
                    <div>
                      <label class="block text-sm font-medium text-gray-700">Category</label>
                      <p class="mt-1 text-sm text-gray-900">{{ panel.product.category?.name || panel.product.category_name || '—' }}</p>
                    </div>
                    <div>
                      <label class="block text-sm font-medium text-gray-700">Price</label>
                      <p class="mt-1 text-sm font-semibold text-gray-900">{{ panelPriceDisplay }}</p>
                    </div>
                  </div>

                  <div v-if="panel.product.description" class="mt-4">
                    <label class="block text-sm font-medium text-gray-700">Description</label>
                    <div class="mt-1 p-3 bg-gray-50 rounded-md">
                      <p class="text-sm text-gray-900 whitespace-pre-wrap">{{ panel.product.description }}</p>
                    </div>
                  </div>
                </div>

                <!-- Images -->
                <div class="bg-white rounded-lg shadow border p-4">
                  <div class="flex items-center justify-between mb-3">
                    <div class="font-semibold">Product Images</div>
                    <span class="text-xs text-gray-500" v-if="normalizedPanelImages.length">{{ normalizedPanelImages.length }} image(s)</span>
                  </div>
                  <div v-if="normalizedPanelImages.length" class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <div v-for="(img, index) in normalizedPanelImages" :key="img.id || index" class="relative">
                      <img
                        :src="img.url"
                        :alt="`Product image ${index + 1}`"
                        class="w-full h-28 object-cover rounded border"
                        @error="onPanelImgError"
                        loading="lazy"
                        decoding="async"
                      />
                    </div>
                  </div>
                  <div v-else class="text-sm text-gray-600">No images found for this product.</div>
                </div>

                <!-- Variants (compact) -->
                <div v-if="(panel.product.variants || []).length" class="bg-white rounded-lg shadow border p-4">
                  <div class="font-semibold mb-3">
                    Variants <span class="text-gray-500 font-normal">({{ panel.product.variants_count || panel.product.variants.length }})</span>
                  </div>
                  <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                      <thead class="bg-gray-50">
                        <tr>
                          <th class="px-3 py-2 text-left font-semibold text-gray-600 uppercase text-xs">SKU</th>
                          <th class="px-3 py-2 text-left font-semibold text-gray-600 uppercase text-xs">Name</th>
                          <th class="px-3 py-2 text-left font-semibold text-gray-600 uppercase text-xs">Price</th>
                          <th class="px-3 py-2 text-left font-semibold text-gray-600 uppercase text-xs">Stock</th>
                          <th class="px-3 py-2 text-left font-semibold text-gray-600 uppercase text-xs">Status</th>
                        </tr>
                      </thead>
                      <tbody class="divide-y divide-gray-100">
                        <tr v-for="v in panel.product.variants" :key="v.id">
                          <td class="px-3 py-2 font-mono">{{ v.sku || '—' }}</td>
                          <td class="px-3 py-2">{{ v.name || '—' }}</td>
                          <td class="px-3 py-2">{{ formatPrice(v.price, panel.product.currency) }}</td>
                          <td class="px-3 py-2">{{ v.stock_quantity ?? '—' }}</td>
                          <td class="px-3 py-2">
                            <span
                              class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium"
                              :class="v.is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600'"
                            >
                              {{ v.is_active ? 'Active' : 'Inactive' }}
                            </span>
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>

              <!-- Sidebar -->
              <div class="space-y-6">
                <div class="bg-white rounded-lg shadow border p-4">
                  <div class="font-semibold mb-2">Vendor</div>
                  <div class="space-y-1 text-sm">
                    <div class="text-gray-900">{{ panel.product.vendor_name || panel.product.shop_name || '—' }}</div>
                    <div v-if="panel.product.shop_name" class="text-gray-500">{{ panel.product.shop_name }}</div>
                    <div class="text-gray-500 font-mono">#{{ panel.product.vendor_id }}</div>
                  </div>
                </div>

                <div class="bg-white rounded-lg shadow border p-4">
                  <div class="font-semibold mb-2">Analytics</div>
                  <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                      <span class="text-gray-600">Views</span>
                      <span class="font-semibold text-gray-900">{{ panel.product.views_count || 0 }}</span>
                    </div>
                    <div class="flex justify-between">
                      <span class="text-gray-600">Orders</span>
                      <span class="font-semibold text-gray-900">{{ panel.product.orders_count || 0 }}</span>
                    </div>
                    <div class="flex justify-between">
                      <span class="text-gray-600">Revenue</span>
<span class="font-semibold text-gray-900">{{ formatPrice(panel.product.revenue_amount || 0, panel.product.currency) }}</span>
                    </div>
                    <div class="flex justify-between">
                      <span class="text-gray-600">Rating</span>
                      <span class="font-semibold text-gray-900">
                        {{ panel.product.average_rating ? Number(panel.product.average_rating).toFixed(1) + '/5' : '—' }}
                      </span>
                    </div>
                  </div>
                </div>

                <div class="bg-white rounded-lg shadow border p-4">
                  <div class="font-semibold mb-2">Metadata</div>
                  <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                      <span class="text-gray-600">Created</span>
                      <span class="text-gray-900">{{ formatDate(panel.product.created_at) }}</span>
                    </div>
                    <div class="flex justify-between">
                      <span class="text-gray-600">Updated</span>
                      <span class="text-gray-900">{{ formatDate(panel.product.updated_at) }}</span>
                    </div>
                    <div v-if="panel.product.published_at" class="flex justify-between">
                      <span class="text-gray-600">Published</span>
                      <span class="text-gray-900">{{ formatDate(panel.product.published_at) }}</span>
                    </div>
                  </div>
                </div>
              </div>
            </div> <!-- /grid -->
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import api from '@/lib/api'

export default {
  name: 'AdminProductsSearch',
  data() {
    return {
      loading: false,
      hasSearched: false,
      uiError: '',
      uiSuccess: '',
      page: 1,
      pageInput: 1,
      perPage: 20,
      lastPage: 1,
      resultsMeta: { from: null, to: null },
      filters: {
        search: '',
        status: '',
        category_id: '',
        vendor_name: '',
        is_featured: '',
        views_min: '',
        from: '',
        to: ''
      },
      results: {
        total: 0,
        inactive: 0,
        active: 0,
        pending: 0,
        rejected: 0,
        products: []
      },
      categoriesTree: [],
      flatCategories: [],
      categoryMap: {},

      openMenuId: null,
      moderatingId: null,

      panel: {
        open: false,
        id: null,
        loading: false,
        error: '',
        product: null,
        state: {
          newStatus: '',
          moderationNote: '',
          updating: false,
          updateMessage: '',
          updateError: ''
        }
      }
    }
  },
  computed: {
    hasResults() { return this.results.total > 0 },
    pageFrom() { return this.resultsMeta.from ?? (this.hasResults ? 1 : 0) },
    pageTo() {
      if (this.resultsMeta.to != null) return this.resultsMeta.to
      return this.hasResults ? this.results.products.length : 0
    },
    normalizedPanelImages() {
      const raw = Array.isArray(this.panel.product?.images) ? this.panel.product.images : []
      const toUrl = (im) => {
        if (!im) return null
        if (typeof im === 'string') return { id: im, url: im }
        const url =
          im.image_url ||
          im.url ||
          (im.image_path ? this.assetUrl(im.image_path) : null) ||
          (im.path ? this.assetUrl(im.path) : null) ||
          (im.image ? this.assetUrl(im.image) : null)
        return url ? { id: im.id || url, url } : null
      }
      return raw.map(toUrl).filter(Boolean)
    },
    panelPriceDisplay() {
      const currency = this.panel.product?.currency || 'MAD'
      const active = (this.panel.product?.variants || []).filter(v => v && v.is_active)
      const nums = active.map(v => Number(v.price)).filter(n => Number.isFinite(n))
      if (!nums.length) return '—'
      const min = Math.min(...nums)
      const max = Math.max(...nums)
      if (min === max) return this.formatPrice(min, currency)
      return `${this.formatPrice(min, currency)} – ${this.formatPrice(max, currency)}`
    }
  },
  watch: {
    perPage() {
      this.page = 1
      this.pageInput = 1
      this.searchProducts()
    },

    '$route.query.show': {
      immediate: true,
      handler(val) {
        const id = Number(val)
        if (Number.isFinite(id) && id > 0) {
          this.openPanel(id)
        } else {
          this.closePanel(false)
        }
      }
    }
  },
  methods: {

    assetUrl(path) {
      if (!path) return null

      return path.startsWith('http') ? path : `/storage/${String(path).replace(/^\/?storage\//,'')}`
    },
exportCsvCurrentPage() {
  const rows = this.results.products || []
  if (!rows.length) {
    this.uiError = 'Nothing to export. Try a search first.'
    return
  }

  const headers = [
    'ID','Product','Slug','Vendor','Shop','Category','Price','Featured','Status','Created'
  ]

  const body = rows.map(p => ([
    p.id,
    p.name ?? '',
    p.slug ?? '',
    p.vendor_name ?? '',
    p.shop_name ?? '',
    this.categoryName(p.category_id) ?? '',
    (p.price ?? '') === '' ? '' : Number(p.price),
    p.is_featured ? 'Yes' : 'No',
    p.status ?? '',
    p.created_at ?? ''
  ]))

  const csv = [headers, ...body]
    .map(r => r.map(this.csvEscape).join(','))
    .join('\r\n')

  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' })
  const ts = new Date().toISOString().replace(/[:T]/g, '-').slice(0,16)
  const filename = `products_page_${this.page}_${ts}.csv`

  if (window.navigator && window.navigator.msSaveOrOpenBlob) {
    window.navigator.msSaveOrOpenBlob(blob, filename)
  } else {
    const link = document.createElement('a')
    link.href = URL.createObjectURL(blob)
    link.setAttribute('download', filename)
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
    URL.revokeObjectURL(link.href)
  }

  this.uiSuccess = `Exported ${rows.length} row(s) to ${filename}`
},

csvEscape(val) {
  if (val === null || val === undefined) return ''
  let s = String(val).replace(/\r\n/g, '\n').replace(/\r/g, '\n')
  return /[",\n]/.test(s) ? `"${s.replace(/"/g, '""')}"` : s
},

    async loadCategories() {
      try {
        const { data } = await api.get('/categories')
        const tree = Array.isArray(data) ? data : (data?.data || [])
        this.categoriesTree = tree
        this.flatCategories = this.flattenCategories(tree)
        this.categoryMap = this.buildCategoryMap(tree)
      } catch (err) {
        console.error('Failed to load categories:', err)
        this.categoriesTree = []
        this.flatCategories = []
        this.categoryMap = {}
      }
    },
    flattenCategories(tree) {
      const out = []
      for (const parent of tree) {
        if (parent?.is_active) {
          out.push({ id: parent.id, label: parent.name })
          const kids = Array.isArray(parent.children) ? parent.children : []
          for (const child of kids) {
            if (!child?.is_active) continue
            out.push({ id: child.id, label: `${parent.name} → ${child.name}` })
          }
        }
      }
      return out
    },
    buildCategoryMap(tree) {
      const map = {}
      for (const parent of tree) {
        if (parent?.is_active) map[parent.id] = parent.name
        const kids = Array.isArray(parent.children) ? parent.children : []
        for (const child of kids) {
          if (child?.is_active) map[child.id] = `${parent.name} → ${child.name}`
        }
      }
      return map
    },
    categoryName(id) {
      return this.categoryMap[id] || id || '—'
    },


    async resolveVendorId(name) {
      if (!name || !name.trim()) return undefined
      try {
        const { data } = await api.get('/admin/vendors', { params: { q: name.trim(), per_page: 1 } })
        const list = Array.isArray(data?.data) ? data.data : (Array.isArray(data) ? data : [])
        const v = list[0]
        return v?.id ? Number(v.id) : undefined
      } catch (e) {
        console.warn('Vendor lookup failed:', e)
        return undefined
      }
    },


    buildParams({ vendor_id }) {
      const num = v => (v === '' || v === null || v === undefined ? undefined : Number(v))
      const str = v => (v && String(v).trim().length ? String(v).trim() : undefined)
      return {
        q: str(this.filters.search),
        vendor_id: vendor_id ?? undefined,
        status: str(this.filters.status),
        category_id: num(this.filters.category_id),
        is_featured: (this.filters.is_featured === '0' || this.filters.is_featured === '1')
          ? this.filters.is_featured
          : undefined,
        from: str(this.filters.from),
        to: str(this.filters.to),
        views_min: num(this.filters.views_min),
        per_page: this.perPage,
        page: this.page
      }
    },


    async searchProducts() {
      this.loading = true
      this.hasSearched = true
      this.uiError = ''
      this.uiSuccess = ''
      try {
        const vendor_id = await this.resolveVendorId(this.filters.vendor_name)
        const params = this.buildParams({ vendor_id })
        const { data } = await api.get('/admin/products/search', { params })

        const rows = Array.isArray(data?.data) ? data.data : (Array.isArray(data) ? data : [])
        const total = Number(data?.total ?? rows.length)
        const current = Number(data?.current_page ?? this.page)
        const last = Number(data?.last_page ?? 1)
        const from = data?.from ?? null
        const to = data?.to ?? null

        const counts = rows.reduce((acc, p) => {
          const s = (p?.status || '').toLowerCase()
          if (s === 'active') acc.active++
          else if (s === 'inactive' || s === 'draft') acc.inactive++
          else if (s === 'pending') acc.pending++
          else if (s === 'rejected' || s === 'suspended') acc.rejected++
          return acc
        }, { active: 0, inactive: 0, pending: 0, rejected: 0 })

        this.results = { total, ...counts, products: rows }
        this.lastPage = Math.max(1, last)
        this.page = Math.min(Math.max(1, current), this.lastPage)
        this.pageInput = this.page
        this.resultsMeta = { from, to }
      } catch (error) {
        console.error('Search failed:', error)
        this.uiError = (error?.response?.data?.message) || 'Search failed. Check server logs.'
        this.results = { total: 0, inactive: 0, active: 0, pending: 0, rejected: 0, products: [] }
        this.lastPage = 1
        this.resultsMeta = { from: null, to: null }
      } finally {
        this.loading = false
      }
    },

    onSearchClick() {
      this.page = 1
      this.pageInput = 1
      this.searchProducts()
    },


    goPrev() {
      if (this.page <= 1) return
      this.page -= 1
      this.pageInput = this.page
      this.searchProducts()
    },
    goNext() {
      if (this.page >= this.lastPage) return
      this.page += 1
      this.pageInput = this.page
      this.searchProducts()
    },
    jumpToPage() {
      let p = Number(this.pageInput || 1)
      if (Number.isNaN(p)) p = 1
      p = Math.min(Math.max(1, p), this.lastPage)
      if (p === this.page) return
      this.page = p
      this.searchProducts()
    },


    toggleMenu(id) {
      this.uiError = ''
      this.uiSuccess = ''
      this.openMenuId = this.openMenuId === id ? null : id
    },
    closeMenu() {
      this.openMenuId = null
    },
    quickModerateLocalPatch(p, status) {

      const row = this.results.products.find(r => r.id === p.id)
      if (row) row.status = status
    },
    async quickModerate(p, status) {
      if (this.moderatingId) return
      const pretty = status.charAt(0).toUpperCase() + status.slice(1)
      const ok = window.confirm(`Set product #${p.id} to "${pretty}"?`)
      if (!ok) return

      let note = null
      try { note = window.prompt('Optional moderation note (leave blank to skip):', '') || null } catch {}

      this.uiError = ''
      this.uiSuccess = ''
      this.moderatingId = p.id
      try {
        await api.patch(`/admin/products/${p.id}/moderate`, { status, note })
        this.quickModerateLocalPatch(p, status)
        this.uiSuccess = `Product #${p.id} set to ${status}.`
        this.closeMenu()
      } catch (e) {
        console.error('Moderation failed:', e)
        this.uiError = e?.response?.data?.message || 'Moderation failed.'
      } finally {
        this.moderatingId = null

        this.searchProducts()
      }
    },


    goShow(p) {

      this.$router.replace({ query: { ...this.$route.query, show: p.id } })
    },
    async openPanel(id) {
      if (this.panel.id === id && this.panel.open) return
      this.panel.open = true
      this.panel.id = id
      this.panel.loading = true
      this.panel.error = ''
      this.panel.product = null
      this.panel.state = { newStatus: '', moderationNote: '', updating: false, updateMessage: '', updateError: '' }

      try {
        const { data } = await api.get(`/admin/products/${id}`)

        const vu = data.vendor?.user
        const vendorFull = [vu?.first_name, vu?.last_name].filter(Boolean).join(' ').trim()
        const vendorName = vendorFull || vu?.email || null


        const imgRaw =
          (Array.isArray(data.images) ? data.images : null) ??
          (Array.isArray(data.product_images) ? data.product_images : []) ??
          []

        const variantsRaw = Array.isArray(data.variants) ? data.variants : []

        this.panel.product = {
          ...data,
          category_name: data.category?.name ?? data.category_name ?? '—',
          images: imgRaw,
          variants: variantsRaw,
          variants_count: Number(data.variants_count ?? variantsRaw.length),
          vendor_name: vendorName,
          shop_name: data.vendor?.shop_name ?? null,
          vendor_user_id: data.vendor?.user?.id ?? null
        }
        this.panel.state.newStatus = data.status
      } catch (e) {
        console.error('Failed to load product:', e)
        this.panel.error = e?.response?.data?.message || 'Failed to load product'
      } finally {
        this.panel.loading = false

        document.addEventListener('keydown', this.onEsc, { once: false })
      }
    },
    closePanel(updateRoute = true) {
      this.panel.open = false
      this.panel.id = null
      this.panel.product = null
      this.panel.error = ''
      this.panel.loading = false
      document.removeEventListener('keydown', this.onEsc)
      if (updateRoute) {
        const q = { ...this.$route.query }
        delete q.show
        this.$router.replace({ query: q })
      }
    },
    onEsc(e) {
      if (e.key === 'Escape') this.closePanel()
    },
    onPanelImgError(e) {
      if (e?.target) e.target.style.visibility = 'hidden'
    },
    openModeration(id) {
      if (!id) return


      this.$router.push({ name: 'admin.products.moderate', params: { id } })

    },


    clearFilters() {
      this.page = 1
      this.pageInput = 1
      this.filters = {
        search: '',
        status: '',
        category_id: '',
        vendor_name: '',
        is_featured: '',
        views_min: '',
        from: '',
        to: ''
      }
      this.results = { total: 0, inactive: 0, active: 0, pending: 0, rejected: 0, products: [] }
      this.lastPage = 1
      this.resultsMeta = { from: null, to: null }
      this.hasSearched = false
      this.uiError = ''
      this.uiSuccess = ''

      this.closePanel()
    },
    statusClass(status) {
      const s = (status || '').toLowerCase()
      if (s === 'active') return 'bg-green-100 text-green-800'
      if (s === 'pending') return 'bg-yellow-100 text-yellow-800'
      if (s === 'rejected' || s === 'suspended') return 'bg-red-100 text-red-800'
      return 'bg-gray-100 text-gray-700'
    },
    formatPrice(p, currency = 'MAD') {
      if (p === null || p === undefined || p === '') return '—'
      const n = Number(p)
      if (!Number.isFinite(n)) return String(p)
      try {
        return new Intl.NumberFormat(undefined, {
          style: 'currency',
          currency,
          maximumFractionDigits: 2
        }).format(n)
      } catch {
        return `${n.toFixed(2)} ${currency}`
      }
    },
    formatDate(dt) {
      if (!dt) return '—'
      try {
        const d = new Date(dt)
        if (Number.isNaN(d.getTime())) return dt
        return d.toLocaleString()
      } catch {
        return dt
      }
    },
    onDocClick() {
      this.openMenuId = null
    },
    async panelUpdateStatus() {
      const id = this.panel.product?.id
      const next = this.panel.state.newStatus
      if (!id || !next || this.panel.state.updating) return

      const confirmed = window.confirm(
        `Change product status to "${next}"?` +
        (this.panel.state.moderationNote ? `\n\nNote: ${this.panel.state.moderationNote}` : '')
      )
      if (!confirmed) return

      this.panel.state.updating = true
      this.panel.state.updateMessage = ''
      this.panel.state.updateError = ''
      try {
        const payload = { status: next, note: this.panel.state.moderationNote || null }
        const { data } = await api.patch(`/admin/products/${id}/moderate`, payload)
        this.panel.product.status = next
        this.panel.state.updateMessage = data?.message || 'Status updated successfully'
        this.panel.state.moderationNote = ''

        const row = this.results.products.find(r => r.id === id)
        if (row) row.status = next
        setTimeout(() => { this.panel.state.updateMessage = '' }, 3000)
      } catch (err) {
        console.error('Failed to update status:', err)
        this.panel.state.updateError = err?.response?.data?.message || 'Failed to update status'
      } finally {
        this.panel.state.updating = false
      }
    }
  },
  async mounted() {
    this.loadCategories()
    document.addEventListener('click', this.onDocClick)


  },
  beforeUnmount() {
    document.removeEventListener('click', this.onDocClick)
    document.removeEventListener('keydown', this.onEsc)
  }
}



</script>
