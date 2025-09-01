export default [
  {
    path: '/admin/tags',
    name: 'admin.tags',
    meta: { requiresAuth: true, role: 'admin', layout: 'admin' },
    component: () => import('@/admin/pages/tags/AdminTagsIndex.vue'),
  },
]
