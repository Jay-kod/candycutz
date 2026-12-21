import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { ref } from 'vue';
import adminRoutes from '@/portals/admin/routes';
import superAdminRoutes from '@/portals/superadmin/routes';
import AdminLayout from '@/portals/admin/layouts/AdminLayout.vue';
import DashboardPage from '../DashboardPage.vue';
import UsersPage from '../UsersPage.vue';

const {
  mockRoutePath,
  superadminApiMock,
  confirmMock,
  toastSuccessMock,
  toastErrorMock,
} = vi.hoisted(() => ({
  mockRoutePath: { value: '/superadmin/services' },
  superadminApiMock: {
    dashboard: vi.fn(),
    operationsDashboard: vi.fn(),
    securityStatus: vi.fn(),
    users: vi.fn(),
    createUser: vi.fn(),
    updateUser: vi.fn(),
    activateUser: vi.fn(),
    deactivateUser: vi.fn(),
    resetPassword: vi.fn(),
    deleteUser: vi.fn(),
  },
  confirmMock: vi.fn().mockResolvedValue(true),
  toastSuccessMock: vi.fn(),
  toastErrorMock: vi.fn(),
}));

vi.mock('vue-router', () => ({
  useRoute: () => ({ path: mockRoutePath.value, params: {}, query: {} }),
  useRouter: () => ({ push: vi.fn(), replace: vi.fn() }),
  RouterLink: {
    template: '<a :href="to"><slot /></a>',
    props: ['to'],
  },
}));

vi.mock('@/core/security/useAdminIdleGuard', () => ({
  useAdminIdleGuard: vi.fn(),
}));

vi.mock('@/core/layouts/DashboardLayout.vue', () => ({
  default: {
    name: 'DashboardLayout',
    props: ['portalName', 'homeRoute', 'profileRoute', 'navItems', 'theme'],
    template: '<div class="dashboard-layout-stub" :data-portal="portalName" :data-theme="theme" :data-nav-count="navItems.length"><slot /></div>',
  },
}));

vi.mock('@/shared/api/old_superadminApi', () => ({
  superadminApi: superadminApiMock,
}));

vi.mock('@/core/composables/useTheme', () => ({
  useTheme: () => ({ isDark: ref(true) }),
}));

vi.mock('@/core/composables/useConfirm', () => ({
  useConfirm: () => ({ confirm: confirmMock }),
}));

vi.mock('@/core/composables/useToast', () => ({
  useToast: () => ({
    success: toastSuccessMock,
    error: toastErrorMock,
    info: vi.fn(),
    warning: vi.fn(),
  }),
}));

vi.mock('@/modules/auth/store/auth.store', () => ({
  useAuthStore: () => ({
    user: { id: 1, name: 'Root SuperAdmin', role: 'super_admin' },
  }),
}));

vi.mock('@/core/utils/url', () => ({
  getStorageUrl: (v) => v,
}));

describe('Super Admin Full Control & Admin Parity', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    mockRoutePath.value = '/superadmin/services';
  });

  it('gives /superadmin/* 100% route parity with every /admin/* route including all CMS children', () => {
    const saPaths = new Set(superAdminRoutes.map((r) => r.path));
    const saWebsites = superAdminRoutes.find((r) => r.path === '/superadmin/websites');
    const adminWebsites = adminRoutes.find((r) => r.path === '/admin/websites');

    expect(saWebsites).toBeTruthy();
    const saChildPaths = new Set((saWebsites.children || []).map((c) => c.path));
    for (const child of adminWebsites.children || []) {
      expect(saChildPaths.has(child.path), `Missing /superadmin/websites/${child.path}`).toBe(true);
    }

    for (const route of adminRoutes) {
      if (route.path === '/admin/profile' || route.path === '/admin/email') continue;
      const expectedPath = route.path.replace(/^\/admin/, '/superadmin');
      expect(saPaths.has(expectedPath), `Missing Super Admin parity route: ${expectedPath}`).toBe(true);
      const matched = superAdminRoutes.find((r) => r.path === expectedPath);
      if (matched.meta) {
        expect(matched.meta.roles).toEqual(['super_admin']);
      }
    }
  });

  it('keeps shared AdminLayout pages inside the Super Admin portal shell when visited under /superadmin/*', () => {
    mockRoutePath.value = '/superadmin/services';
    const saWrapper = mount(AdminLayout);
    const saLayout = saWrapper.find('.dashboard-layout-stub');
    expect(saLayout.attributes('data-portal')).toBe('Super Admin');
    expect(saLayout.attributes('data-theme')).toBe('superadmin');
    expect(Number(saLayout.attributes('data-nav-count'))).toBeGreaterThanOrEqual(45);

    mockRoutePath.value = '/admin/services';
    const adminWrapper = mount(AdminLayout);
    const adminLayout = adminWrapper.find('.dashboard-layout-stub');
    expect(adminLayout.attributes('data-portal')).toBe('Admin');
    expect(adminLayout.attributes('data-theme')).toBe('admin');
  });

  it('renders both Super Admin governance telemetry and Admin salon operations on SuperAdmin DashboardPage', async () => {
    superadminApiMock.dashboard.mockResolvedValueOnce({
      data: {
        data: {
          stats: { total_users: 120, active_users: 115, total_admins: 3, barbers: 8, customers: 109 },
          subsystems: {
            database: { status: 'operational', latency_ms: 1.5 },
            paystack: { state: 'closed', failures_count: 0 },
            resend: { state: 'closed', failures_count: 0 },
            sweeper: { status: 'optimal', last_run: '2026-12-18T10:00:00Z', cancelled_count: 0 },
            security: { status: 'operational', probes_blocked: 9 },
            incidents: { status: 'optimal', unresolved_count: 0, failed_jobs_count: 0 },
          },
          recent_logs: [],
        },
      },
    });
    superadminApiMock.operationsDashboard.mockResolvedValueOnce({
      data: {
        data: {
          stats: { pending_appointments: 2, today_revenue: 15000 },
          revenue: {},
          revenue_trend: [],
          thirty_day_trend: [],
          monthly_revenue_trend: [],
          booking_trend: [],
          status_breakdown: [],
          recent_appointments: [],
          top_services: [],
          top_barbers: [],
          hourly_distribution: {},
        },
      },
    });
    superadminApiMock.securityStatus.mockResolvedValueOnce({
      data: {
        data: {
          audit_chain: { valid: true, checked: 42 },
          active_sessions: 3,
          admin_token_hours: 4,
          admin_login_2fa_enabled: true,
          step_up_enforced: true,
          step_up_active: false,
        },
      },
    });

    const wrapper = mount(DashboardPage, {
      global: {
        stubs: {
          SuperAdminCommandBanner: { template: '<div class="sa-banner" />' },
          SuperAdminSubsystemStrip: { template: '<div class="sa-subsystems" />' },
          SuperAdminRoleDistribution: { template: '<div class="sa-roles" />' },
          SuperAdminAuditTable: { template: '<div class="sa-audit" />' },
          UrgentActionBanner: { template: '<div class="ops-urgent" />' },
          DashboardPrecisionKpis: { template: '<div class="ops-kpis" />' },
          DashboardPrecisionRevenueCharts: { template: '<div class="ops-charts" />' },
          DashboardPrecisionFunnelAndStatus: { template: '<div class="ops-funnel" />' },
          DashboardRecentBookingsTable: { template: '<div class="ops-bookings" />' },
          DashboardPrecisionBottomCards: { template: '<div class="ops-bottom" />' },
        },
      },
    });

    await flushPromises();

    expect(wrapper.text()).toContain('Security Posture');
    expect(wrapper.text()).toContain('Verified');
    expect(wrapper.text()).toContain('Enforced');
    expect(wrapper.text()).toContain('Full System Control Hub');
    expect(wrapper.find('.ops-urgent').exists()).toBe(true);
    expect(wrapper.find('.ops-kpis').exists()).toBe(true);
    expect(wrapper.find('.ops-charts').exists()).toBe(true);
    expect(wrapper.find('.ops-funnel').exists()).toBe(true);
    expect(wrapper.find('.ops-bookings').exists()).toBe(true);
    expect(wrapper.find('.ops-bottom').exists()).toBe(true);
  });

  it('executes real create, edit/role change, reset password, and delete API calls on UsersPage', async () => {
    const sampleUsers = [
      { id: 1, name: 'Root SuperAdmin', email: 'root@candycutz.com', role: 'super_admin', is_active: true },
      { id: 2, name: 'Alex Barber', email: 'alex@candycutz.com', role: 'barber', is_active: true },
    ];
    superadminApiMock.users.mockResolvedValue({ data: { data: sampleUsers } });
    superadminApiMock.createUser.mockResolvedValue({ data: { success: true } });
    superadminApiMock.updateUser.mockResolvedValue({ data: { success: true } });
    superadminApiMock.resetPassword.mockResolvedValue({ data: { success: true } });
    superadminApiMock.deleteUser.mockResolvedValue({ data: { success: true } });

    const wrapper = mount(UsersPage);
    await flushPromises();

    // Create user
    await wrapper.get('[data-testid="create-user-btn"]').trigger('click');
    await wrapper.get('#sa-user-name').setValue('New Admin');
    await wrapper.get('#sa-user-email').setValue('newadmin@candycutz.com');
    await wrapper.get('#sa-user-role').setValue('admin');
    await wrapper.get('#sa-user-password').setValue('StrongPass123!');
    await wrapper.get('[data-testid="submit-user-modal"]').trigger('submit');
    await flushPromises();

    expect(superadminApiMock.createUser).toHaveBeenCalledWith({
      name: 'New Admin',
      email: 'newadmin@candycutz.com',
      phone: null,
      role: 'admin',
      password: 'StrongPass123!',
    });

    // Edit user & change role
    await wrapper.get('[data-testid="edit-user-2"]').trigger('click');
    await wrapper.get('#sa-user-role').setValue('admin');
    await wrapper.get('[data-testid="submit-user-modal"]').trigger('submit');
    await flushPromises();

    expect(superadminApiMock.updateUser).toHaveBeenCalledWith(2, {
      name: 'Alex Barber',
      email: 'alex@candycutz.com',
      phone: null,
      role: 'admin',
    });

    // Reset password
    await wrapper.get('[data-testid="reset-password-2"]').trigger('click');
    await wrapper.get('#sa-reset-password').setValue('NewPass789!');
    await wrapper.get('#sa-reset-confirm').setValue('NewPass789!');
    await wrapper.get('[data-testid="submit-password-modal"]').trigger('submit');
    await flushPromises();

    expect(superadminApiMock.resetPassword).toHaveBeenCalledWith(2, 'NewPass789!', 'NewPass789!');

    // Delete user via ConfirmModal
    await wrapper.get('[data-testid="delete-user-2"]').trigger('click');
    await flushPromises();

    expect(confirmMock).toHaveBeenCalled();
    expect(superadminApiMock.deleteUser).toHaveBeenCalledWith(2);
    expect(wrapper.get('[data-testid="delete-user-1"]').attributes('disabled')).toBeDefined();
  });

  it('falls back to user initials on UsersPage when an avatar image fails to load', async () => {
    superadminApiMock.users.mockResolvedValue({
      data: {
        data: [
          {
            id: 77,
            name: 'Ogagua Rukayat',
            email: 'ogagua@candycutz.com',
            role: 'customer',
            is_active: true,
            avatar: 'https://example.com/missing-avatar.webp',
            avatar_url: 'https://example.com/missing-avatar.webp',
          },
        ],
      },
    });

    const wrapper = mount(UsersPage);
    await flushPromises();

    const img = wrapper.find('img[alt="Ogagua Rukayat"]');
    expect(img.exists()).toBe(true);

    await img.trigger('error');
    await flushPromises();

    expect(wrapper.find('img[alt="Ogagua Rukayat"]').exists()).toBe(false);
    expect(wrapper.text()).toContain('OR');
  });
});
