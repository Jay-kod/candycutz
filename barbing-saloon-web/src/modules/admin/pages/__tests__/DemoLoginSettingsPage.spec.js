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
          demo_login_admin_enabled: 'true',
          demo_login_super_admin_enabled: 'true',
        },
      },
    });
    mockPost.mockResolvedValue({ data: { success: true } });
  });

  it('loads independent admin and super_admin settings and saves each change immediately', async () => {
    const wrapper = mount(DemoLoginSettingsPage, { global: { stubs } });
    await flushPromises();

    const adminToggle = wrapper.find('[data-testid="admin-demo-login-toggle"]');
    const superAdminToggle = wrapper.find('[data-testid="super-admin-demo-login-toggle"]');
    expect(adminToggle.attributes('aria-checked')).toBe('true');
    expect(superAdminToggle.attributes('aria-checked')).toBe('true');

    await adminToggle.trigger('click');
    await flushPromises();
    expect(adminToggle.attributes('aria-checked')).toBe('false');
    expect(superAdminToggle.attributes('aria-checked')).toBe('true');

    expect(mockPost).toHaveBeenCalledWith('/admin/settings', {
      settings: {
        demo_login_admin_enabled: 'false',
        demo_login_super_admin_enabled: 'true',
      },
    });
    expect(mockInvalidate).toHaveBeenCalledTimes(1);
    expect(mockSuccess).toHaveBeenCalled();
  });

  it('reverts the switch if saving its change fails', async () => {
    mockPost.mockRejectedValue(new Error('Save failed'));

    const wrapper = mount(DemoLoginSettingsPage, { global: { stubs } });
    await flushPromises();

    const adminToggle = wrapper.find('[data-testid="admin-demo-login-toggle"]');
    await adminToggle.trigger('click');
    await flushPromises();

    expect(adminToggle.attributes('aria-checked')).toBe('true');
    expect(mockError).toHaveBeenCalledWith('Failed to save admin Demo Login setting');
  });

  it('uses the legacy setting only when a role-specific setting is missing', async () => {
    mockGet.mockResolvedValue({
      data: {
        data: {
          demo_login_enabled: 'false',
          demo_login_admin_enabled: 'true',
        },
      },
    });

    const wrapper = mount(DemoLoginSettingsPage, { global: { stubs } });
    await flushPromises();

    expect(wrapper.find('[data-testid="admin-demo-login-toggle"]').attributes('aria-checked')).toBe('true');
    expect(wrapper.find('[data-testid="super-admin-demo-login-toggle"]').attributes('aria-checked')).toBe('false');
  });
});
