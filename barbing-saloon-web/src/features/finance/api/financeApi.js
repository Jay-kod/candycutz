import client from '@/shared/api/client';

export const financeApi = {
  getOverview: (params = {}) => client.get('/admin/payments/overview', { params }),
  listPayments: (params = {}) => client.get('/admin/payments', { params }),
  getPayment: (id) => client.get(`/admin/payments/${id}`),
  verifyPayment: (id) => client.post(`/admin/payments/${id}/verify`),
  rejectPayment: (id, reason = '') => client.post(`/admin/payments/${id}/reject`, { reason }),
  reverifyPayment: (id) => client.post(`/admin/payments/${id}/reverify`),
  refundPayment: (id, payload = {}) => client.post(`/admin/payments/${id}/refund`, payload),
  reassignBarber: (id, barberId) => client.post(`/admin/payments/${id}/reassign-barber`, { barber_id: barberId }),
  reconcileGateway: () => client.post('/admin/payments/reconcile-gateway'),
  listWebhooks: (params = {}) => client.get('/admin/webhook-events', { params }),
  replayWebhook: (id) => client.post(`/admin/webhook-events/${id}/replay`),
  listBarbers: () => client.get('/admin/barbers'),
  fetchReceiptBlob: (appointmentId) => client.get(`/payments/appointments/${appointmentId}/receipt`, { responseType: 'blob' }),
};
