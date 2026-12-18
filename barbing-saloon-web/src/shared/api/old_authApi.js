import client from '@/shared/api/client';

export const authApi = {
  login: (credentials) => client.post('/auth/login', credentials),
  demoLogin: (role, portal = null) => client.post('/auth/demo-login', portal ? { role, portal } : { role }),
  verifyLogin2fa: (data) => client.post('/auth/verify-2fa', data),
  requestStepUpOtp: () => client.post('/auth/step-up/request-otp'),
  verifyStepUp: (data) => client.post('/auth/step-up/verify', data),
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
