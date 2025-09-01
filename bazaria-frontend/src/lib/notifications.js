import api from '@/lib/api'

export const notificationsApi = {
  async unreadCount() {
    const { data } = await api.get('/notifications/unread-count')
    return typeof data === 'number' ? data : (Number(data?.count) || 0)
  },

  async list({ page = 1, perPage = 20, unread = false } = {}) {
    const { data } = await api.get('/notifications', {
      params: { page, per_page: perPage, unread: unread ? 1 : 0 },
    })
    return data
  },

  async markRead(id) {
    return api.post(`/notifications/${id}/mark-read`)
  },

  async markAllRead() {
    return api.post('/notifications/mark-all-read')
  },
}

export default notificationsApi
