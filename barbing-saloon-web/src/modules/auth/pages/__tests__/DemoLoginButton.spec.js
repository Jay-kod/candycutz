import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { ref } from 'vue';
import LoginPage from '../LoginPage.vue';
import BarberLoginPage from '../BarberLoginPage.vue';
import AdminLoginPage from '../AdminLoginPage.vue';

const { loginMock, mockGet, mockRoutePath } = vi.hoisted(() => ({
  loginMock: vi.fn(),
  mockGet: vi.fn(),
  mockRoutePath: { value: '/customer/login' },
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
    redirectAfterLogin: vi.fn(() => '/customer/dashboard'),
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

describe('Role-specific Demo Login buttons', () => {
  const stubs = { SocialAuthButtons: true, BrandWordmark: true, RouterLink: true };

  beforeEach(() => {
    vi.clearAllMocks();
    mockGet.mockResolvedValue({
      data: {
        data: {
          demo_login_enabled: 'true',
          demo_login_customer_enabled: 'true',
          demo_login_barber_enabled: 'true',
        },
      },
    });
  });

  it('fills only customer and barber demo credentials without auto-submitting', async () => {
    const cases = [
      { component: LoginPage, path: '/customer/login', expectedEmail: 'kefas@customer.com', expectedPass: 'customer123' },
      { component: BarberLoginPage, path: '/barber/login', expectedEmail: 'obo@barber.com', expectedPass: 'barber123' },
    ];

    for (const item of cases) {
      mockRoutePath.value = item.path;
      const wrapper = mount(item.component, { global: { stubs } });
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

  it('uses each role-specific visibility setting independently', async () => {
    mockGet.mockResolvedValue({
      data: {
        data: {
          demo_login_enabled: 'true',
          demo_login_customer_enabled: 'false',
          demo_login_barber_enabled: 'true',
        },
      },
    });

    mockRoutePath.value = '/customer/login';
    const customerWrapper = mount(LoginPage, { global: { stubs } });
    await flushPromises();
    expect(customerWrapper.find('[data-testid="demo-login-btn"]').exists()).toBe(false);

    mockRoutePath.value = '/barber/login';
    const barberWrapper = mount(BarberLoginPage, { global: { stubs } });
    await flushPromises();
    expect(barberWrapper.find('[data-testid="demo-login-btn"]').exists()).toBe(true);
  });

  it('falls back to the legacy setting when a role-specific setting is missing', async () => {
    mockGet.mockResolvedValue({ data: { data: { demo_login_enabled: 'false' } } });

    for (const [PageComponent, path] of [
      [LoginPage, '/customer/login'],
      [BarberLoginPage, '/barber/login'],
    ]) {
      mockRoutePath.value = path;
      const wrapper = mount(PageComponent, { global: { stubs } });
      await flushPromises();
      expect(wrapper.find('[data-testid="demo-login-btn"]').exists()).toBe(false);
    }
  });

  it('refreshes visibility when the sign-in tab regains focus', async () => {
    let customerEnabled = true;
    mockGet.mockImplementation(async () => ({
      data: {
        data: {
          demo_login_customer_enabled: customerEnabled ? 'true' : 'false',
        },
      },
    }));

    const wrapper = mount(LoginPage, { global: { stubs } });
    await flushPromises();
    expect(wrapper.find('[data-testid="demo-login-btn"]').exists()).toBe(true);

    customerEnabled = false;
    window.dispatchEvent(new Event('focus'));
    await flushPromises();

    expect(wrapper.find('[data-testid="demo-login-btn"]').exists()).toBe(false);
  });

  it('never exposes demo credentials on Admin or Super Admin sign-in pages', async () => {
    for (const path of ['/admin/login', '/superadmin/login']) {
      mockRoutePath.value = path;
      const wrapper = mount(AdminLoginPage, { global: { stubs } });
      await flushPromises();
      expect(wrapper.find('[data-testid="demo-login-btn"]').exists()).toBe(false);
    }
  });
});
