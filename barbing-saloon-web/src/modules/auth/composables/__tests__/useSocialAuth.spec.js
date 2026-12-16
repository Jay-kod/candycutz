import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { mount } from '@vue/test-utils';
import { defineComponent } from 'vue';
import { useSocialAuth } from '../useSocialAuth';

const mockPush = vi.fn();
const mockSocialLogin = vi.fn();
const mockRedirectAfterLogin = vi.fn(() => '/customer/dashboard');
const mockSettings = vi.fn();

vi.mock('vue-router', () => ({
  useRouter: () => ({ push: mockPush }),
}));

vi.mock('../useAuth', () => ({
  useAuth: () => ({
    socialLogin: mockSocialLogin,
    redirectAfterLogin: mockRedirectAfterLogin,
  }),
}));

vi.mock('@/shared/api/old_publicApi', () => ({
  publicApi: {
    settings: (...args) => mockSettings(...args),
  },
}));

function mountComposable() {
  let exposed;
  const Wrapper = defineComponent({
    setup() {
      exposed = useSocialAuth();
      return () => null;
    },
  });
  const wrapper = mount(Wrapper);
  return { wrapper, ...exposed };
}

describe('useSocialAuth composable', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    delete window.google;
    document.querySelectorAll('script[data-candycutz-src]').forEach((el) => el.remove());
  });

  afterEach(() => {
    delete window.google;
  });

  it('uses OAuth2 popup token client when available and submits access_token to socialLogin', async () => {
    mockSettings.mockResolvedValue({
      data: {
        data: {
          google_auth_enabled: 'true',
          google_client_id: '123456-test.apps.googleusercontent.com',
        },
      },
    });
    mockSocialLogin.mockResolvedValue({ token: 'sanctum-token' });

    let capturedConfig = null;
    const requestAccessToken = vi.fn(() => {
      capturedConfig.callback({ access_token: 'ya29.google-access-token' });
    });

    window.google = {
      accounts: {
        oauth2: {
          initTokenClient: vi.fn((config) => {
            capturedConfig = config;
            return { requestAccessToken };
          }),
        },
      },
    };

    const { googleSignIn, socialError, wrapper } = mountComposable();
    await Promise.resolve();
    await Promise.resolve();

    await googleSignIn();
    await Promise.resolve();
    await Promise.resolve();

    expect(window.google.accounts.oauth2.initTokenClient).toHaveBeenCalledWith(
      expect.objectContaining({
        client_id: '123456-test.apps.googleusercontent.com',
        scope: expect.stringContaining('user.phonenumbers.read'),
        include_granted_scopes: true,
      })
    );
    expect(requestAccessToken).toHaveBeenCalledWith({ prompt: 'select_account' });
    expect(mockSocialLogin).toHaveBeenCalledWith({
      provider: 'google',
      access_token: 'ya29.google-access-token',
      user_data: {},
    });
    expect(mockPush).toHaveBeenCalledWith('/customer/dashboard');
    expect(socialError.value).toBe('');
    wrapper.unmount();
  });

  it('forwards Register form fallback user_data and routes new accounts without phone to profile completion', async () => {
    mockSettings.mockResolvedValue({
      data: {
        data: {
          google_auth_enabled: 'true',
          google_request_extended_profile: 'true',
          google_client_id: '123456-test.apps.googleusercontent.com',
        },
      },
    });
    mockSocialLogin.mockResolvedValue({
      token: 'sanctum-token',
      is_new_user: true,
      needs_phone: true,
    });

    window.google = {
      accounts: {
        oauth2: {
          initTokenClient: vi.fn((config) => ({
            requestAccessToken: () => config.callback({ access_token: 'ya29.token' }),
          })),
        },
      },
    };

    const { googleSignIn, wrapper } = mountComposable();
    await Promise.resolve();
    await Promise.resolve();

    await googleSignIn({ name: 'Ada Barber', phone: '+2348012345678' });
    await Promise.resolve();
    await Promise.resolve();

    expect(mockSocialLogin).toHaveBeenCalledWith({
      provider: 'google',
      access_token: 'ya29.token',
      user_data: { name: 'Ada Barber', phone: '+2348012345678' },
    });
    expect(mockPush).toHaveBeenCalledWith({
      path: '/customer/dashboard/profile',
      query: { complete: 'phone' },
    });
    wrapper.unmount();
  });

  it('extracts structured API error messages cleanly instead of rendering [object Object]', async () => {
    mockSettings.mockResolvedValue({
      data: {
        data: {
          google_auth_enabled: 'true',
          google_client_id: '123456-test.apps.googleusercontent.com',
        },
      },
    });
    mockSocialLogin.mockRejectedValue({
      response: {
        data: {
          success: false,
          message: 'Google token audience does not match this application.',
          error: { code: 'SOCIAL_LOGIN_FAILED', message: 'Google token audience does not match this application.' },
        },
      },
    });

    window.google = {
      accounts: {
        oauth2: {
          initTokenClient: vi.fn((config) => ({
            requestAccessToken: () => config.callback({ access_token: 'bad-token' }),
          })),
        },
      },
    };

    const { googleSignIn, socialError, wrapper } = mountComposable();
    await Promise.resolve();
    await Promise.resolve();

    await googleSignIn();
    await Promise.resolve();
    await Promise.resolve();

    expect(socialError.value).toBe('Google token audience does not match this application.');
    wrapper.unmount();
  });

  it('marks googleEnabled false when backend disables Google authentication', async () => {
    mockSettings.mockResolvedValue({
      data: {
        data: {
          google_auth_enabled: 'false',
          google_client_id: '',
        },
      },
    });

    const { googleEnabled, googleConfigured, wrapper } = mountComposable();
    await Promise.resolve();
    await Promise.resolve();

    expect(googleEnabled.value).toBe(false);
    expect(googleConfigured.value).toBe(false);
    wrapper.unmount();
  });
});
