import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/store/auth'
import api from '@/lib/api'

const AdminLogin  = () => import('../pages/auth/AdminLogin.vue')
const AdminLayout = () => import('../layouts/AdminLayout.vue')

const AdminDashboard = () => import('../pages/Dashboard.vue')


const VendorsIndex = () => import('../pages/vendors/VendorsIndex.vue')
const VendorShow   = () => import('../pages/vendors/VendorShow.vue')


const RefundsIndex = () => import('../pages/refunds/RefundRequestsIndex.vue')
const RefundShow   = () => import('../pages/refunds/RefundRequestShow.vue')


const StatementsIndex = () => import('../pages/finance/StatementsIndex.vue')
const StatementShow   = () => import('../pages/finance/StatementShow.vue')


const ThreadsIndex = () => import('../pages/threads/ThreadsIndex.vue')
const ThreadShow   = () => import('../pages/threads/ThreadShow.vue')


const UsersIndex = () => import('../pages/users/UsersIndex.vue')
const UserShow   = () => import('../pages/users/UserShow.vue')


const ProductsIndex   = () => import('../pages/products/ProductsIndex.vue')
const ProductShow     = () => import('../pages/products/ProductShow.vue')
const ProductModerate = () => import('../pages/products/ProductModerate.vue')


const OrderSearch = () => import('../pages/orders/AdminOrderSearch.vue')
const OrderShow   = () => import('../pages/orders/AdminOrderShow.vue')


const AdminTagsIndex       = () => import('../pages/tags/TagsIndex.vue')
const AdminCategoriesIndex = () => import('../pages/categories/CategoriesIndex.vue')
const AdminCategoryTemplatesIndex = () => import('../pages/categoryTemplates/CategoryTemplatesIndex.vue')

const router = createRouter({
  history: createWebHistory('/admin'),
  routes: [
    { path: '/login', name: 'admin.login', component: AdminLogin, meta: { public: true } },
    {
      path: '/',
      component: AdminLayout,
      children: [
        { path: '', name: 'admin.dashboard', component: AdminDashboard },


        { path: 'vendors',           name: 'admin.vendors',       component: VendorsIndex },
        { path: 'vendors/:id(\\d+)', name: 'admin.vendors.show',  component: VendorShow, props: true },


        { path: 'refunds',           name: 'admin.refunds',       component: RefundsIndex },
        { path: 'refunds/:id(\\d+)', name: 'admin.refunds.show',  component: RefundShow, props: true },


        { path: 'statements',           name: 'admin.statements',      component: StatementsIndex },
        { path: 'statements/:id(\\d+)', name: 'admin.statements.show', component: StatementShow, props: true },


        { path: 'threads',           name: 'admin.threads',       component: ThreadsIndex },
        { path: 'threads/:id(\\d+)', name: 'admin.threads.show',  component: ThreadShow, props: true },


        { path: 'users',             name: 'admin.users',         component: UsersIndex },
        { path: 'users/:id(\\d+)',   name: 'admin.users.show',    component: UserShow, props: true },


        { path: 'products',                      name: 'admin.products',           component: ProductsIndex },
        { path: 'products/:id(\\d+)/moderate',   name: 'admin.products.moderate',  component: ProductModerate, props: true, meta: { modalOf: 'admin.products' } },
        { path: 'products/:id(\\d+)',            name: 'admin.products.show',      component: ProductShow, props: true },


        { path: 'orders/search',    name: 'admin.orders.search', component: OrderSearch },
        { path: 'orders/:id(\\d+)', name: 'admin.orders.show',   component: OrderShow, props: true },


        { path: 'tags',                name: 'admin.tags',               component: AdminTagsIndex },
        { path: 'categories',          name: 'admin.categories',         component: AdminCategoriesIndex },
        { path: 'category-templates',  name: 'admin.categoryTemplates',  component: AdminCategoryTemplatesIndex },
      ],
    },
  ],
  scrollBehavior: () => ({ top: 0 }),
})


router.beforeEach(async (to, from, next) => {
  const auth = useAuthStore()
  if (auth.token && !api.defaults.headers.common.Authorization) {
    api.defaults.headers.common.Authorization = `Bearer ${auth.token}`
  }
  if (to.meta?.public) return next()

  if (!auth.token) return next({ name: 'admin.login', query: { redirect: to.fullPath } })
  if (!auth.user) { try { await auth.fetchUser() } catch {} }
  if ((auth.user?.role || '').toLowerCase() !== 'admin') {
    return next({ name: 'admin.login', query: { notallowed: 1 } })
  }
  next()
})

export default router
