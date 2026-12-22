import { describe, it, expect, beforeEach, vi } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import DashboardPage from '../DashboardPage.vue';
import { useAuthStore } from '@/modules/auth/store/auth.store';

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
    setActivePinia(createPinia());
    const authStore = useAuthStore();
    authStore.user = {
      id: 9,
      name: 'Damilola Client',
      username: 'damilola',
      has_username: false,
      role: 'customer',
    };
    getMock.mockImplementation((url) => {
      if (url === '/customer/dashboard') {
        return Promise.resolve({
          data: {
            data: {
              stats: {
                total_bookings: 3,
                upcoming_bookings: 2,
                upcoming_confirmed: 1,
                upcoming_pending: 1,
                completed_bookings: 2,
                cancelled_bookings: 1,
                bookings_added_30d: 2,
                bookings_deducted_30d: 1,
                upcoming_added_7d: 1,
                upcoming_deducted_7d: 1,
                completed_added_30d: 1,
                completion_rate: 67,
                bookings_last_6_weeks: [0, 1, 0, 2, 0, 1],
                next_appointment: {
                  id: 77,
                  appointment_date: '2026-12-01',
                  appointment_time: '14:00',
                  status: 'confirmed',
                  service_name: 'Executive Skin Fade',
                },
                reviews_count: 1,
                reviews_added_30d: 1,
                reviews_approved_count: 1,
                reviews_average_rating: 4.5,
                reviews_pending_count: 1,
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

    // Hero removes "Customer Portal" eyebrow and shows personalized "Hey, <FirstName>" before CTAs
    expect(wrapper.text()).not.toContain('Customer Portal');
    expect(wrapper.find('[data-testid="customer-welcome-greeting"]').text()).toBe('Hey, Damilola');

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

    // Purpose-built clickable KPI cards with live additions/deductions & tailored metrics
    const bookingsCard = wrapper.find('[data-testid="customer-card-bookings"]');
    const upcomingCard = wrapper.find('[data-testid="customer-card-upcoming"]');
    const completedCard = wrapper.find('[data-testid="customer-card-completed"]');
    const reviewsCard = wrapper.find('[data-testid="customer-card-reviews"]');
    expect(bookingsCard.exists()).toBe(true);
    expect(upcomingCard.exists()).toBe(true);
    expect(completedCard.exists()).toBe(true);
    expect(reviewsCard.exists()).toBe(true);

    expect(wrapper.find('[data-testid="bookings-added-badge"]').text()).toBe('+2');
    expect(wrapper.find('[data-testid="bookings-deducted-badge"]').text()).toBe('-1');
    expect(wrapper.find('[data-testid="upcoming-added-badge"]').text()).toBe('+1 booked');
    expect(wrapper.find('[data-testid="upcoming-deducted-badge"]').text()).toBe('-1 removed');
    expect(wrapper.find('[data-testid="upcoming-next-visit"]').text()).toContain('Executive Skin Fade');
    expect(wrapper.find('[data-testid="completed-added-badge"]').text()).toBe('+1 · 30d');
    expect(wrapper.find('[data-testid="completion-rate-value"]').text()).toBe('67%');
    expect(wrapper.find('[data-testid="reviews-added-badge"]').text()).toBe('+1 · 30d');
    expect(wrapper.find('[data-testid="reviews-pending-badge"]').text()).toBe('1 to review');
    expect(reviewsCard.text()).toContain('4.5 avg');

    const statButtons = wrapper.findAll('[role="button"]');
    expect(statButtons.length).toBe(4);
    await bookingsCard.trigger('click');
    expect(pushMock).toHaveBeenCalledWith('/customer/dashboard/bookings');

    await reviewsCard.trigger('click');
    expect(pushMock).toHaveBeenCalledWith('/customer/dashboard/reviews');
  });

  it('renders clean neutral zero states without fake trends when customer has no activity', async () => {
    getMock.mockImplementation((url) => {
      if (url === '/customer/dashboard') {
        return Promise.resolve({
          data: {
            data: {
              stats: {
                total_bookings: 0,
                upcoming_bookings: 0,
                completed_bookings: 0,
                cancelled_bookings: 0,
                bookings_added_30d: 0,
                bookings_deducted_30d: 0,
                upcoming_added_7d: 0,
                upcoming_deducted_7d: 0,
                completed_added_30d: 0,
                completion_rate: 0,
                bookings_last_6_weeks: [0, 0, 0, 0, 0, 0],
                next_appointment: null,
                reviews_count: 0,
                reviews_added_30d: 0,
                reviews_average_rating: null,
                reviews_pending_count: 0,
              },
              upcoming_appointments: [],
              recent_appointments: [],
              account_activities: [],
            },
          },
        });
      }
      return Promise.resolve({ data: { data: [] } });
    });

    const wrapper = mount(DashboardPage);
    await flushPromises();

    expect(wrapper.find('[data-testid="bookings-added-badge"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="bookings-deducted-badge"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="upcoming-next-visit"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="customer-card-bookings"]').text()).toContain('0 recent');
    expect(wrapper.find('[data-testid="customer-card-upcoming"]').text()).toContain('No visits scheduled');
    expect(wrapper.find('[data-testid="completion-rate-value"]').text()).toBe('0%');
    expect(wrapper.find('[data-testid="customer-card-reviews"]').text()).toContain('Not rated');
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

  it('greets user by their first name even when a custom username and multi-part name exist, falling back to @username when name is empty', async () => {
    const authStore = useAuthStore();
    authStore.user = {
      id: 9,
      name: 'Dominic John Kefas',
      username: 'damilola_vip',
      has_username: true,
      role: 'customer',
    };

    const wrapper = mount(DashboardPage);
    await flushPromises();

    expect(wrapper.find('[data-testid="customer-welcome-greeting"]').text()).toBe('Hey, Dominic');
    expect(wrapper.text()).not.toContain('Customer Portal');

    authStore.user = {
      id: 9,
      name: '',
      username: 'damilola_vip',
      has_username: true,
      role: 'customer',
    };
    await flushPromises();

    expect(wrapper.find('[data-testid="customer-welcome-greeting"]').text()).toBe('Hey, @damilola_vip');
  });
});
