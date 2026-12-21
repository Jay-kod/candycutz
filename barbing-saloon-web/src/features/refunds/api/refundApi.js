import api from '@/shared/api/client'

const unwrap = (response) => response?.data?.data ?? response?.data

export const refundApi = {
  // Admin endpoints
  async listAdminRefunds(params = {}) {
    const res = await api.get('/admin/refunds', { params })
    return unwrap(res)
  },

  async getAdminPolicy() {
    const res = await api.get('/admin/refunds/policy')
    return unwrap(res)
  },

  async updateAdminPolicy(payload) {
    const res = await api.post('/admin/refunds/policy', payload)
    return unwrap(res)
  },

  async decideRefund(id, payload) {
    const res = await api.post(`/admin/refunds/${id}/decide`, payload)
    return unwrap(res)
  },

  async completeManualRefund(id, payload = {}) {
    const res = await api.post(`/admin/refunds/${id}/complete-manual`, payload)
    return unwrap(res)
  },

  async getPaystackRefundStatus(params = {}) {
    const res = await api.get('/admin/refunds/paystack-status', { params })
    return unwrap(res)
  },

  async syncPaystackRefund(id) {
    const res = await api.post(`/admin/refunds/${id}/sync-paystack`)
    return res.data
  },

  async syncAllPaystackRefunds() {
    const res = await api.post('/admin/refunds/sync-paystack')
    return res.data
  },

  async retryPaystackRefund(id) {
    const res = await api.post(`/admin/refunds/${id}/retry-paystack`)
    return res.data
  },

  // Customer endpoints
  async getRefundEligibility(appointmentId, params = {}) {
    const res = await api.get(`/appointments/${appointmentId}/refund-eligibility`, { params })
    return unwrap(res)
  },

  async listMyRefunds(params = {}) {
    const res = await api.get('/customer/refunds', { params })
    return unwrap(res)
  },

  async submitRefundRequest(formData) {
    const isMultipart = typeof FormData !== 'undefined' && formData instanceof FormData
    const res = await api.post(
      '/refunds',
      formData,
      isMultipart ? { headers: { 'Content-Type': 'multipart/form-data' } } : undefined
    )
    return unwrap(res)
  },

  async cancelAppointmentWithRefund(appointmentId, payload) {
    const isMultipart = typeof FormData !== 'undefined' && payload instanceof FormData
    const res = await api.patch(
      `/appointments/${appointmentId}/cancel`,
      payload,
      isMultipart ? { headers: { 'Content-Type': 'multipart/form-data' } } : undefined
    )
    return unwrap(res)
  },

  async fetchEvidenceBlob(id) {
    const res = await api.get(`/refunds/${id}/evidence`, { responseType: 'blob' })
    return res.data
  },

  async updatePayoutDetails(id, payload) {
    const res = await api.patch(`/customer/refunds/${id}/payout-details`, payload)
    return unwrap(res)
  },

  // Public refund policy
  async getPublicPolicy() {
    const res = await api.get('/refund-policy')
    return unwrap(res)
  },

  // Barber endpoints
  async listBarberRefunds(params = {}) {
    const res = await api.get('/barber/refunds', { params })
    return unwrap(res)
  },

  async respondAsBarber(id, payload) {
    const res = await api.post(`/barber/refunds/${id}/respond`, payload)
    return unwrap(res)
  },
}
