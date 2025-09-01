export default [
  {
    path: '/admin/categories',
    name: 'admin.categories',
    meta: { requiresAuth: true, role: 'admin', layout: 'admin' },
    component: () => import('@/admin/pages/categories/AdminCategoriesIndex.vue'),
  },
]
