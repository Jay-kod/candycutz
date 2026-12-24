import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount } from '@vue/test-utils';
import { setTheme, isDark } from '@/core/composables/useTheme';
import DashboardHeader from '../DashboardHeader.vue';
import CustomerLayout from '@/portals/customer/layouts/CustomerLayout.vue';
import BarberLayout from '@/portals/barber/layouts/BarberLayout.vue';
import AdminLayout from '@/portals/admin/layouts/AdminLayout.vue';

vi.mock('vue-router', () => ({
  useRouter: () => ({ push: vi.fn() }),
  useRoute: () => ({ path: '/customer/dashboard/notifications' }),
  RouterLink: { template: '<a><slot /></a>' },
}));

vi.mock('@/core/components/NotificationBell.vue', () => ({
  default: {
    name: 'NotificationBell',
    template: '<div data-test="bell-stub"></div>',
  },
}));

vi.mock('@/modules/auth/store/auth.store', () => ({
  useAuthStore: () => ({
    user: { name: 'Kefas', email: 'kefas@example.com' },
    isCustomer: true,
    isBarber: false,
    isAdmin: false,
    isSuperAdmin: false,
  }),
}));

vi.mock('@/core/composables/useToast', () => ({
  useToast: () => ({ success: vi.fn(), error: vi.fn() }),
}));

vi.mock('@/core/composables/useConfirm', () => ({
  useConfirm: () => ({ confirm: vi.fn() }),
}));

vi.mock('@/core/composables/useConnectionStatus', () => ({
  useConnectionStatus: () => ({ hasActionFailure: { value: false } }),
}));

describe('DashboardHeader.vue', () => {
  beforeEach(() => {
    localStorage.clear();
    setTheme('light', 'website');
    setTheme('light', 'dashboard');
  });

  it('renders mobile page title without cramped 88px width truncation cap and keeps profile button visible when mobile theme toggle is off', () => {
    const wrapper = mount(DashboardHeader, {
      props: {
        currentRouteName: 'Customer Notifications',
        themeClasses: {},
        userInitials: 'CN',
        userName: 'Customer Name',
        profileRoute: '/customer/dashboard/profile',
      },
    });

    const heading = wrapper.find('h2');
    expect(heading.text()).toBe('Customer Notifications');
    expect(heading.classes()).toContain('truncate');
    expect(heading.classes()).not.toContain('max-w-[70px]');
    expect(heading.classes()).not.toContain('xs:max-w-[88px]');

    expect(wrapper.find('[data-test="mobile-theme-toggle"]').exists()).toBe(false);
    expect(wrapper.find('[data-test="dashboard-theme-toggle"]').exists()).toBe(false);
    const profileBtn = wrapper.find('button[aria-label="Open profile settings"]');
    expect(profileBtn.classes()).toContain('flex');
    expect(profileBtn.classes()).not.toContain('hidden');
  });

  it('replaces mobile top-right profile avatar with interactive ThemeToggleSwitch while preserving desktop profile pill when showMobileThemeToggle is true', async () => {
    const wrapper = mount(DashboardHeader, {
      props: {
        currentRouteName: 'Customer Dashboard',
        themeClasses: {},
        userInitials: 'KC',
        userName: 'Kefas',
        profileRoute: '/customer/dashboard/profile',
        showMobileThemeToggle: true,
      },
    });

    const toggleWrap = wrapper.find('[data-test="mobile-theme-toggle"]');
    expect(toggleWrap.exists()).toBe(true);
    expect(toggleWrap.classes()).toContain('md:hidden');

    const profileBtn = wrapper.find('button[aria-label="Open profile settings"]');
    expect(profileBtn.classes()).toContain('hidden');
    expect(profileBtn.classes()).toContain('md:flex');

    const switchBtn = toggleWrap.find('button[role="switch"]');
    expect(switchBtn.exists()).toBe(true);
    const before = isDark.value;
    await switchBtn.trigger('click');
    expect(isDark.value).toBe(!before);
  });

  it('shows header ThemeToggleSwitch on Admin dashboard alone, and swaps mobile top-right profile for ThemeToggleSwitch on Customer & Barber', () => {
    const stubs = { DashboardSidebar: true, IosTabBar: true, ConnectionActionNotice: true };

    const customerWrapper = mount(CustomerLayout, { global: { stubs } });
    expect(customerWrapper.findComponent(DashboardHeader).props('showMobileThemeToggle')).toBe(true);
    expect(customerWrapper.findComponent(DashboardHeader).props('showHeaderThemeToggle')).toBe(false);
    expect(customerWrapper.find('[data-test="mobile-theme-toggle"]').exists()).toBe(true);

    const barberWrapper = mount(BarberLayout, { global: { stubs } });
    expect(barberWrapper.findComponent(DashboardHeader).props('showMobileThemeToggle')).toBe(true);
    expect(barberWrapper.findComponent(DashboardHeader).props('showHeaderThemeToggle')).toBe(false);
    expect(barberWrapper.find('[data-test="mobile-theme-toggle"]').exists()).toBe(true);
    expect(barberWrapper.find('[data-test="dashboard-theme-toggle"]').exists()).toBe(false);
    const barberProfileBtn = barberWrapper.find('button[aria-label="Open profile settings"]');
    expect(barberProfileBtn.classes()).toContain('hidden');
    expect(barberProfileBtn.classes()).toContain('md:flex');

    const adminWrapper = mount(AdminLayout, { global: { stubs } });
    expect(adminWrapper.findComponent(DashboardHeader).props('showMobileThemeToggle')).toBe(false);
    expect(adminWrapper.findComponent(DashboardHeader).props('showHeaderThemeToggle')).toBe(true);
    expect(adminWrapper.find('[data-test="dashboard-theme-toggle"]').exists()).toBe(true);
  });
});
