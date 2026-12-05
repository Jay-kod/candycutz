import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { createRouter, createMemoryHistory } from 'vue-router';
import { createPinia } from 'pinia';
import App from '../App.vue';

vi.mock('@/shared/composables/useBrandIdentity', () => ({
  useBrandIdentity: () => ({ loadBrandIdentity: vi.fn() }),
}));

vi.mock('@/core/composables/useConnectionStatus', () => ({
  useConnectionStatus: () => ({ checkHealth: vi.fn() }),
}));

const HomePage = { name: 'HomePage', template: '<main data-page="home">Home View</main>' };
const ServicesPage = { name: 'ServicesPage', template: '<main data-page="services">Services View</main>' };
const CustomerDashboard = { name: 'CustomerDashboard', template: '<div data-page="dashboard">Customer Dashboard View</div>' };
const CustomerServices = { name: 'BrowseServicesPage', template: '<div data-page="customer-services">Browse Services View</div>' };
const CustomerBookings = { name: 'BookingsPage', template: '<div data-page="customer-bookings">Bookings View</div>' };

describe('App.vue SPA route transition rendering', () => {
  let router;
  let wrapper;
  const originalRequestIdleCallback = window.requestIdleCallback;

  beforeEach(async () => {
    window.requestIdleCallback = vi.fn();
    router = createRouter({
      history: createMemoryHistory(),
      routes: [
        { path: '/', component: HomePage, meta: { public: true } },
        { path: '/services', component: ServicesPage, meta: { public: true } },
        { path: '/customer/dashboard', component: CustomerDashboard, meta: { requiresAuth: true } },
        { path: '/customer/dashboard/services', component: CustomerServices, meta: { requiresAuth: true } },
        { path: '/customer/dashboard/bookings', component: CustomerBookings, meta: { requiresAuth: true } },
      ],
    });
    await router.push('/customer/dashboard');
    await router.isReady();
  });

  afterEach(async () => {
    await vi.dynamicImportSettled();
    wrapper?.unmount();
    window.requestIdleCallback = originalRequestIdleCallback;
  });

  it('mounts incoming portal pages immediately on SPA navigation without stalling on empty Transition leave', async () => {
    wrapper = mount(App, {
      global: {
        plugins: [createPinia(), router],
        stubs: {
          NavigationProgressBar: true,
          SystemConnectionBanner: true,
          ConfirmModal: true,
          ToastNotification: true,
          BackToTop: true,
          CookieConsentBanner: true,
          CookiePreferencesModal: true,
        },
      },
    });

    await flushPromises();
    expect(wrapper.text()).toContain('Customer Dashboard View');

    // Navigate between non-public portal routes (previously stalled on empty <!---->)
    await router.push('/customer/dashboard/services');
    await flushPromises();
    expect(wrapper.find('[data-page="customer-services"]').exists()).toBe(true);
    expect(wrapper.text()).toContain('Browse Services View');

    await router.push('/customer/dashboard/bookings');
    await flushPromises();
    expect(wrapper.find('[data-page="customer-bookings"]').exists()).toBe(true);
    expect(wrapper.text()).toContain('Bookings View');

    // Transition seamlessly from portal -> public -> public -> portal
    await router.push('/');
    await flushPromises();
    expect(wrapper.find('[data-page="home"]').exists()).toBe(true);

    await router.push('/services');
    await flushPromises();
    expect(wrapper.find('[data-page="services"]').exists()).toBe(true);

    await router.push('/customer/dashboard');
    await flushPromises();
    expect(wrapper.find('[data-page="dashboard"]').exists()).toBe(true);
  }, 15000);
});
