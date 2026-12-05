import client from '@/shared/api/client';

export const authApi = {
  login: (credentials) => client.post('/auth/login', credentials),
  register: (data) => client.post('/auth/register', data),
  logout: (token = null) =>
    client.post(
      '/auth/logout',
      {},
      {
        ...(token ? { headers: { Authorization: `Bearer ${token}` } } : {}),
        __skipConnectionTracking: true,
      }
    ),
  me: () => client.get('/auth/me'),
  socialLogin: (data) => client.post('/auth/social-login', data),
  forgotPassword: (email) => client.post('/auth/forgot-password', { email }),
  resetPassword: (data) => client.post('/auth/reset-password', data),
  consentStatus: () => client.get('/account/consents/status'),
  acceptConsent: (data) => client.post('/account/consents/accept', data),
};
