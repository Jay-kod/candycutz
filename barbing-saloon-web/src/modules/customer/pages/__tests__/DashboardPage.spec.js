import { describe, it, expect, beforeEach, vi } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import DashboardPage from '../DashboardPage.vue';

const { pushMock, getMock, toastSuccess, toastError } = vi.hoisted(() => ({
  pushMock: vi.fn(),
  getMock: vi.fn(),
  toastSuccess: vi.fn(),
  toastError: vi.fn(),
}));

vi.mock('vue-router', async (importOriginal) => {
  const actual = await importOriginal();
  return {
    ...actual,
    useRouter: () => ({ push: pushMock }),
    RouterLink: {
      props: ['to'],
      template: '<a :href="typeof to === \'string\' ? to : to?.path || \'#\'"><slot /></a>',
    },
  };
});

vi.mock('@/shared/api/client', () => ({
  client: {
    get: getMock,
  },
}));

vi.mock('@/core/composables/useToast', () => ({
  useToast: () => ({
    success: toastSuccess,
    error: toastError,
  }),
}));

vi.mock('@/portals/customer/layouts/CustomerLayout.vue', () => ({
  default: {
    template: '<div class="customer-layout-stub"><slot /></div>',
  },
}));

vi.mock('../../components/booking/DraftBookingBanner.vue', () => ({
  default: {
    name: 'DraftBookingBanner',
    emits: ['discarded', 'resumed'],
    template: '<div data-test="draft-banner-stub" />',
  },
}));

describe('Customer DashboardPage.vue', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    getMock.mockImplementation((url) => {
      if (url === '/customer/dashboard') {
        return Promise.resolve({
          data: {
            data: {
              stats: {
                total_bookings: 3,
                upcoming_bookings: 1,
                completed_bookings: 2,
                reviews_count: 1,
              },
              upcoming_appointments: [
                {
                  id: 77,
                  status: 'confirmed',
                  verification_code: 'CC-7788',
                  appointment_date: '2026-12-01',
                  appointment_time: '14:00',
                  service: { name: 'Executive Skin Fade' },
                  barber: { name: 'Master Barber' },
                },
                {
                  id: 78,
                  status: 'pending',
                  deposit_paid: false,
                  appointment_date: '2026-12-02',
                  appointment_time: '16:30',
                  service: { name: 'Beard Trim' },
                  barber: { name: 'Master Barber' },
                },
              ],
              recent_appointments: [],
              account_activities: [],
            },
          },
        });
      }
      if (url === '/customer/notifications') {
        return Promise.resolve({ data: { data: [] } });
      }
      if (url === '/settings') {
        return Promise.resolve({
          data: {
            data: {
              bank_name: 'Zenith Bank',
              account_name: 'Candy Cutz Luxury Grooming',
              account_number: '1012345678',
            },
          },
        });
      }
      return Promise.resolve({ data: { data: {} } });
    });
  });

  it('renders mobile-responsive hero actions, 2x3 quick shortcuts, and clickable KPI cards', async () => {
    const wrapper = mount(DashboardPage);
    await flushPromises();

    // Hero primary + secondary CTAs
    const bookLink = wrapper.find('a[href="/customer/dashboard/services"]');
    const findShopLink = wrapper.find('a[href="/customer/dashboard/directions"]');
    expect(bookLink.exists()).toBe(true);
    expect(bookLink.text()).toContain('Book New Service');
    expect(findShopLink.exists()).toBe(true);
    expect(findShopLink.text()).toContain('Find Shop');

    // Quick Shortcuts 2-column mobile grid with all 6 links
    const quickLinksGrid = wrapper.find('article .grid.grid-cols-2');
    expect(quickLinksGrid.exists()).toBe(true);
    expect(quickLinksGrid.findAll('a').length).toBe(6);

    // Clickable KPI StatCards route to bookings and reviews
    const statButtons = wrapper.findAll('[role="button"]');
    expect(statButtons.length).toBe(4);
    await statButtons[0].trigger('click');
    expect(pushMock).toHaveBeenCalledWith('/customer/dashboard/bookings');

    await statButtons[3].trigger('click');
    expect(pushMock).toHaveBeenCalledWith('/customer/dashboard/reviews');
  });

  it('reloads dashboard data when draft banner emits discarded and preserves appointment copy actions', async () => {
    Object.assign(navigator, {
      clipboard: { writeText: vi.fn().mockResolvedValue(undefined) },
    });

    const wrapper = mount(DashboardPage);
    await flushPromises();

    // Appointment copy button works cleanly
    const copyCodeBtn = wrapper.find('button[title="Copy Code"]');
    expect(copyCodeBtn.exists()).toBe(true);
    await copyCodeBtn.trigger('click');
    expect(navigator.clipboard.writeText).toHaveBeenCalledWith('CC-7788');
    expect(toastSuccess).toHaveBeenCalledWith('Copied to clipboard!');

    const initialDashboardCalls = getMock.mock.calls.filter(([url]) => url === '/customer/dashboard').length;
    await wrapper.findComponent({ name: 'DraftBookingBanner' }).vm.$emit('discarded');
    await flushPromises();
    const afterDashboardCalls = getMock.mock.calls.filter(([url]) => url === '/customer/dashboard').length;
    expect(afterDashboardCalls).toBe(initialDashboardCalls + 1);
  });
});
