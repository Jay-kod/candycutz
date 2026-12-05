import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import DemoLoginSettingsPage from '../DemoLoginSettingsPage.vue';

const { mockGet, mockPost, mockSuccess, mockError, mockInvalidate } = vi.hoisted(() => ({
  mockGet: vi.fn(),
  mockPost: vi.fn(),
  mockSuccess: vi.fn(),
  mockError: vi.fn(),
  mockInvalidate: vi.fn(),
}));

vi.mock('@/shared/api/client', () => ({
  default: {
    get: mockGet,
    post: mockPost,
  },
}));

vi.mock('@/core/composables/useToast', () => ({
  useToast: () => ({
    success: mockSuccess,
    error: mockError,
  }),
}));

vi.mock('@/core/stores/publicContent.store', () => ({
  usePublicContentStore: () => ({
    invalidateSettings: mockInvalidate,
  }),
}));

describe('DemoLoginSettingsPage.vue', () => {
  const stubs = {
    AdminLayout: { template: '<div><slot /></div>' },
  };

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
    mockPost.mockResolvedValue({ data: { success: true } });
  });

  it('loads independent role settings and saves each change immediately', async () => {
    const wrapper = mount(DemoLoginSettingsPage, { global: { stubs } });
    await flushPromises();

    const customerToggle = wrapper.find('[data-testid="customer-demo-login-toggle"]');
    const barberToggle = wrapper.find('[data-testid="barber-demo-login-toggle"]');
    expect(customerToggle.attributes('aria-checked')).toBe('true');
    expect(barberToggle.attributes('aria-checked')).toBe('true');

    await customerToggle.trigger('click');
    await flushPromises();
    expect(customerToggle.attributes('aria-checked')).toBe('false');
    expect(barberToggle.attributes('aria-checked')).toBe('true');

    expect(mockPost).toHaveBeenCalledWith('/admin/settings', {
      settings: {
        demo_login_customer_enabled: 'false',
        demo_login_barber_enabled: 'true',
      },
    });
    expect(mockInvalidate).toHaveBeenCalledTimes(1);
    expect(mockSuccess).toHaveBeenCalled();
  });

  it('reverts the switch if saving its change fails', async () => {
    mockPost.mockRejectedValue(new Error('Save failed'));

    const wrapper = mount(DemoLoginSettingsPage, { global: { stubs } });
    await flushPromises();

    const customerToggle = wrapper.find('[data-testid="customer-demo-login-toggle"]');
    await customerToggle.trigger('click');
    await flushPromises();

    expect(customerToggle.attributes('aria-checked')).toBe('true');
    expect(mockError).toHaveBeenCalledWith('Failed to save customer Demo Login setting');
  });

  it('uses the legacy setting only when a role-specific setting is missing', async () => {
    mockGet.mockResolvedValue({
      data: {
        data: {
          demo_login_enabled: 'false',
          demo_login_customer_enabled: 'true',
        },
      },
    });

    const wrapper = mount(DemoLoginSettingsPage, { global: { stubs } });
    await flushPromises();

    expect(wrapper.find('[data-testid="customer-demo-login-toggle"]').attributes('aria-checked')).toBe('true');
    expect(wrapper.find('[data-testid="barber-demo-login-toggle"]').attributes('aria-checked')).toBe('false');
  });
});
