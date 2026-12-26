import client from '@/shared/api/client';

export const superadminApi = {
  dashboard: () => client.get('/super-admin/dashboard'),
  operationsDashboard: () => client.get('/admin/dashboard'),
  securityStatus: () => client.get('/admin/security/status'),
  users: (params = {}) => client.get('/super-admin/users', { params }),
  createUser: (data) => client.post('/super-admin/users', data),
  updateUser: (id, data) => client.patch(`/super-admin/users/${id}`, data),
  activateUser: (id) => client.patch(`/super-admin/users/${id}/activate`),
  deactivateUser: (id) => client.patch(`/super-admin/users/${id}/deactivate`),
  resetPassword: (id, password, password_confirmation) =>
    client.post(`/super-admin/users/${id}/reset-password`, { password, password_confirmation }),
  deleteUser: (id) => client.delete(`/super-admin/users/${id}`),
  settings: () => client.get('/super-admin/settings'),
  updateSettings: (data) => client.post('/super-admin/settings', data),
  auditLogs: (params = {}) => client.get('/super-admin/audit-logs', { params }),
  operations: (params = {}) => client.get('/super-admin/operations', { params }),
  remediateOperation: (payload) => client.post('/super-admin/operations/remediate', payload),
  railwayOverview: (params = {}) => client.get('/super-admin/railway/overview', { params }),
  railwayDeploymentLogs: (deploymentId, params = {}) =>
    client.get(`/super-admin/railway/deployments/${deploymentId}/logs`, { params }),
  railwayTestConnection: () => client.post('/super-admin/railway/test-connection'),
  saveRailwaySettings: (data) => client.post('/super-admin/railway/settings', data),
};
