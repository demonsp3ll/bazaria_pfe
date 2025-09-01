

import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/store/auth'
import api from '@/lib/api'

const GuestLayout = () => import('@/layouts/GuestLayout.vue')
const VendorShell = () => import('@/layouts/VendorShell.vue')


const Home         = () => import('@/pages/public/Home.vue')
const Shop         = () => import('@/pages/public/Shop.vue')
const ShopByVendor = () => import('@/pages/public/ShopByVendor.vue')
const ProductShow  = () => import('@/pages/public/ProductShow.vue')
const Cart         = () => import('@/pages/public/Cart.vue')
const Wishlist     = () => import('@/pages/public/Wishlist.vue')
const Top          = () => import('@/pages/public/Top.vue')
const Checkout     = () => import('@/pages/public/Checkout.vue')
const ShopsIndex   = () => import('@/pages/public/ShopsIndex.vue')


const BuyerFollows     = () => import('@/pages/account/Follows.vue')
const AccountProfile   = () => import('@/pages/account/Profile.vue')
const AccountAddresses = () => import('@/pages/account/Addresses.vue')
const BuyerDisputes    = () => import('@/pages/account/Disputes.vue')


const Login    = () => import('@/pages/auth/Login.vue')
const Register = () => import('@/pages/auth/Register.vue')


const VendorSettingsShell    = () => import('@/pages/vendor/settings/SettingsShell.vue')
const VendorShopProfile      = () => import('@/pages/vendor/settings/ShopProfile.vue')
const VendorShopBranding     = () => import('@/pages/vendor/settings/ShopBranding.vue')
const VendorShopPolicies     = () => import('@/pages/vendor/settings/ShopPolicies.vue')
const VendorShopSEO          = () => import('@/pages/vendor/settings/ShopSEO.vue')
const VendorSettingsActivity = () => import('@/pages/vendor/settings/Activity.vue')
const VendorShopVacation     = () => import('@/pages/vendor/settings/ShopVacation.vue')


const VendorApplication    = () => import('@/pages/vendor/VendorApplication.vue')
const VendorDashboard      = () => import('@/pages/vendor/Dashboard.vue')
const OnboardWelcome       = () => import('@/pages/vendor/onboarding/Welcome.vue')
const OnboardShopName      = () => import('@/pages/vendor/onboarding/ShopName.vue')
const OnboardShopDetails   = () => import('@/pages/vendor/onboarding/ShopDetails.vue')
const OnboardPayouts       = () => import('@/pages/vendor/onboarding/Payouts.vue')
const OnboardReview        = () => import('@/pages/vendor/onboarding/Review.vue')
const VendorProducts       = () => import('@/pages/vendor/ProductsList.vue')
const VendorProductNew     = () => import('@/pages/vendor/ProductWizard.vue')
const VendorProductShow    = () => import('@/pages/vendor/ProductDetail.vue')
const VendorOrderShow      = () => import('@/pages/vendor/OrderShow.vue')
const VendorOrderList      = () => import('@/pages/vendor/OrdersList.vue')
const VendorThreads        = () => import('@/pages/vendor/Threads.vue')
const VendorStockMovements = () => import('@/pages/vendor/StockMovements.vue')
const VendorReturnsQueue   = () => import('@/pages/vendor/ReturnsQueue.vue')
const VendorReviews        = () => import('@/pages/vendor/Reviews.vue')


const VendorStatementsIndex = () => import('@/pages/vendor/finance/VendorStatementsIndex.vue')
const VendorStatementShow   = () => import('@/pages/vendor/finance/VendorStatementShow.vue')
const VendorPayoutsIndex    = () => import('@/pages/vendor/finance/VendorPayoutsIndex.vue')
const VendorPayoutShow      = () => import('@/pages/vendor/finance/VendorPayoutShow.vue')
const Payout = () => import('@/pages/vendor/Payout.vue')


const routes = [

  {
    path: '/',
    component: GuestLayout,
    children: [

      {
        path: 'notifications',
        name: 'account.notifications',
        component: () => import('@/pages/account/Notifications.vue'),
        meta: { requiresAuth: true },
      },

      { path: 'account/profile',   name: 'account.profile',   component: AccountProfile,   meta: { requiresAuth: true } },
      { path: 'account/addresses', name: 'account.addresses', component: AccountAddresses, meta: { requiresAuth: true } },
      { path: 'account/follows',   name: 'buyer.follows',     component: BuyerFollows,     meta: { requiresAuth: true } },
      { path: 'orders',            name: 'buyer.orders',      component: () => import('@/pages/account/OrdersList.vue'), meta: { requiresAuth: true } },
      { path: 'orders/:id',        name: 'buyer.orders.show', component: () => import('@/pages/account/OrderShow.vue'), props: true, meta: { requiresAuth: true } },
      { path: 'account/disputes',  name: 'buyer.disputes',    component: BuyerDisputes,    meta: { requiresAuth: true } },
      { path: 'account/refunds',   name: 'buyer.refunds',     component: () => import('@/pages/account/RefundRequests.vue'), meta: { requiresAuth: true } },


      { path: '',                     name: 'public.home',         component: Home },
      { path: 'shop',                 name: 'public.shop',         component: Shop, alias: ['/products'] },
      { path: 'shop/:slug',           name: 'public.shop.show',    component: ShopByVendor, props: true },
      { path: 'product/:idOrSlug',    name: 'public.product.show', component: ProductShow,  props: true, alias: ['/products/:idOrSlug'] },
      { path: 'cart',                 name: 'public.cart',         component: Cart },
      { path: 'wishlist',             name: 'public.wishlist',     component: Wishlist },
      { path: 'top',                  name: 'public.top',          component: Top },
      { path: 'checkout',             name: 'public.checkout',     component: Checkout },
      { path: 'shops',                name: 'public.shopsindex',   component: ShopsIndex },


      { path: 'categories',   redirect: { name: 'public.shop' } },
      { path: 'favorites',    redirect: { name: 'public.wishlist' } },
      { path: 'artisans',     redirect: { name: 'public.shop' } },
      { path: 'new-arrivals', redirect: { name: 'public.shop' } },
      { path: 'about',        redirect: { name: 'public.home' } },
      { path: 'help',         redirect: { name: 'public.home' } },
      { path: 'terms',        redirect: { name: 'public.home' } },
      { path: 'privacy',      redirect: { name: 'public.home' } },
      { path: 'shipping',     redirect: { name: 'public.shop' } },
      { path: 'size-guide',   redirect: { name: 'public.shop' } },


      { path: 'login',    component: Login },
      { path: 'register', component: Register },
      { path: 'forgot-password', redirect: '/login' },


      {
        path: 'logout',
        name: 'auth.logout',
        beforeEnter: async () => {
          const auth = useAuthStore()
          try {
            if (typeof auth.logout === 'function') {
              await auth.logout()
            } else {
              auth.token = null
              auth.user = null
            }
          } catch {}
          try { delete api.defaults.headers.common.Authorization } catch {}
          sessionStorage.removeItem('__prev_path')
          return { name: 'public.home' }
        },
      },


      { path: 'vendor/apply',      name: 'vendor.apply',       component: OnboardWelcome,     meta: { requiresAuth: true } },
      { path: 'vendor/dashboard-legacy', name: 'vendor.dashboard.legacy', component: VendorDashboard, meta: { requiresAuth: true } },
      { path: 'sell',              name: 'vendor.sell',        component: OnboardWelcome,     meta: { requiresAuth: true } },
      { path: 'sell/shop-name',    name: 'vendor.shopname',    component: OnboardShopName,    meta: { requiresAuth: true } },
      { path: 'sell/shop-details', name: 'vendor.shopdetails', component: OnboardShopDetails, meta: { requiresAuth: true } },
      { path: 'sell/payouts',      name: 'vendor.payouts',     component: OnboardPayouts,     meta: { requiresAuth: true } },
      { path: 'sell/review',       name: 'vendor.review',      component: OnboardReview,      meta: { requiresAuth: true } },
    ],
  },


  {
    path: '/vendor',
    component: VendorShell,
    meta: { requiresVendor: true },
    children: [
      { path: '', redirect: { name: 'vendor.dashboard' } },
      { path: 'dashboard',        name: 'vendor.dashboard',        component: VendorDashboard },


      { path: 'orders',           name: 'vendor.orders.list',      component: VendorOrderList },
      { path: 'orders/:id(\\d+)', name: 'vendor.orders.show',      component: VendorOrderShow, props: true },


      { path: 'threads',          name: 'vendor.threads',          component: VendorThreads },


      { path: 'returns',          name: 'vendor.returns',          component: VendorReturnsQueue },
      { path: 'stock',            name: 'vendor.stock',            component: VendorStockMovements },


      { path: 'products',         name: 'vendor.products',         component: VendorProducts },
      { path: 'products/new',     name: 'vendor.products.new',     component: VendorProductNew },
      { path: 'products/:id(\\d+)', name: 'vendor.products.show',  component: VendorProductShow, props: true },


      { path: 'reviews',          name: 'vendor.reviews',          component: VendorReviews },


      { path: 'finance/statements',           name: 'vendor.finance.statements',      component: VendorStatementsIndex },
      { path: 'finance/statements/:id(\\d+)', name: 'vendor.finance.statements.show', component: VendorStatementShow,  props: true },
      { path: 'finance/payouts',              name: 'vendor.finance.payouts',         component: VendorPayoutsIndex },
      { path: 'finance/payouts/:id(\\d+)',    name: 'vendor.finance.payouts.show',    component: VendorPayoutShow,     props: true },


      {
        path: 'settings',
        component: VendorSettingsShell,
        children: [
          { path: '',         redirect: { name: 'vendor.settings.profile' } },
          { path: 'profile',  name: 'vendor.settings.profile',  component: VendorShopProfile },
          { path: 'branding', name: 'vendor.settings.branding', component: VendorShopBranding },
          { path: 'policies', name: 'vendor.settings.policies', component: VendorShopPolicies },
          { path: 'seo',      name: 'vendor.settings.seo',      component: VendorShopSEO },
          { path: 'activity', name: 'vendor.settings.activity', component: VendorSettingsActivity },
          { path: 'vacation', name: 'vendor.settings.vacation', component: VendorShopVacation },
{ path: 'payout', name: 'vendor.settings.payout', component: Payout },

        ],
      },
    ],
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior: () => ({ top: 0 }),
})

router.afterEach((to, from) => {
  if (from && from.fullPath) sessionStorage.setItem('__prev_path', from.fullPath)
})

router.beforeEach(async (to, from, next) => {
  const auth = useAuthStore()

  if (typeof auth.initFromStorage === 'function') {
    auth.initFromStorage()
  } else if (auth.token && !api.defaults.headers.common.Authorization) {
    api.defaults.headers.common.Authorization = `Bearer ${auth.token}`
  }

  if (auth.token && !auth.user && !auth.loading) {
    try { await auth.fetchUser() } catch {}
  }

  if (to.matched.some(r => r.meta?.requiresAuth)) {
    if (!auth.token) {
      return next({ path: '/login', query: { redirect: to.fullPath } })
    }
  }

  if (to.matched.some(r => r.meta?.requiresVendor)) {
    if (!auth.token) {
      return next({ path: '/login', query: { redirect: to.fullPath } })
    }

    const roles = Array.isArray(auth.user?.roles) ? auth.user.roles.map(r => String(r).toLowerCase()) : []
    const role  = String(auth.user?.role || '').toLowerCase()
    const isAdmin = !!auth.user?.is_admin || role === 'admin' || roles.includes('admin')
    const hasVendorRel = !!auth.user?.vendor || !!auth.user?.vendor_id
    const isVendorRole = role === 'vendor' || roles.includes('vendor')
    let isVendorish = isAdmin || hasVendorRel || isVendorRole

    if (!isVendorish) {
      const cacheKey = 'vendor.probe.ok'
      const cached = sessionStorage.getItem(cacheKey)
      if (cached === '1') {
        isVendorish = true
      } else {
        try {
          const tryUrls = [
            '/vendor/orders?per_page=1',
            '/vendor/products?per_page=1',
            '/vendor/finance/statements?per_page=1',
          ]
          let ok = false
          for (const u of tryUrls) {
            try {
              const res = await api.get(u)
              if (res && res.status >= 200 && res.status < 300) { ok = true; break }
            } catch {}
          }
          if (ok) {
            isVendorish = true
            sessionStorage.setItem(cacheKey, '1')
          }
        } catch {}
      }
    }

    if (!isVendorish) {
      return next({ name: 'vendor.apply' })
    }
  }

  next()
})

export default router
