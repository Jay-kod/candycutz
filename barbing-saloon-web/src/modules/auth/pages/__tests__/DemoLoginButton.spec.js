import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { ref } from 'vue';
import LoginPage from '../LoginPage.vue';
import BarberLoginPage from '../BarberLoginPage.vue';
import AdminLoginPage from '../AdminLoginPage.vue';

const { loginMock, mockGet, mockRoutePath } = vi.hoisted(() => ({
  loginMock: vi.fn(),
  mockGet: vi.fn(),
  mockRoutePath: { value: '/admin/login' },
}));

vi.mock('@/shared/api/client', () => ({
  default: {
    get: mockGet,
  },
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
  useRouter: () => ({ push: vi.fn() }),
  useRoute: () => ({ query: {}, path: mockRoutePath.value }),
  RouterLink: { template: '<a><slot /></a>' },
}));

vi.mock('../../composables/useAuth', () => ({
  useAuth: () => ({
    login: loginMock,
    redirectAfterLogin: vi.fn(() => '/admin/dashboard'),
    user: ref(null),
    logout: vi.fn(),
  }),
}));

vi.mock('../../composables/useSocialAuth', () => ({
  useSocialAuth: () => ({
    googleSignIn: vi.fn(),
    socialBusy: ref(false),
    socialError: ref(''),
  }),
}));

describe('Demo Login button visibility across portals', () => {
  const stubs = { SocialAuthButtons: true, BrandWordmark: true, RouterLink: true };

  beforeEach(() => {
    vi.clearAllMocks();
    mockRoutePath.value = '/admin/login';
    mockGet.mockResolvedValue({ data: { data: { demo_login_enabled: 'true' } } });
  });

  it('does not render Demo Login on Customer or Barber login pages', async () => {
    mockRoutePath.value = '/customer/login';
    const customerWrapper = mount(LoginPage, { global: { stubs } });
    await flushPromises();
    expect(customerWrapper.find('[data-testid="demo-login-btn"]').exists()).toBe(false);

    mockRoutePath.value = '/barber/login';
    const barberWrapper = mount(BarberLoginPage, { global: { stubs } });
    await flushPromises();
    expect(barberWrapper.find('[data-testid="demo-login-btn"]').exists()).toBe(false);
  });

  it('populates Admin and Super Admin demo identifiers on click without exposing plaintext passwords or auto-submitting', async () => {
    const cases = [
      { path: '/admin/login', expectedEmail: 'webadmin@candycutz.com', expectedPass: '••••••••••••' },
      { path: '/superadmin/login', expectedEmail: 'superadmin@candycutz.com', expectedPass: '••••••••••••' },
    ];

    for (const item of cases) {
      mockRoutePath.value = item.path;
      const wrapper = mount(AdminLoginPage, { global: { stubs } });
      await flushPromises();

      const btn = wrapper.find('[data-testid="demo-login-btn"]');
      expect(btn.exists()).toBe(true);
      expect(btn.text()).toContain('Demo Login');

      await btn.trigger('click');

      expect(wrapper.find('#email').element.value).toBe(item.expectedEmail);
      expect(wrapper.find('#password').element.value).toBe(item.expectedPass);
      expect(loginMock).not.toHaveBeenCalled();
    }
  });

  it('hides the Demo Login button on Admin and Super Admin when demo_login_enabled is false', async () => {
    mockGet.mockResolvedValue({ data: { data: { demo_login_enabled: 'false' } } });

    for (const path of ['/admin/login', '/superadmin/login']) {
      mockRoutePath.value = path;
      const wrapper = mount(AdminLoginPage, { global: { stubs } });
      await flushPromises();
      expect(wrapper.find('[data-testid="demo-login-btn"]').exists()).toBe(false);
    }
  });
});
