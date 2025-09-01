<template>
  <section class="max-w-6xl mx-auto p-4 space-y-6">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-semibold text-neutral-900">Vendor dashboard</h1>
      <div class="flex items-center gap-2 text-sm">
        <button @click="toggleAll" class="px-3 py-1 border border-black/10 rounded hover:bg-black/5">
          {{ allExpanded ? 'Collapse All' : 'Expand All' }}
        </button>
        <button @click="resetSections" class="px-3 py-1 border border-black/10 rounded hover:bg-black/5">
          Reset Layout
        </button>
      </div>
    </div>

    <div v-if="loading" class="text-neutral-600">Loading…</div>
    <div v-else-if="error" class="text-red-600 text-sm">{{ error }}</div>

    <div v-else class="space-y-6">
      <!-- Top KPI strip - Always visible -->
      <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
        <div class="card-3d">
          <div class="text-sm text-neutral-600">Products</div>
          <div class="text-2xl font-semibold">{{ productsCount }}</div>
        </div>
        <div class="card-3d">
          <div class="text-sm text-neutral-600">Total Orders</div>
          <div class="text-2xl font-semibold">{{ orderStats.total_orders ?? 0 }}</div>
        </div>
        <div class="card-3d">
          <div class="text-sm text-neutral-600">Pending</div>
          <div class="text-2xl font-semibold text-amber-600">{{ orderStats.pending_orders ?? 0 }}</div>
        </div>
        <div class="card-3d">
          <div class="text-sm text-neutral-600">Shipped</div>
          <div class="text-2xl font-semibold text-blue-600">{{ orderStats.shipped_orders ?? 0 }}</div>
        </div>
        <div class="card-3d">
          <div class="text-sm text-neutral-600">Delivered</div>
          <div class="text-2xl font-semibold text-green-600">{{ orderStats.delivered_orders ?? 0 }}</div>
        </div>
        <div class="card-3d">
          <div class="text-sm text-neutral-600">Canceled</div>
          <div class="text-2xl font-semibold text-red-600">{{ orderStats.canceled_orders ?? 0 }}</div>
        </div>
      </div>

      <!-- Revenue card separate row -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="card-3d lg:col-span-2">
          <div class="text-sm text-neutral-600">Total Revenue</div>
          <div class="text-3xl font-bold text-green-600">
            {{ formatMoney(orderStats.total_revenue ?? 0) }}
          </div>
        </div>
        <div class="card-3d">
          <div class="text-sm text-neutral-600">Avg Order Value</div>
          <div class="text-2xl font-semibold">
            {{ formatMoney(orderStats.total_orders > 0 ? (orderStats.total_revenue / orderStats.total_orders) : 0) }}
          </div>
        </div>
        <div class="card-3d">
          <div class="text-sm text-neutral-600">Success Rate</div>
          <div class="text-2xl font-semibold">
            {{ orderStats.total_orders > 0 ? ((orderStats.delivered_orders / orderStats.total_orders) * 100).toFixed(1) : 0 }}%
          </div>
        </div>
      </div>

      <!-- Extra KPIs - Toggleable -->
      <ToggleSection
        title="Additional KPIs"
        :isOpen="sections.extraKPIs"
        @toggle="sections.extraKPIs = !sections.extraKPIs"
      >
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <div class="card-3d">
            <div class="text-sm text-neutral-600">Open returns</div>
            <div class="text-2xl font-semibold">{{ extra.openReturns }}</div>
            <div class="text-xs text-neutral-600 mt-1">
              Approved: {{ extra.approvedReturns }} • Received: {{ extra.receivedReturns }}
            </div>
            <router-link
              :to="{ name:'vendor.returns' }"
              class="text-xs text-[--accent] underline mt-1 inline-block"
            >Review returns</router-link>
          </div>

          <div class="card-3d">
            <div class="text-sm text-neutral-600">Open disputes</div>
            <div class="text-2xl font-semibold">{{ extra.openDisputes }}</div>
            <router-link
              :to="{ name:'vendor.threads' }"
              class="text-xs text-[--accent] underline mt-1 inline-block"
            >Go to threads</router-link>
          </div>

          <div class="card-3d">
            <div class="text-sm text-neutral-600">Avg rating</div>
            <div class="text-2xl font-semibold">
              {{ avgRating > 0 ? avgRating.toFixed(2) : '—' }}
            </div>
            <div class="text-xs text-neutral-600 mt-1">{{ extra.reviewsCount }} reviews</div>
          </div>

          <div class="card-3d">
            <div class="text-sm text-neutral-600">Shipped</div>
            <div class="text-2xl font-semibold">{{ orderStats.shipped_orders ?? 0 }}</div>
            <div class="text-xs text-neutral-600 mt-1">Last 30 days view below</div>
          </div>
        </div>
      </ToggleSection>

      <!-- Sales Analytics Chart -->
     <ToggleSection
    title="Sales Analytics"
    :isOpen="sections.salesChart"
    @toggle="sections.salesChart = !sections.salesChart"
  >
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <div class="card-3d">
        <h3 class="text-lg font-semibold mb-4">Revenue Trend</h3>
        <canvas ref="revenueChart" width="400" height="200"></canvas>
      </div>
      <div class="card-3d">
        <h3 class="text-lg font-semibold mb-4">Order Distribution</h3>
        <canvas ref="orderChart" width="400" height="200"></canvas>
      </div>
    </div>
  </ToggleSection>

<!-- Performance Metrics Chart -->
<ToggleSection
  title="Performance Metrics"
  :isOpen="sections.performanceChart"
  @toggle="sections.performanceChart = !sections.performanceChart"
>
  <div class="card-3d p-6">
    <h3 class="text-2xl font-semibold text-neutral-900 mb-6">Views vs Sales Performance</h3>

    <!-- Chart Container -->
    <div class="w-full relative">
      <canvas ref="performanceChart" width="1000" height="300"></canvas>
    </div>

    <!-- Legend Section -->
    <div class="mt-4 flex items-center space-x-6">
      <div class="flex items-center space-x-2">
        <div class="w-4 h-4 bg-[#3b82f6]"></div>
        <span class="text-sm text-neutral-600">Views</span>
      </div>
      <div class="flex items-center space-x-2">
        <div class="w-4 h-4 bg-[#10b981]"></div>
        <span class="text-sm text-neutral-600">Orders</span>
      </div>
    </div>
  </div>
</ToggleSection>


      <!-- Low-stock alerts - Toggleable -->
      <ToggleSection
        title="Low-stock alerts"
        :isOpen="sections.lowStock"
        @toggle="sections.lowStock = !sections.lowStock"
      >
        <div class="flex items-center justify-between mb-3">
          <div class="flex items-center gap-3 text-sm">
            <label class="flex items-center gap-2">
              Threshold
              <input
                type="number"
                min="0"
                class="w-20 border border-black/10 rounded px-2 py-1"
                v-model.number="lowStockThreshold"
                @change="applyLowStockThreshold"
              />
            </label>
            <router-link to="/vendor/products" class="text-[--accent] hover:underline">Manage inventory</router-link>
          </div>
        </div>

        <div v-if="lowStock.loading" class="text-neutral-600 text-sm">Loading low-stock…</div>
        <div v-else-if="lowStock.rows.length === 0" class="text-neutral-600 text-sm">
          All good — nothing under {{ lowStockThreshold }} units.
        </div>
        <div v-else class="overflow-x-auto">
          <table class="min-w-full text-sm table-3d">
            <thead class="text-neutral-600">
              <tr class="text-left border-b">
                <th class="py-2 pr-4">
                  <button class="th-btn" @click="setLowSort('product_name','asc')">
                    Product <span class="arrow">{{ lowArrow('product_name') }}</span>
                  </button>
                </th>
                <th class="py-2 pr-4">
                  <button class="th-btn" @click="setLowSort('variant_label','asc')">
                    Variant <span class="arrow">{{ lowArrow('variant_label') }}</span>
                  </button>
                </th>
                <th class="py-2 pr-4">
                  <button class="th-btn" @click="setLowSort('sku','asc')">
                    SKU <span class="arrow">{{ lowArrow('sku') }}</span>
                  </button>
                </th>
                <th class="py-2 pr-4">
                  <button class="th-btn" @click="setLowSort('stock','asc')">
                    Stock <span class="arrow">{{ lowArrow('stock') }}</span>
                  </button>
                </th>
                <th class="py-2 pr-4">
                  <button class="th-btn" @click="setLowSort('status','asc')">
                    Status <span class="arrow">{{ lowArrow('status') }}</span>
                  </button>
                </th>
                <th class="py-2 pr-4"></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="r in lowStockSorted" :key="r.key" class="border-b">
                <td class="py-2 pr-4 truncate max-w-[320px]">{{ r.product_name }}</td>
                <td class="py-2 pr-4 truncate max-w-[220px]">{{ r.variant_label || '—' }}</td>
                <td class="py-2 pr-4">{{ r.sku || '—' }}</td>
                <td class="py-2 pr-4">
                  <span :class="r.stock <= 0 ? 'text-red-700 font-medium' : 'text-amber-700 font-medium'">
                    {{ r.stock }}
                  </span>
                </td>
                <td class="py-2 pr-4">
                  <span class="px-2 py-0.5 rounded bg-neutral-100">{{ r.status || '—' }}</span>
                </td>
                <td class="py-2 pr-4">
                  <router-link :to="`/vendor/products/${r.product_id}`" class="text-[--accent] hover:underline">
                    Edit
                  </router-link>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </ToggleSection>

      <!-- Top referrers - Toggleable -->
      <ToggleSection
        title="Top referrers"
        :isOpen="sections.referrers"
        @toggle="sections.referrers = !sections.referrers"
      >
        <div class="flex items-center justify-between mb-3">
          <div class="flex items-center gap-3">
            <select v-model.number="refPagination.pageSize" @change="refPagination.currentPage = 1" class="text-sm border border-black/10 rounded px-2 py-1">
              <option value="5">5 per page</option>
              <option value="10">10 per page</option>
              <option value="25">25 per page</option>
              <option value="50">50 per page</option>
            </select>
            <div class="flex items-center gap-1">
              <button class="px-2 py-1 text-sm border border-black/10 rounded hover:bg-black/5"
                      @click="goPrev(refPagination)"
                      :disabled="refPagination.currentPage === 1">Prev</button>
              <button class="px-2 py-1 text-sm border border-black/10 rounded hover:bg-black/5"
                      @click="goNext(refPagination, referrersSorted.length)"
                      :disabled="refPagination.currentPage >= lastPage(referrersSorted.length, refPagination.pageSize)">Next</button>
            </div>
          </div>
        </div>
        <div v-if="referrersSorted.length === 0" class="text-neutral-600 text-sm">No referrers yet.</div>
        <div v-else class="overflow-x-auto">
          <table class="min-w-full text-sm table-3d">
            <thead class="text-neutral-600">
              <tr class="text-left border-b">
                <th class="py-2 pr-4">
                  <button class="th-btn" @click="setRefSort('referer_url','asc')">
                    Referrer <span class="arrow">{{ refArrow('referer_url') }}</span>
                  </button>
                </th>
                <th class="py-2 pr-4">
                  <button class="th-btn" @click="setRefSort('views','desc')">
                    Views <span class="arrow">{{ refArrow('views') }}</span>
                  </button>
                </th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="r in paginatedReferrers"
                :key="(r.referer_url || 'Direct / app') + ':' + String(r.views)"
                class="border-b"
              >
                <td class="py-2 pr-4 truncate max-w-[520px]">
                  <template v-if="!r.referer_url || r.referer_url === 'Direct / app'">
                    {{ r.referer_url || 'Direct / app' }}
                  </template>
                  <template v-else>
                    <a :href="r.referer_url" target="_blank" rel="noopener noreferrer" class="hover:underline">
                      {{ r.referer_url }}
                    </a>
                  </template>
                </td>
                <td class="py-2 pr-4">{{ r.views }}</td>
              </tr>
            </tbody>
          </table>
          <PaginationControls
            :total="referrersSorted.length"
            :pageSize="refPagination.pageSize"
            :currentPage="refPagination.currentPage"
            @update:currentPage="refPagination.currentPage = $event"
          />
        </div>
      </ToggleSection>

      <!-- Most viewed products - Toggleable -->
      <ToggleSection
        title="Most viewed products"
        :isOpen="sections.mostViewed"
        @toggle="sections.mostViewed = !sections.mostViewed"
      >
        <div class="flex items-center justify-between mb-3">
          <div class="flex items-center gap-3">
            <select v-model.number="mvPagination.pageSize" @change="mvPagination.currentPage = 1" class="text-sm border border-black/10 rounded px-2 py-1">
              <option value="5">5 per page</option>
              <option value="10">10 per page</option>
              <option value="25">25 per page</option>
              <option value="50">50 per page</option>
            </select>
            <div class="flex items-center gap-1">
              <button class="px-2 py-1 text-sm border border-black/10 rounded hover:bg-black/5"
                      @click="goPrev(mvPagination)"
                      :disabled="mvPagination.currentPage === 1">Prev</button>
              <button class="px-2 py-1 text-sm border border-black/10 rounded hover:bg-black/5"
                      @click="goNext(mvPagination, mostViewedSorted.length)"
                      :disabled="mvPagination.currentPage >= lastPage(mostViewedSorted.length, mvPagination.pageSize)">Next</button>
            </div>

            <router-link to="/vendor/products" class="text-sm text-[--accent] hover:underline">Manage</router-link>
          </div>
        </div>
        <div v-if="mostViewedSorted.length === 0" class="text-neutral-600 text-sm">No product views yet.</div>
        <div v-else class="overflow-x-auto">
          <table class="min-w-full text-sm table-3d">
            <thead class="text-neutral-600">
              <tr class="text-left border-b">
                <th class="py-2 pr-4">
                  <button class="th-btn" @click="setMvSort('name','asc')">
                    Product <span class="arrow">{{ mvArrow('name') }}</span>
                  </button>
                </th>
                <th class="py-2 pr-4">
                  <button class="th-btn" @click="setMvSort('views_count','desc')">
                    Views <span class="arrow">{{ mvArrow('views_count') }}</span>
                  </button>
                </th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="p in paginatedMostViewed" :key="p.id" class="border-b">
                <td class="py-2 pr-4 truncate max-w-[520px]">{{ p.name }}</td>
                <td class="py-2 pr-4">{{ p.views_count }}</td>
              </tr>
            </tbody>
          </table>
          <PaginationControls
            :total="mostViewedSorted.length"
            :pageSize="mvPagination.pageSize"
            :currentPage="mvPagination.currentPage"
            @update:currentPage="mvPagination.currentPage = $event"
          />
        </div>
      </ToggleSection>

      <!-- Views by day - Toggleable -->
      <ToggleSection
        title="Views by day"
        :isOpen="sections.viewsByDay"
        @toggle="sections.viewsByDay = !sections.viewsByDay"
      >
        <div class="flex items-center justify-between mb-3">
          <div class="flex items-center gap-2 text-sm">
            <button
              v-for="d in [7, 14, 30]"
              :key="d"
              @click="loadViewsByDay(d)"
              class="px-2 py-1 rounded border border-black/10 hover:bg-black/5"
              :class="viewsDays === d ? 'bg-black/5' : ''"
            >{{ d }}d</button>
          </div>
        </div>
        <div v-if="viewsByDay.length === 0" class="text-neutral-600 text-sm">No views logged.</div>
        <ul v-else class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2 text-sm">
          <li v-for="row in viewsByDay" :key="row.date" class="stat-pill">
            <div class="text-neutral-600">{{ row.date }}</div>
            <div class="font-medium">{{ row.views }}</div>
          </li>
        </ul>
      </ToggleSection>

      <!-- Sales by day - Toggleable -->
      <ToggleSection
        title="Sales by day"
        :isOpen="sections.salesByDay"
        @toggle="sections.salesByDay = !sections.salesByDay"
      >
        <div class="flex items-center justify-between mb-3">
          <div class="flex items-center gap-2 text-sm">
            <button
              v-for="d in [7, 14, 30]"
              :key="d"
              @click="loadSalesByDay(d)"
              class="px-2 py-1 rounded border border-black/10 hover:bg-black/5"
              :class="salesDays === d ? 'bg-black/5' : ''"
            >{{ d }}d</button>
          </div>
        </div>
        <div v-if="salesByDay.length === 0" class="text-neutral-600 text-sm">No sales yet.</div>
        <ul v-else class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2 text-sm">
          <li v-for="row in salesByDay" :key="row.date" class="stat-pill">
            <div class="text-neutral-600">{{ row.date }}</div>
            <div class="font-medium">{{ formatMoney(row.revenue) }}</div>
          </li>
        </ul>
      </ToggleSection>

      <!-- Views vs purchases - Toggleable -->
      <ToggleSection
        title="Views vs purchases"
        :isOpen="sections.viewsVsPurchases"
        @toggle="sections.viewsVsPurchases = !sections.viewsVsPurchases"
      >
        <div class="flex items-center justify-between mb-3">
          <div class="flex items-center gap-3">
            <select v-model.number="vvpPagination.pageSize" @change="vvpPagination.currentPage = 1" class="text-sm border border-black/10 rounded px-2 py-1">
              <option value="5">5 per page</option>
              <option value="10">10 per page</option>
              <option value="25">25 per page</option>
              <option value="50">50 per page</option>
            </select>
            <div class="flex items-center gap-1">
              <button class="px-2 py-1 text-sm border border-black/10 rounded hover:bg-black/5"
                      @click="goPrev(vvpPagination)"
                      :disabled="vvpPagination.currentPage === 1">Prev</button>
              <button class="px-2 py-1 text-sm border border-black/10 rounded hover:bg-black/5"
                      @click="goNext(vvpPagination, vvpSorted.length)"
                      :disabled="vvpPagination.currentPage >= lastPage(vvpSorted.length, vvpPagination.pageSize)">Next</button>
            </div>
          </div>
        </div>
        <div v-if="vvpSorted.length === 0" class="text-neutral-600 text-sm">No data yet.</div>
        <div v-else class="overflow-x-auto">
          <table class="min-w-full text-sm table-3d">
            <thead class="text-neutral-600">
              <tr class="text-left border-b">
                <th class="py-2 pr-4">
                  <button class="th-btn" @click="setVvpSort('name','asc')">
                    Product <span class="arrow">{{ vvpArrow('name') }}</span>
                  </button>
                </th>
                <th class="py-2 pr-4">
                  <button class="th-btn" @click="setVvpSort('views','desc')">
                    Views <span class="arrow">{{ vvpArrow('views') }}</span>
                  </button>
                </th>
                <th class="py-2 pr-4">
                  <button class="th-btn" @click="setVvpSort('orders','desc')">
                    Orders <span class="arrow">{{ vvpArrow('orders') }}</span>
                  </button>
                </th>
                <th class="py-2 pr-4">
                  <button class="th-btn" @click="setVvpSort('conversion_rate','desc')">
                    Conv. <span class="arrow">{{ vvpArrow('conversion_rate') }}</span>
                  </button>
                </th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in paginatedVvp" :key="row.product_id" class="border-b">
                <td class="py-2 pr-4 truncate max-w-[260px]">{{ row.name }}</td>
                <td class="py-2 pr-4">{{ row.views }}</td>
                <td class="py-2 pr-4">{{ row.orders }}</td>
                <td class="py-2 pr-4">{{ formatPercent(row.conversion_rate) }}</td>
              </tr>
            </tbody>
          </table>
          <PaginationControls
            :total="vvpSorted.length"
            :pageSize="vvpPagination.pageSize"
            :currentPage="vvpPagination.currentPage"
            @update:currentPage="vvpPagination.currentPage = $event"
          />
        </div>
      </ToggleSection>

      <!-- Top selling products - Toggleable -->
      <ToggleSection
        title="Top selling products"
        :isOpen="sections.topSelling"
        @toggle="sections.topSelling = !sections.topSelling"
      >
        <div class="flex items-center justify-between mb-3">
          <div class="flex items-center gap-3">
            <select v-model.number="tsPagination.pageSize" @change="tsPagination.currentPage = 1" class="text-sm border border-black/10 rounded px-2 py-1">
              <option value="5">5 per page</option>
              <option value="10">10 per page</option>
              <option value="25">25 per page</option>
              <option value="50">50 per page</option>
            </select>
            <div class="flex items-center gap-1">
              <button class="px-2 py-1 text-sm border border-black/10 rounded hover:bg-black/5"
                      @click="goPrev(tsPagination)"
                      :disabled="tsPagination.currentPage === 1">Prev</button>
              <button class="px-2 py-1 text-sm border border-black/10 rounded hover:bg-black/5"
                      @click="goNext(tsPagination, topSellingSorted.length)"
                      :disabled="tsPagination.currentPage >= lastPage(topSellingSorted.length, tsPagination.pageSize)">Next</button>
            </div>
          </div>
        </div>
        <div v-if="topSellingSorted.length === 0" class="text-neutral-600 text-sm">No sales yet.</div>
        <div v-else class="overflow-x-auto">
          <table class="min-w-full text-sm table-3d">
            <thead class="text-neutral-600">
              <tr class="text-left border-b">
                <th class="py-2 pr-4">
                  <button class="th-btn" @click="setTsSort('product_name','asc')">
                    Product <span class="arrow">{{ tsArrow('product_name') }}</span>
                  </button>
                </th>
                <th class="py-2 pr-4">
                  <button class="th-btn" @click="setTsSort('total_quantity','desc')">
                    Units <span class="arrow">{{ tsArrow('total_quantity') }}</span>
                  </button>
                </th>
                <th class="py-2 pr-4">
                  <button class="th-btn" @click="setTsSort('total_orders','desc')">
                    Orders <span class="arrow">{{ tsArrow('total_orders') }}</span>
                  </button>
                </th>
                <th class="py-2 pr-4">
                  <button class="th-btn" @click="setTsSort('total_revenue','desc')">
                    Revenue <span class="arrow">{{ tsArrow('total_revenue') }}</span>
                  </button>
                </th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="p in paginatedTopSelling" :key="p.product_id" class="border-b">
                <td class="py-2 pr-4 truncate max-w-[260px]">{{ p.product_name }}</td>
                <td class="py-2 pr-4">{{ p.total_quantity }}</td>
                <td class="py-2 pr-4">{{ p.total_orders }}</td>
                <td class="py-2 pr-4">{{ formatMoney(p.total_revenue) }}</td>
              </tr>
            </tbody>
          </table>
          <PaginationControls
            :total="topSellingSorted.length"
            :pageSize="tsPagination.pageSize"
            :currentPage="tsPagination.currentPage"
            @update:currentPage="tsPagination.currentPage = $event"
          />
        </div>
      </ToggleSection>

      <!-- Actions -->
      <div class="flex gap-2">
        <router-link to="/vendor/products" class="btn-3d-primary px-3 py-2">Manage products</router-link>
        <router-link :to="{ name: 'vendor.settings.profile' }" class="btn-3d-primary px-3 py-2">Manage Shop</router-link>
        <router-link to="/vendor/settings/payout" class="btn-3d px-3 py-2 text-neutral-900">Payout settings</router-link>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch, defineComponent, h, nextTick } from 'vue'
import api from '@/lib/api'
import {
  getVendorReferrers,
  getViewsVsPurchases,
  getViewsByDay,
  getOrderByDay,
  getMostViewed,
  getOrderStats,
  getSalesByDay,
  getTopSellingProducts
} from '@/lib/vendorDashboard'


const ToggleSection = defineComponent({
  name: 'ToggleSection',
  props: {
    title: String,
    isOpen: Boolean
  },
  emits: ['toggle'],
  setup(props, { emit, slots }) {
    return () => h('div', { class: 'card-3d' }, [
      h('div', {
        class: 'flex items-center justify-between mb-3 cursor-pointer',
        onClick: () => emit('toggle')
      }, [
        h('h2', { class: 'text-lg font-semibold' }, props.title),
        h('button', {
          class: 'text-neutral-600 hover:text-neutral-900 transition-colors',
          'aria-label': props.isOpen ? 'Collapse' : 'Expand'
        }, props.isOpen ? '▲' : '▼')
      ]),
      props.isOpen ? h('div', { class: 'transition-all duration-300' }, slots.default?.()) : null
    ])
  }
})


const PaginationControls = defineComponent({
  name: 'PaginationControls',
  props: {
    total: Number,
    pageSize: Number,
    currentPage: Number
  },
  emits: ['update:currentPage'],
  setup(props, { emit }) {
    const totalPages = computed(() => {
      const size = Number(props.pageSize) || 5
      return Math.max(1, Math.ceil((Number(props.total) || 0) / size))
    })

    const pages = computed(() => {
      const total = totalPages.value, cur = props.currentPage, win = 2
      if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1)
      const items = [1], start = Math.max(2, cur - win), end = Math.min(total - 1, cur + win)
      if (start > 2) items.push('…'); for (let p = start; p <= end; p++) items.push(p); if (end < total - 1) items.push('…'); items.push(total)
      return items
    })

    const goToPage = p => emit('update:currentPage', Math.min(Math.max(1, Number(p)), totalPages.value))

    return () => totalPages.value <= 1 ? null : h('div',
      { class: 'flex items-center justify-between pt-3 mt-3 border-t border-black/10 select-none' },
      [
        h('div', { class: 'text-sm text-neutral-600' }, [
          'Showing ', String((props.currentPage - 1) * props.pageSize + 1), ' - ',
          String(Math.min(props.currentPage * props.pageSize, props.total)), ' of ', String(props.total)
        ]),
        h('div', { class: 'flex items-center gap-2' }, [
          h('button', { onClick: () => goToPage(1), disabled: props.currentPage === 1, class: 'px-2 py-1 text-sm border border-black/10 rounded hover:bg-black/5 disabled:opacity-50' }, '«'),
          h('button', { onClick: () => goToPage(props.currentPage - 1), disabled: props.currentPage === 1, class: 'px-2 py-1 text-sm border border-black/10 rounded hover:bg-black/5 disabled:opacity-50' }, '‹'),
          ...pages.value.map((p, i) => p === '…'
            ? h('span', { key: `ellipsis-${i}`, class: 'px-2 text-neutral-600' }, '…')
            : h('button', {
                key: `page-${p}`, onClick: () => goToPage(p),
                class: 'px-2 py-1 text-sm border border-black/10 rounded hover:bg-black/5' + (props.currentPage === p ? ' bg-black/10 font-medium' : '')
              }, String(p))),
          h('button', { onClick: () => goToPage(props.currentPage + 1), disabled: props.currentPage === totalPages.value, class: 'px-2 py-1 text-sm border border-black/10 rounded hover:bg-black/5 disabled:opacity-50' }, '›'),
          h('button', { onClick: () => goToPage(totalPages.value), disabled: props.currentPage === totalPages.value, class: 'px-2 py-1 text-sm border border-black/10 rounded hover:bg-black/5 disabled:opacity-50' }, '»')
        ])
      ])
  }
})

const loading = ref(true)
const error = ref(null)


const sections = reactive({
  extraKPIs: true,
  salesChart: true,
  performanceChart: true,
  lowStock: false,
  referrers: false,
  mostViewed: false,
  viewsByDay: false,
  salesByDay: false,
  viewsVsPurchases: false,
  topSelling: false
})


const revenueChart = ref(null)
const orderChart = ref(null)
const performanceChart = ref(null)


const referrers = ref([])
const mostViewed = ref([])
const viewsByDay = ref([])
const ordersByDay = ref([]);
const vvp = ref([])
const orderStats = ref({
  total_orders: 0,
  pending_orders: 0,
  shipped_orders: 0,
  delivered_orders: 0,
  canceled_orders: 0,
  total_revenue: 0
})
const salesByDay = ref([])
const topSelling = ref([])

const viewsDays = ref(7)
const Days = ref(7)
const salesDays = ref(30)


const extra = ref({
  openReturns: 0,
  approvedReturns: 0,
  receivedReturns: 0,
  openDisputes: 0,
  reviewsCount: 0,
  avgRating: 0
})
const avgRating = computed(() => extra.value.avgRating)


const lowStock = reactive({ rows: [], loading: true })
const lowStockThreshold = ref(5)


const refPagination = reactive({ currentPage: 1, pageSize: 5 })
const mvPagination = reactive({ currentPage: 1, pageSize: 5 })
const vvpPagination = reactive({ currentPage: 1, pageSize: 5 })
const tsPagination = reactive({ currentPage: 1, pageSize: 5 })


const refSort = reactive({ key: 'views', dir: 'desc' })
const mvSort = reactive({ key: 'views_count', dir: 'desc' })
const vvpSort = reactive({ key: 'views', dir: 'desc' })
const tsSort = reactive({ key: 'total_revenue', dir: 'desc' })
const lowSort = reactive({ key: 'stock', dir: 'asc' })


const allExpanded = computed(() => Object.values(sections).every(v => v))

const toggleAll = () => {
  const shouldExpand = !allExpanded.value
  Object.keys(sections).forEach(key => {
    sections[key] = shouldExpand
  })
}

const resetSections = () => {
  sections.extraKPIs = true
  sections.salesChart = true
  sections.performanceChart = true
  sections.lowStock = false
  sections.referrers = false
  sections.mostViewed = false
  sections.viewsByDay = false
  sections.salesByDay = false
  sections.viewsVsPurchases = false
  sections.topSelling = false
}


function formatMoney(val) {
  const n = Number(val || 0)
  return new Intl.NumberFormat(undefined, { style: 'currency', currency: 'MAD', maximumFractionDigits: 2 }).format(n)
}

function formatPercent(val) {
  const n = Number(val || 0)
  return `${n.toFixed(2)}%`
}

function sortList(list, key, dir) {
  const arr = Array.isArray(list) ? [...list] : []
  return arr.sort((a, b) => {
    let av = a?.[key]; let bv = b?.[key]
    const an = Number(av); const bn = Number(bv)
    const bothNum = !Number.isNaN(an) && !Number.isNaN(bn)
    if (bothNum) return dir === 'asc' ? an - bn : bn - an
    av = (av ?? '').toString().toLowerCase()
    bv = (bv ?? '').toString().toLowerCase()
    if (av < bv) return dir === 'asc' ? -1 : 1
    if (av > bv) return dir === 'asc' ? 1 : -1
    return 0
  })
}

function paginateArray(array, page, pageSize) {
  const size = Number(pageSize) || 5
  const startIndex = (page - 1) * size
  const endIndex = startIndex + size
  return array.slice(startIndex, endIndex)
}


function lastPage(total, size) {
  return Math.max(1, Math.ceil((Number(total) || 0) / (Number(size) || 5)))
}

function goPrev(pagination) {
  if (pagination.currentPage > 1) pagination.currentPage--
}

function goNext(pagination, total) {
  const lp = lastPage(total, pagination.pageSize)
  if (pagination.currentPage < lp) pagination.currentPage++
}


function toggleOrSet(obj, key, defaultDir, pagination) {
  if (obj.key === key) obj.dir = obj.dir === 'asc' ? 'desc' : 'asc'
  else { obj.key = key; obj.dir = defaultDir || 'asc' }
  if (pagination) pagination.currentPage = 1
}

const setRefSort = (key, def = 'asc') => toggleOrSet(refSort, key, def, refPagination)
const setMvSort = (key, def = 'asc') => toggleOrSet(mvSort, key, def, mvPagination)
const setVvpSort = (key, def = 'asc') => toggleOrSet(vvpSort, key, def, vvpPagination)
const setTsSort = (key, def = 'asc') => toggleOrSet(tsSort, key, def, tsPagination)
const setLowSort = (key, def = 'asc') => toggleOrSet(lowSort, key, def)

const refArrow = key => refSort.key === key ? (refSort.dir === 'asc' ? '▲' : '▼') : ''
const mvArrow = key => mvSort.key === key ? (mvSort.dir === 'asc' ? '▲' : '▼') : ''
const vvpArrow = key => vvpSort.key === key ? (vvpSort.dir === 'asc' ? '▲' : '▼') : ''
const tsArrow = key => tsSort.key === key ? (tsSort.dir === 'asc' ? '▲' : '▼') : ''
const lowArrow = key => lowSort.key === key ? (lowSort.dir === 'asc' ? '▲' : '▼') : ''


const referrersSorted = computed(() => sortList(referrers.value, refSort.key, refSort.dir))
const mostViewedSorted = computed(() => sortList(mostViewed.value, mvSort.key, mvSort.dir))
const vvpSorted = computed(() => sortList(vvp.value, vvpSort.key, vvpSort.dir))
const topSellingSorted = computed(() => sortList(topSelling.value, tsSort.key, tsSort.dir))
const lowStockSorted = computed(() => sortList(lowStock.rows, lowSort.key, lowSort.dir))


const paginatedReferrers = computed(() => paginateArray(referrersSorted.value, refPagination.currentPage, refPagination.pageSize))
const paginatedMostViewed = computed(() => paginateArray(mostViewedSorted.value, mvPagination.currentPage, mvPagination.pageSize))
const paginatedVvp = computed(() => paginateArray(vvpSorted.value, vvpPagination.currentPage, vvpPagination.pageSize))
const paginatedTopSelling = computed(() => paginateArray(topSellingSorted.value, tsPagination.currentPage, tsPagination.pageSize))


const productsCount = computed(() => {
  const ids = new Set()
  mostViewed.value?.forEach(p => p?.id && ids.add(p.id))
  vvp.value?.forEach(r => r?.product_id && ids.add(r.product_id))
  topSelling.value?.forEach(t => t?.product_id && ids.add(t.product_id))
  return ids.size
})


function clamp(pagination, total) {
  const size = Number(pagination.pageSize) || 5
  const last = Math.max(1, Math.ceil(total / size))
  if (pagination.currentPage > last) pagination.currentPage = last
  if (pagination.currentPage < 1) pagination.currentPage = 1
}

watch(() => [refPagination.pageSize, referrersSorted.value.length], () => clamp(refPagination, referrersSorted.value.length))
watch(() => [mvPagination.pageSize, mostViewedSorted.value.length], () => clamp(mvPagination, mostViewedSorted.value.length))
watch(() => [vvpPagination.pageSize, vvpSorted.value.length], () => clamp(vvpPagination, vvpSorted.value.length))
watch(() => [tsPagination.pageSize, topSellingSorted.value.length], () => clamp(tsPagination, topSellingSorted.value.length))


function niceStep(max, ticks = 5) {
  if (max <= 0) return 1
  const raw = max / ticks
  const pow = Math.pow(10, Math.floor(Math.log10(raw)))
  const norm = raw / pow
  const m = norm <= 1 ? 1 : norm <= 2 ? 2 : norm <= 5 ? 5 : 10
  return m * pow
}

function moneyShort(n) {
  const x = Number(n || 0)
  if (x >= 1e6) return (x / 1e6).toFixed(1) + 'M'
  if (x >= 1e3) return (x / 1e3).toFixed(1) + 'k'
  return x.toFixed(0)
}

function createRevenueChart() {
  if (!revenueChart.value || !salesByDay.value.length) return

  const canvas = revenueChart.value
  const ctx = canvas.getContext('2d')


  const dpr = window.devicePixelRatio || 1
  const cssW = canvas.clientWidth || canvas.width
  const cssH = canvas.clientHeight || canvas.height
  if (canvas.width !== cssW * dpr || canvas.height !== cssH * dpr) {
    canvas.width = cssW * dpr
    canvas.height = cssH * dpr
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0)
  }
  const width = canvas.width / dpr
  const height = canvas.height / dpr


  const data = salesByDay.value.slice(-14)
  if (!data.length) return

  const maxRaw = Math.max(...data.map(d => Number(d.revenue || 0)), 0)
  const step = niceStep(maxRaw, 5)
  const maxY = Math.max(step * 5, step)


  const pad = { l: 64, r: 20, t: 20, b: 56 }
  const innerW = width - pad.l - pad.r
  const innerH = height - pad.t - pad.b
  const colW = innerW / data.length
  const barW = Math.max(8, colW * 0.6)
  const radius = Math.min(10, barW / 2)


  ctx.clearRect(0, 0, width, height)
  ctx.fillStyle = '#ffffff'
  ctx.fillRect(0, 0, width, height)


  ctx.strokeStyle = '#e5e5e5'
  ctx.lineWidth = 1
  ctx.fillStyle = '#6b7280'
  ctx.font = '12px sans-serif'
  ctx.textAlign = 'right'
  ctx.textBaseline = 'middle'
  for (let i = 0; i <= 5; i++) {
    const v = i * step
    const y = pad.t + innerH - (v / maxY) * innerH

    ctx.beginPath()
    ctx.moveTo(pad.l, y)
    ctx.lineTo(width - pad.r, y)
    ctx.stroke()

    ctx.fillText(moneyShort(v), pad.l - 8, y)
  }


  ctx.strokeStyle = '#d1d5db'
  ctx.beginPath()
  ctx.moveTo(pad.l, pad.t + innerH + 0.5)
  ctx.lineTo(width - pad.r, pad.t + innerH + 0.5)
  ctx.stroke()


  const grad = ctx.createLinearGradient(0, pad.t, 0, pad.t + innerH)
  grad.addColorStop(0, '#93c5fd')
  grad.addColorStop(1, '#3b82f6')
  ctx.fillStyle = grad
  ctx.shadowColor = 'rgba(0,0,0,0.08)'
  ctx.shadowBlur = 8
  ctx.shadowOffsetY = 4

  data.forEach((row, i) => {
    const value = Number(row.revenue || 0)
    const xCenter = pad.l + i * colW + colW / 2
    const x = Math.round(xCenter - barW / 2)
    const h = Math.max(0, (value / maxY) * innerH)
    const y = Math.round(pad.t + innerH - h)


    ctx.beginPath()
    const r = Math.min(radius, h / 2)
    ctx.moveTo(x, y + r)
    ctx.arcTo(x, y, x + r, y, r)
    ctx.lineTo(x + barW - r, y)
    ctx.arcTo(x + barW, y, x + barW, y + r, r)
    ctx.lineTo(x + barW, y + h)
    ctx.lineTo(x, y + h)
    ctx.closePath()
    ctx.fill()


    if (h > 14) {
      ctx.save()
      ctx.shadowColor = 'transparent'
      ctx.fillStyle = '#111827'
      ctx.font = '11px sans-serif'
      ctx.textAlign = 'center'
      ctx.textBaseline = 'bottom'
      ctx.fillText(moneyShort(value), x + barW / 2, y - 4)
      ctx.restore()
    }
  })


  ctx.save()
  ctx.shadowColor = 'transparent'
  ctx.fillStyle = '#6b7280'
  ctx.font = '12px sans-serif'
  const rotate = data.length > 9
  data.forEach((row, i) => {
    const d = new Date(row.date)
    const label = !isNaN(d) ? `${d.getDate()}/${d.getMonth() + 1}` : String(row.date).slice(-5)
    const xCenter = pad.l + i * colW + colW / 2
    const y = height - pad.b + 22
    if (rotate) {
      ctx.save()
      ctx.translate(xCenter, y)
      ctx.rotate(-Math.PI / 6)
      ctx.textAlign = 'right'
      ctx.fillText(label, 0, 0)
      ctx.restore()
    } else {
      ctx.textAlign = 'center'
      ctx.fillText(label, xCenter, y)
    }
  })
  ctx.restore()





}


function createOrderChart() {
  const canvas = orderChart.value
  if (!canvas) return
  const ctx = canvas.getContext('2d')


  const dpr = window.devicePixelRatio || 1
  const cssW = canvas.clientWidth || canvas.width
  const cssH = canvas.clientHeight || canvas.height
  if (canvas.width !== cssW * dpr || canvas.height !== cssH * dpr) {
    canvas.width = cssW * dpr
    canvas.height = cssH * dpr
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0)
  }
  const width = canvas.width / dpr
  const height = canvas.height / dpr


  const s = orderStats.value || {}
  const data = [
    { label: 'Delivered', value: Number(s.delivered_orders || 0), color: '#10b981' },
    { label: 'Shipped',   value: Number(s.shipped_orders   || 0), color: '#3b82f6' },
    { label: 'Pending',   value: Number(s.pending_orders   || 0), color: '#f59e0b' },
    { label: 'Canceled',  value: Number(s.canceled_orders  || 0), color: '#ef4444' },
  ].filter(d => d.value > 0).sort((a,b) => b.value - a.value)

  const total = data.reduce((sum, d) => sum + d.value, 0)
  ctx.clearRect(0, 0, width, height)
  ctx.fillStyle = '#fff'
  ctx.fillRect(0, 0, width, height)

  if (total === 0) {
    ctx.fillStyle = '#9ca3af'
    ctx.font = '14px sans-serif'
    ctx.textAlign = 'center'
    ctx.fillText('No orders yet', width / 2, height / 2)
    return
  }


  const ring = Math.min(width, height) * 0.18
  const radius = Math.min(width, height) * 0.32
  const cx = width / 2
  const cy = height / 2 - 6


  ctx.lineWidth = ring
  ctx.strokeStyle = '#eef2f7'
  ctx.beginPath()
  ctx.arc(cx, cy, radius, 0, Math.PI * 2)
  ctx.stroke()


  let start = -Math.PI / 2
  ctx.lineCap = 'round'
  ctx.shadowColor = 'rgba(0,0,0,0.06)'
  ctx.shadowBlur = 4
  ctx.shadowOffsetY = 2

  const midPoints = []
  for (const d of data) {
    const angle = (d.value / total) * Math.PI * 2
    const end = start + angle
    ctx.strokeStyle = d.color
    ctx.beginPath()
    ctx.arc(cx, cy, radius, start, end)
    ctx.stroke()

    const mid = (start + end) / 2
    midPoints.push({ mid, d })
    start = end
  }


  ctx.shadowColor = 'transparent'
  ctx.lineWidth = 1
  ctx.font = '12px sans-serif'
  for (const { mid, d } of midPoints) {
    const edgeX = cx + Math.cos(mid) * (radius + ring / 2 - 2)
    const edgeY = cy + Math.sin(mid) * (radius + ring / 2 - 2)
    const outX = cx + Math.cos(mid) * (radius + ring * 0.55)
    const outY = cy + Math.sin(mid) * (radius + ring * 0.55)


    ctx.strokeStyle = '#d1d5db'
    ctx.beginPath()
    ctx.moveTo(edgeX, edgeY)
    ctx.lineTo(outX, outY)
    ctx.stroke()


    const percent = Math.round((d.value / total) * 100)
    const alignLeft = Math.cos(mid) >= 0
    const tx = outX + (alignLeft ? 8 : -8)
    const ty = outY + 4
    ctx.textAlign = alignLeft ? 'left' : 'right'
    ctx.fillStyle = '#374151'
    ctx.fillText(`${d.label} • ${percent}%`, tx, ty)
  }


  ctx.fillStyle = '#111827'
  ctx.font = '600 20px system-ui, -apple-system, Segoe UI, Roboto, sans-serif'
  ctx.textAlign = 'center'
  ctx.textBaseline = 'middle'
  ctx.fillText(`${total}`, cx, cy - 4)

  ctx.fillStyle = '#6b7280'
  ctx.font = '12px sans-serif'
  ctx.fillText('orders', cx, cy + 14)
}

function toISO(d) {
  const y = d.getFullYear()
  const m = String(d.getMonth() + 1).padStart(2, '0')
  const day = String(d.getDate()).padStart(2, '0')
  return `${y}-${m}-${day}`
}



function drawSmoothLine(ctx, pts) {
  if (pts.length < 2) return
  ctx.beginPath()
  ctx.moveTo(pts[0].x, pts[0].y)
  for (let i = 0; i < pts.length - 1; i++) {
    const p0 = pts[i - 1] || pts[i]
    const p1 = pts[i]
    const p2 = pts[i + 1]
    const p3 = pts[i + 2] || p2
    const cp1x = p1.x + (p2.x - p0.x) / 6
    const cp1y = p1.y + (p2.y - p0.y) / 6
    const cp2x = p2.x - (p3.x - p1.x) / 6
    const cp2y = p2.y - (p3.y - p1.y) / 6
    ctx.bezierCurveTo(cp1x, cp1y, cp2x, cp2y, p2.x, p2.y)
  }
  ctx.stroke()
}

let perfHoverIndex = null

function createPerformanceChart() {
  const canvas = performanceChart.value
  if (!canvas) return
  const ctx = canvas.getContext('2d')


  const dpr = window.devicePixelRatio || 1
  const cssW = canvas.clientWidth || canvas.width
  const cssH = canvas.clientHeight || canvas.height
  if (canvas.width !== cssW * dpr || canvas.height !== cssH * dpr) {
    canvas.width = cssW * dpr
    canvas.height = cssH * dpr
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0)
  }
  const width = canvas.width / dpr
  const height = canvas.height / dpr


  const vMap = new Map((viewsByDay.value || []).map(r => [r.date, Number(r.views || 0)]))
  const oMap = new Map((ordersByDay.value || []).map(r => [r.date, Number(r.orders || 0)]))
  const allDates = [...new Set([...vMap.keys(), ...oMap.keys()])].sort((a,b)=>new Date(a)-new Date(b))
  const endISO = allDates.length ? allDates[allDates.length - 1] : toISO(new Date())
  const end = new Date(endISO)
  const lastN = 30
  const dates = Array.from({ length: lastN }, (_, i) => {
    const d = new Date(end); d.setDate(d.getDate() - (lastN - 1 - i))
    return toISO(d)
  })
  const data = dates.map(d => ({ date: d, views: vMap.get(d) || 0, orders: oMap.get(d) || 0 }))
  if (!data.length) return


  const maxRaw = Math.max(...data.map(x => Math.max(x.views, x.orders)), 0)
  const step = niceStep(maxRaw, 5)
  const maxY = Math.max(step * 5, 1)
  const pad = { l: 56, r: 16, t: 16, b: 48 }
  const innerW = width - pad.l - pad.r
  const innerH = height - pad.t - pad.b
  const xSpacing = data.length > 1 ? innerW / (data.length - 1) : 0
  const X = i => pad.l + i * xSpacing
  const Y = v => pad.t + innerH - (v / maxY) * innerH


  ctx.clearRect(0, 0, width, height)
  ctx.fillStyle = '#ffffff'
  ctx.fillRect(0, 0, width, height)


  ctx.strokeStyle = '#e5e5e5'
  ctx.lineWidth = 1
  ctx.fillStyle = '#6b7280'
  ctx.font = '12px sans-serif'
  ctx.textAlign = 'right'
  ctx.textBaseline = 'middle'
  for (let i = 0; i <= 5; i++) {
    const v = i * step
    const y = Y(v)
    ctx.beginPath(); ctx.moveTo(pad.l, y); ctx.lineTo(width - pad.r, y); ctx.stroke()
    ctx.fillText(String(v), pad.l - 8, y)
  }


  const ptsViews  = data.map((d, i) => ({ x: X(i), y: Y(d.views) }))
  const ptsOrders = data.map((d, i) => ({ x: X(i), y: Y(d.orders) }))


  fillArea(ctx, ptsViews,  'rgba(59,130,246,1)',  pad.t, innerH, v=>Y(v))
  fillArea(ctx, ptsOrders, 'rgba(16,185,129,1)', pad.t, innerH, v=>Y(v))


  ctx.lineJoin = 'round'
  ctx.lineCap  = 'round'
  ctx.shadowColor = 'rgba(0,0,0,0.04)'
  ctx.shadowBlur  = 4
  ctx.shadowOffsetY = 2
  ctx.strokeStyle = '#3b82f6'; ctx.lineWidth = 2.25; drawSmoothLine(ctx, ptsViews)
  ctx.strokeStyle = '#10b981'; ctx.lineWidth = 2.25; drawSmoothLine(ctx, ptsOrders)


  drawDots(ctx, ptsViews,  '#3b82f6')
  drawDots(ctx, ptsOrders, '#10b981')


  ctx.save()
  ctx.shadowColor = 'transparent'
  ctx.fillStyle = '#6b7280'
  ctx.font = '12px sans-serif'
  ctx.textAlign = 'center'
  ctx.textBaseline = 'alphabetic'
  const stepX = Math.max(1, Math.ceil(data.length / 10))
  data.forEach((d, i) => {
    if (i % stepX !== 0 && i !== data.length - 1) return
    const nd = new Date(d.date)
    const label = !isNaN(nd) ? `${nd.getDate()}/${nd.getMonth()+1}` : d.date.slice(5)
    ctx.fillText(label, X(i), height - 12)
  })
  ctx.restore()


  ctx.fillStyle = '#3b82f6'; ctx.fillRect(width - 170, 18, 12, 12)
  ctx.fillStyle = '#374151'; ctx.fillText('Views',  width - 150, 28)
  ctx.fillStyle = '#10b981'; ctx.fillRect(width - 95, 18, 12, 12)
  ctx.fillStyle = '#374151'; ctx.fillText('Orders', width - 75, 28)



  canvas._perf = { data, pad, xSpacing, X, Y, width, height }


  const parent = canvas.parentElement
  if (parent && getComputedStyle(parent).position === 'static') {
    parent.style.position = 'relative'
  }
  let tip = parent?.querySelector('.chart-tooltip')
  if (!tip && parent) {
    tip = document.createElement('div')
    tip.className = 'chart-tooltip'
    Object.assign(tip.style, {
      position: 'absolute',
      pointerEvents: 'none',
      background: '#fff',
      border: '1px solid rgba(0,0,0,0.08)',
      boxShadow: '0 8px 24px rgba(0,0,0,0.12)',
      borderRadius: '8px',
      padding: '8px 10px',
      font: '12px sans-serif',
      color: '#111827',
      zIndex: 10,
      transform: 'translate(-50%,-110%)',
      whiteSpace: 'nowrap',
      display: 'none'
    })
    parent.appendChild(tip)
  }
  canvas._perf.tip = tip


  if (perfHoverIndex != null) drawHover(ctx, canvas._perf, perfHoverIndex)


  if (!canvas._perfHandlersAttached) {
    const onMove = (e) => {
      const rect = canvas.getBoundingClientRect()
      const x = e.clientX - rect.left
      const y = e.clientY - rect.top
      const st = canvas._perf
      if (!st) return


      if (x < st.pad.l || x > st.width - st.pad.r || y < st.pad.t || y > st.height - st.pad.b) {
        perfHoverIndex = null
        hideTooltip(st.tip)

        createPerformanceChart()
        return
      }


      const i = Math.max(0, Math.min(st.data.length - 1, Math.round((x - st.pad.l) / (st.xSpacing || 1))))
      if (i !== perfHoverIndex) {
        perfHoverIndex = i

        createPerformanceChart()

        drawHover(ctx, st, i)
      }
    }

    const onLeave = () => {
      perfHoverIndex = null
      hideTooltip(canvas._perf?.tip)
      createPerformanceChart()
    }

    canvas.addEventListener('mousemove', onMove)
    canvas.addEventListener('mouseleave', onLeave)
    canvas._perfHandlersAttached = true
  }
}



function fillArea(ctx, pts, rgba, topY, innerH, Y) {
  const grad = ctx.createLinearGradient(0, topY, 0, topY + innerH)
  grad.addColorStop(0,   rgba.replace('1)', '0.25)'))
  grad.addColorStop(1.0, rgba.replace('1)', '0.05)'))
  ctx.fillStyle = grad
  ctx.beginPath()
  ctx.moveTo(pts[0].x, Y(0))
  ctx.lineTo(pts[0].x, pts[0].y)
  for (let i = 0; i < pts.length - 1; i++) {
    const p0 = pts[i - 1] || pts[i]
    const p1 = pts[i]
    const p2 = pts[i + 1]
    const p3 = pts[i + 2] || p2
    const cp1x = p1.x + (p2.x - p0.x) / 6
    const cp1y = p1.y + (p2.y - p0.y) / 6
    const cp2x = p2.x - (p3.x - p1.x) / 6
    const cp2y = p2.y - (p3.y - p1.y) / 6
    ctx.bezierCurveTo(cp1x, cp1y, cp2x, cp2y, p2.x, p2.y)
  }
  ctx.lineTo(pts[pts.length - 1].x, Y(0))
  ctx.closePath()
  ctx.fill()
}

function drawDots(ctx, pts, color) {
  ctx.save()
  ctx.shadowColor = 'transparent'
  ctx.fillStyle = color
  ctx.strokeStyle = '#ffffff'
  ctx.lineWidth = 1.5
  for (const p of pts) {
    ctx.beginPath()
    ctx.arc(p.x, p.y, 3, 0, Math.PI * 2)
    ctx.fill()
    ctx.stroke()
  }
  ctx.restore()
}

function drawHover(ctx, st, i) {
  const { data, X, Y, pad, width, height, tip } = st
  const x = X(i)
  const v = data[i].views
  const o = data[i].orders
  const yV = Y(v)
  const yO = Y(o)


  ctx.save()
  ctx.strokeStyle = '#d1d5db'
  ctx.lineWidth = 1
  ctx.setLineDash([4, 4])
  ctx.beginPath(); ctx.moveTo(x, pad.t); ctx.lineTo(x, height - pad.b); ctx.stroke()
  ctx.restore()


  const dot = (y, color) => {
    ctx.save()
    ctx.fillStyle = color
    ctx.strokeStyle = '#fff'
    ctx.lineWidth = 2
    ctx.beginPath(); ctx.arc(x, y, 5, 0, Math.PI * 2); ctx.fill(); ctx.stroke()
    ctx.restore()
  }
  dot(yV, '#3b82f6')
  dot(yO, '#10b981')


  if (tip) {
    const nd = new Date(data[i].date)
    const dateText = !isNaN(nd) ? nd.toLocaleDateString(undefined, { month: 'short', day: 'numeric' }) : data[i].date
    tip.innerHTML =
      `<div style="font-weight:600;margin-bottom:4px">${dateText}</div>
       <div><span style="color:#3b82f6">●</span> Views: ${v}</div>
       <div><span style="color:#10b981">●</span> Orders: ${o}</div>`


    const y = Math.min(yV, yO) - 8
    const parentRect = tip.parentElement.getBoundingClientRect()
    const canvasRect = ctx.canvas.getBoundingClientRect()
    const relX = x + (canvasRect.left - parentRect.left)
    const relY = y + (canvasRect.top - parentRect.top)


    const padX = 10
    const maxLeft = parentRect.width - padX
    const left = Math.max(padX, Math.min(maxLeft, relX))
    tip.style.left = `${left}px`
    tip.style.top = `${relY}px`
    tip.style.display = 'block'
  }
}

function hideTooltip(tip) { if (tip) tip.style.display = 'none' }








async function loadThreadsAndReviews() {
  try {
    const [threadsRes, reviewsRes] = await Promise.allSettled([
      api.get('/vendor/threads'),
      api.get('/vendor/reviews')
    ])

    if (threadsRes.status === 'fulfilled') {
      const rows = Array.isArray(threadsRes.value.data)
        ? threadsRes.value.data
        : (Array.isArray(threadsRes.value.data?.data) ? threadsRes.value.data.data : [])

      const isReturn = (t) => String(t?.return_status ?? 'none').toLowerCase() !== 'none'
      const r = rows.filter(isReturn)
      extra.value.openReturns = r.filter(x => ['requested', 'approved'].includes(String(x.return_status).toLowerCase())).length
      extra.value.approvedReturns = r.filter(x => String(x.return_status).toLowerCase() === 'approved').length
      extra.value.receivedReturns = r.filter(x => String(x.return_status).toLowerCase() === 'received').length

      const isDisputeOpen = (t) => {
        const s = String(t?.dispute_status ?? 'none').toLowerCase()
        return s !== 'none' && !['resolved', 'resolved_buyer', 'resolved_seller', 'refunded', 'closed'].includes(s)
      }
      extra.value.openDisputes = rows.filter(isDisputeOpen).length
    }

    if (reviewsRes.status === 'fulfilled') {
      const arr = Array.isArray(reviewsRes.value.data?.data)
        ? reviewsRes.value.data.data
        : (Array.isArray(reviewsRes.value.data) ? reviewsRes.value.data : [])
      extra.value.reviewsCount = arr.length
      if (arr.length) {
        const sum = arr.reduce((s, r) => s + Number(r.rating || 0), 0)
        extra.value.avgRating = sum / arr.length
      } else {
        extra.value.avgRating = 0
      }
    }
  } catch {

  }
}


async function loadLowStock(threshold = lowStockThreshold.value) {
  lowStock.loading = true
  try {

    let rows = []
    try {
      const { data } = await api.get('/vendor/products', { params: { stock: 'low', per_page: 100 } })
      rows = Array.isArray(data?.data) ? data.data : (Array.isArray(data) ? data : [])
    } catch {

      const { data } = await api.get('/vendor/products', { params: { per_page: 100 } })
      rows = Array.isArray(data?.data) ? data.data : (Array.isArray(data) ? data : [])
    }


    const out = []
    for (const p of rows) {
      const productId = p.id
      const productName = p.name || p.product_name || `#${productId}`
      const status = p.status || p.product_status || null

      if (Array.isArray(p.variants) && p.variants.length) {
        for (const v of p.variants) {
          const qty = Number(v.stock_quantity ?? v.stock ?? 0)
          if (qty <= threshold) {
            out.push({
              key: `p${productId}-v${v.id}`,
              product_id: productId,
              product_name: productName,
              variant_id: v.id,
              variant_label: variantLabel(v),
              sku: v.sku || v.variant_sku || null,
              stock: qty,
              status
            })
          }
        }
      } else {
        const qty = Number(p.stock_quantity ?? p.stock ?? 0)
        if (qty <= threshold) {
          out.push({
            key: `p${productId}`,
            product_id: productId,
            product_name: productName,
            variant_id: null,
            variant_label: null,
            sku: p.sku || p.product_sku || null,
            stock: qty,
            status
          })
        }
      }
    }

    lowStock.rows = out
  } finally {
    lowStock.loading = false
  }
}

function variantLabel(v) {
  const attrs = v?.attributes && typeof v.attributes === 'object'
    ? Object.entries(v.attributes).map(([k, val]) => `${k}:${val}`).join(', ')
    : ''
  return [v?.name, attrs].filter(Boolean).join(' • ')
}

function applyLowStockThreshold() {
  if (!Number.isFinite(lowStockThreshold.value) || lowStockThreshold.value < 0) {
    lowStockThreshold.value = 0
  }
  loadLowStock(lowStockThreshold.value)
}


async function loadViewsByDay(days) {
  try {
    viewsDays.value = Number(days) || 7
    const res = await getViewsByDay(viewsDays.value)
    viewsByDay.value = res || []
  } catch {
    viewsByDay.value = []
  }
}

async function loadOrdersByDay() {
  try {
    const res = await getOrderByDay();
    console.log('Orders by day:', res);
    ordersByDay.value = res || [];
  } catch (error) {
    console.error('Failed to load orders by day:', error);
    ordersByDay.value = [];
  }
}


async function loadSalesByDay(days) {
  try {
    salesDays.value = Number(days) || 30
    const res = await getSalesByDay(salesDays.value)
    salesByDay.value = res || []

    nextTick(() => {
      createRevenueChart()
    })
  } catch {
    salesByDay.value = []
  }
}


watch([salesByDay, orderStats, vvp,ordersByDay], () => {
  nextTick(() => {
    createRevenueChart()
    createOrderChart()
    createPerformanceChart()
  })
}, { deep: true })


watch(() => sections.salesChart, (isOpen) => {
  if (isOpen) {
    nextTick(() => {
      createRevenueChart()
      createOrderChart()
    })
  }
})

watch(() => sections.performanceChart, (isOpen) => {
  if (isOpen) {
    nextTick(() => {
      createPerformanceChart()
    })
  }
})


onMounted(async () => {
  try {
    const [r, m, vb, vv, os, sd, ts] = await Promise.all([
      getVendorReferrers(),
      getMostViewed(),
      getViewsByDay(viewsDays.value),
      getViewsVsPurchases(),
      getOrderStats(),
      getSalesByDay(salesDays.value),
      getTopSellingProducts(),

    ])

    referrers.value = r || []
    mostViewed.value = m || []
    viewsByDay.value = vb || []
    vvp.value = vv || []
    orderStats.value = os || {
      total_orders: 0,
      pending_orders: 0,
      shipped_orders: 0,
      delivered_orders: 0,
      canceled_orders: 0,
      total_revenue: 0
    }
    salesByDay.value = sd || []
    topSelling.value = ts || []

    await Promise.all([
      loadThreadsAndReviews(),
      loadLowStock()
    ])


    nextTick(() => {
      createRevenueChart()
      createOrderChart()
      createPerformanceChart()
    })
  } catch (e) {
    error.value = e?.response?.data?.message || 'Failed to load dashboard.'
  } finally {
    loading.value = false
  }
await loadOrdersByDay()
console.log('orders by day1:', ordersByDay.value);
})
</script>

<style scoped>
table td, table th { border-color: rgba(0,0,0,0.06); }
.th-btn { display: inline-flex; align-items: center; gap: .375rem; cursor: pointer; user-select: none; }
.arrow { opacity: .7; }

.card-3d {
  background: white;
  border: 1px solid rgba(0,0,0,0.06);
  border-radius: 1rem;
  padding: 1rem;
  box-shadow: 0 1px 0 rgba(0,0,0,0.02), 0 8px 24px rgba(0,0,0,0.06);
  transition: all 0.3s ease;
}

.card-3d:hover {
  box-shadow: 0 1px 0 rgba(0,0,0,0.02), 0 12px 32px rgba(0,0,0,0.08);
}

.btn-3d, .btn-3d-primary {
  border-radius: .75rem;
  border: 1px solid rgba(0,0,0,0.08);
  background: #fff;
  box-shadow: 0 1px 0 rgba(0,0,0,0.02), 0 6px 16px rgba(0,0,0,0.06);
  transition: all 0.2s ease;
}

.btn-3d-primary {
  background: var(--accent, #111827);
  color: white;
  border-color: transparent;
}

.btn-3d:hover, .btn-3d-primary:hover {
  transform: translateY(-1px);
  box-shadow: 0 2px 0 rgba(0,0,0,0.02), 0 8px 20px rgba(0,0,0,0.08);
}

.table-3d { border-collapse: collapse; }
.table-3d th, .table-3d td { border-bottom: 1px solid rgba(0,0,0,0.06); }

.stat-pill {
  border: 1px solid rgba(0,0,0,0.06);
  border-radius: .75rem;
  padding: .75rem;
  background: #fff;
  box-shadow: 0 1px 0 rgba(0,0,0,0.02), 0 6px 16px rgba(0,0,0,0.05);
  transition: transform 0.2s ease;
}

.stat-pill:hover {
  transform: translateY(-2px);
}

canvas {
  border-radius: 0.5rem;
  background: #fafafa;
}
</style>
