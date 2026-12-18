import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { defineComponent, ref } from 'vue';
import { createPinia, setActivePinia } from 'pinia';
import LoginPage from '../LoginPage.vue';
import BarberLoginPage from '../BarberLoginPage.vue';
import AdminLoginPage from '../AdminLoginPage.vue';
import { useAuthStore } from '../../store/auth.store';
import { useSocialAuth } from '../../composables/useSocialAuth';

const {
  loginMock,
  socialLoginMock,
  demoLoginMock,
  verifyLogin2faMock,
  logoutMock,
  routerPushMock,
  routerReplaceMock,
  toastErrorMock,
  settingsGetMock,
  apiPostMock,
  mockRoutePath,
  mockUserRef,
} = vi.hoisted(() => ({
  loginMock: vi.fn(),
  socialLoginMock: vi.fn(),
  demoLoginMock: vi.fn(),
  verifyLogin2faMock: vi.fn(),
  logoutMock: vi.fn(),
  routerPushMock: vi.fn(),
  routerReplaceMock: vi.fn(),
  toastErrorMock: vi.fn(),
  settingsGetMock: vi.fn(),
  apiPostMock: vi.fn(),
  mockRoutePath: { value: '/customer/login' },
  mockUserRef: { value: null },
}));

vi.mock('@/shared/composables/useBrandIdentity', () => ({
  useBrandIdentity: () => ({
    brandName: ref('CandyCutz'),
    brandNameFirst: ref('Candy'),
    brandNameSecond: ref('Cutz'),
    brandNameSeparator: ref(''),
    brandGoldPart: ref('second'),
  }),
}));

vi.mock('vue-router', () => ({
  useRouter: () => ({
    push: routerPushMock,
    replace: routerReplaceMock,
  }),
  useRoute: () => ({
    query: {},
    path: mockRoutePath.value,
  }),
  RouterLink: {
    template: '<a><slot /></a>',
  },
}));

vi.mock('@/core/composables/useToast', () => ({
  useToast: () => ({
    error: toastErrorMock,
    success: vi.fn(),
    info: vi.fn(),
    warning: vi.fn(),
  }),
}));

vi.mock('@/shared/api/client', () => ({
  default: {
    get: vi.fn().mockResolvedValue({ data: { data: { demo_login_enabled: 'false' } } }),
  },
}));

vi.mock('@/shared/api/old_publicApi', () => ({
  publicApi: {
    settings: (...args) => settingsGetMock(...args),
  },
}));

vi.mock('@/shared/api/old_authApi', () => ({
  authApi: {
    login: (...args) => apiPostMock('login', ...args),
    demoLogin: (...args) => apiPostMock('demoLogin', ...args),
    verifyLogin2fa: (...args) => apiPostMock('verifyLogin2fa', ...args),
    socialLogin: (...args) => apiPostMock('socialLogin', ...args),
    logout: vi.fn().mockResolvedValue({}),
  },
}));

vi.mock('../../composables/useAuth', () => ({
  useAuth: () => ({
    auth: {
      isAuthenticated: false,
      isCustomer: false,
      isEmailVerified: false,
      demoLogin: demoLoginMock,
      verifyLogin2fa: verifyLogin2faMock,
      get user() {
        return mockUserRef.value;
      },
      logout: logoutMock,
    },
    login: loginMock,
    socialLogin: socialLoginMock,
    redirectAfterLogin: vi.fn(() => '/customer/dashboard'),
    setIntendedRoute: vi.fn(),
    user: mockUserRef,
    logout: logoutMock,
  }),
}));

function makePortalForbiddenRejection() {
  return Object.assign(new Error('You do not have access to log in here.'), {
    code: 'AUTH_PORTAL_FORBIDDEN',
    status: 403,
  });
}

describe('Portal Login Isolation', () => {
  const stubs = { SocialAuthButtons: true, BrandWordmark: true, RouterLink: true };

  beforeEach(() => {
    vi.clearAllMocks();
    setActivePinia(createPinia());
    mockUserRef.value = null;
    mockRoutePath.value = '/customer/login';
    settingsGetMock.mockResolvedValue({
      data: {
        data: {
          google_auth_enabled: 'true',
          google_client_id: '123456-test.apps.googleusercontent.com',
        },
      },
    });
  });

  afterEach(() => {
    delete window.google;
  });

  it('sends portal="customer" from LoginPage, alerts user, and redirects home on AUTH_PORTAL_FORBIDDEN', async () => {
    loginMock.mockRejectedValueOnce(makePortalForbiddenRejection());
    const wrapper = mount(LoginPage, { global: { stubs } });

    await wrapper.find('#email').setValue('admin@candycutz.com');
    await wrapper.find('#password').setValue('admin123');
    await wrapper.find('form').trigger('submit');
    await flushPromises();

    expect(loginMock).toHaveBeenCalledWith({
      email: 'admin@candycutz.com',
      password: 'admin123',
      portal: 'customer',
    });
    expect(toastErrorMock).toHaveBeenCalledWith(
      expect.objectContaining({
        message: 'You do not have access to log in here.',
      })
    );
    expect(routerReplaceMock).toHaveBeenCalledWith('/');
  });

  it('sends portal="barber" from BarberLoginPage, alerts user, and redirects home on AUTH_PORTAL_FORBIDDEN', async () => {
    mockRoutePath.value = '/barber/login';
    loginMock.mockRejectedValueOnce(makePortalForbiddenRejection());
    const wrapper = mount(BarberLoginPage, { global: { stubs } });

    await wrapper.find('#email').setValue('customer@candycutz.com');
    await wrapper.find('#password').setValue('customer123');
    await wrapper.find('form').trigger('submit');
    await flushPromises();

    expect(loginMock).toHaveBeenCalledWith({
      email: 'customer@candycutz.com',
      password: 'customer123',
      portal: 'barber',
    });
    expect(toastErrorMock).toHaveBeenCalledWith(
      expect.objectContaining({
        message: 'You do not have access to log in here.',
      })
    );
    expect(routerReplaceMock).toHaveBeenCalledWith('/');
  });

  it('sends portal="admin" on /admin/login and portal="super_admin" on /superadmin/login and redirects home when rejected', async () => {
    mockRoutePath.value = '/admin/login';
    loginMock.mockRejectedValueOnce(makePortalForbiddenRejection());
    const adminWrapper = mount(AdminLoginPage, { global: { stubs } });

    await adminWrapper.find('#email').setValue('obo@barber.com');
    await adminWrapper.find('#password').setValue('barber123');
    await adminWrapper.find('form').trigger('submit');
    await flushPromises();

    expect(loginMock).toHaveBeenCalledWith({
      email: 'obo@barber.com',
      password: 'barber123',
      portal: 'admin',
    });
    expect(toastErrorMock).toHaveBeenCalledWith(
      expect.objectContaining({
        message: 'You do not have access to log in here.',
      })
    );
    expect(routerReplaceMock).toHaveBeenCalledWith('/');

    vi.clearAllMocks();
    mockRoutePath.value = '/superadmin/login';
    loginMock.mockRejectedValueOnce(makePortalForbiddenRejection());
    const superAdminWrapper = mount(AdminLoginPage, { global: { stubs } });

    await superAdminWrapper.find('#email').setValue('admin@candycutz.com');
    await superAdminWrapper.find('#password').setValue('admin123');
    await superAdminWrapper.find('form').trigger('submit');
    await flushPromises();

    expect(loginMock).toHaveBeenCalledWith({
      email: 'admin@candycutz.com',
      password: 'admin123',
      portal: 'super_admin',
    });
    expect(routerReplaceMock).toHaveBeenCalledWith('/');
  });

  it('forwards portal in useSocialAuth and redirects to home on AUTH_PORTAL_FORBIDDEN', async () => {
    socialLoginMock.mockRejectedValueOnce(makePortalForbiddenRejection());
    window.google = {
      accounts: {
        oauth2: {
          initTokenClient: vi.fn((config) => ({
            requestAccessToken: () => config.callback({ access_token: 'ya29.google-token' }),
          })),
        },
      },
    };

    let exposed;
    const Wrapper = defineComponent({
      setup() {
        exposed = useSocialAuth({ portal: 'barber' });
        return () => null;
      },
    });
    const wrapper = mount(Wrapper);
    await flushPromises();

    await exposed.googleSignIn();
    await flushPromises();

    expect(socialLoginMock).toHaveBeenCalledWith({
      provider: 'google',
      access_token: 'ya29.google-token',
      user_data: {},
      portal: 'barber',
    });
    expect(toastErrorMock).toHaveBeenCalledWith(
      expect.objectContaining({
        message: 'You do not have access to log in here.',
      })
    );
    expect(routerReplaceMock).toHaveBeenCalledWith('/');
    wrapper.unmount();
  });

  it('enforces portal role matching as defense-in-depth inside authStore', async () => {
    const store = useAuthStore();
    apiPostMock.mockResolvedValueOnce({
      data: {
        data: {
          token: 'leaked-token',
          user: { id: 1, name: 'Admin', email: 'admin@candycutz.com', role: 'admin' },
        },
      },
    });

    await expect(
      store.login({ email: 'admin@candycutz.com', password: 'secret', portal: 'customer' })
    ).rejects.toMatchObject({
      code: 'AUTH_PORTAL_FORBIDDEN',
      message: 'You do not have access to log in here.',
    });

    expect(store.isAuthenticated).toBe(false);
    expect(store.token).toBeNull();
    expect(store.user).toBeNull();
  });
});
