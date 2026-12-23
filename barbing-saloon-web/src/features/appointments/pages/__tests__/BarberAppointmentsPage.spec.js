import { beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import BarberAppointmentsPage from '../BarberAppointmentsPage.vue';
import api from '@/shared/api/client';

const mockConfirm = vi.hoisted(() => vi.fn());
const mockToastSuccess = vi.hoisted(() => vi.fn());
const mockToastError = vi.hoisted(() => vi.fn());

vi.mock('@/shared/api/client', () => ({
  default: {
    get: vi.fn(),
    patch: vi.fn(),
    post: vi.fn(),
  },
}));

vi.mock('@/core/composables/useConfirm', () => ({
  useConfirm: () => ({
    confirm: mockConfirm,
  }),
}));

vi.mock('@/core/composables/useToast', () => ({
  useToast: () => ({
    success: mockToastSuccess,
    error: mockToastError,
    info: vi.fn(),
    warning: vi.fn(),
  }),
}));

vi.mock('vue-router', () => ({
  useRouter: () => ({ push: vi.fn() }),
  useRoute: () => ({ path: '/barber/appointments' }),
  RouterLink: {
    template: '<a><slot /></a>',
    props: ['to'],
  },
}));

describe('BarberAppointmentsPage.vue', () => {
  const now = new Date();
  const todayIso = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(
    now.getDate()
  ).padStart(2, '0')}`;

  const sampleAppointments = [
    {
      id: 11,
      booking_reference: 'CC-1011',
      client_name: 'Tunde Bello',
      client_phone: 'N/A',
      client_email: 'tunde@example.com',
      appointment_date: '2026-12-21',
      appointment_time: '12:00',
      status: 'no_show',
      booking_type: 'online',
      source: 'web',
      payment_method: 'paystack',
      payment_status: 'paid',
      deposit_paid: true,
      deposit_forfeited: false,
      total_price: 6000,
      total_duration_minutes: 45,
      service: { id: 1, name: 'Executive Skin Fade', price: 6000, duration_minutes: 45 },
      customer: {
        id: 21,
        name: 'Tunde Bello',
        email: 'tunde@example.com',
        phone: null,
        avatar_url: null,
      },
    },
    {
      id: 12,
      booking_reference: 'CC-1012',
      client_name: 'Amaka Okafor',
      client_phone: '+2348012345678',
      client_email: 'amaka@example.com',
      appointment_date: todayIso,
      appointment_time: '14:30',
      status: 'pending',
      booking_type: 'online',
      source: 'app',
      payment_method: 'manual_transfer',
      payment_status: 'awaiting_verification',
      receipt_image: 'https://cdn.example.com/receipt.jpg',
      total_price: 8500,
      total_duration_minutes: 60,
      service: { id: 2, name: 'Signature Lineup & Beard', price: 8500, duration_minutes: 60 },
    },
    {
      id: 13,
      booking_reference: 'CC-1013',
      client_name: 'Walk-In Guest',
      client_phone: '+2348098765432',
      appointment_date: todayIso,
      appointment_time: '16:00',
      status: 'confirmed',
      booking_type: 'walk_in',
      source: 'walk_in',
      is_walk_in: true,
      walk_in_counter: '#004',
      payment_method: 'pay_at_venue',
      payment_status: 'pending',
      total_price: 4000,
      service: { id: 3, name: 'Quick Trim', price: 4000, duration_minutes: 30 },
    },
    {
      id: 14,
      booking_reference: 'CC-1014',
      client_name: 'Chidi Eze',
      client_phone: '+2348022223333',
      appointment_date: todayIso,
      appointment_time: '17:00',
      status: 'confirmed',
      booking_type: 'online',
      source: 'web',
      payment_method: 'paystack',
      payment_status: 'paid',
      total_price: 5000,
      service: { id: 4, name: 'Beard Sculpt', price: 5000, duration_minutes: 30 },
    },
  ];

  const mountPage = () =>
    mount(BarberAppointmentsPage, {
      global: {
        stubs: {
          BarberLayout: { template: '<div><slot /></div>' },
          ReceiptViewer: {
            props: ['booking', 'portal'],
            template: '<div data-test="receipt-viewer-stub">{{ booking?.customer?.name }}</div>',
          },
          Teleport: true,
        },
      },
    });

  beforeEach(() => {
    vi.clearAllMocks();
    setActivePinia(createPinia());
    mockConfirm.mockResolvedValue(true);

    api.get.mockResolvedValue({
      data: {
        success: true,
        data: structuredClone(sampleAppointments),
        pagination: { current_page: 1, last_page: 1, per_page: 50, total: 4 },
      },
    });
    api.patch.mockResolvedValue({ data: { success: true } });
    api.post.mockResolvedValue({ data: { success: true } });
  });

  it('normalizes AppointmentResource fields, hides N/A phones, formats statuses, and applies semantic payment dots', async () => {
    const wrapper = mountPage();
    await flushPromises();

    expect(wrapper.text()).toContain('Tunde Bello');
    expect(wrapper.text()).toContain('Executive Skin Fade');
    expect(wrapper.text()).toContain('No Show');
    expect(wrapper.text()).not.toContain('Unknown Client');
    expect(wrapper.text()).not.toContain('General Service');
    expect(wrapper.text()).not.toContain('NO_SHOW');

    const tundeCard = wrapper.find('[data-test="appointment-card-11"]');
    expect(tundeCard.find('.w-1').exists()).toBe(false);
    expect(tundeCard.classes()).toContain('bg-slate-100/90');
    expect(tundeCard.find('a[href="tel:N/A"]').exists()).toBe(false);
    expect(tundeCard.find('a[href="mailto:tunde@example.com"]').exists()).toBe(true);
    expect(tundeCard.find('.bg-emerald-500').exists()).toBe(true);
    expect(tundeCard.text()).toContain('Paid');

    const amakaCard = wrapper.find('[data-test="appointment-card-12"]');
    expect(amakaCard.find('.w-1').exists()).toBe(false);
    expect(amakaCard.classes()).toContain('bg-amber-50/85');
    expect(amakaCard.find('.bg-amber-500').exists()).toBe(true);
    expect(amakaCard.text()).toContain('Awaiting Verification');
    expect(amakaCard.text()).toContain('Bank Transfer');
    expect(amakaCard.text()).toContain('Verify Receipt');

    const chidiCard = wrapper.find('[data-test="appointment-card-14"]');
    expect(chidiCard.find('.w-1').exists()).toBe(false);
    expect(chidiCard.classes()).toContain('bg-sky-50/85');
  });

  it('filters by channel tabs, status pills, Today summary, and search query (name, service, reference)', async () => {
    const wrapper = mountPage();
    await flushPromises();

    await wrapper.find('[data-test="channel-tab-walk_in"]').trigger('click');
    expect(wrapper.find('[data-test="appointment-card-13"]').exists()).toBe(true);
    expect(wrapper.find('[data-test="appointment-card-11"]').exists()).toBe(false);

    await wrapper.find('[data-test="channel-tab-all"]').trigger('click');
    await wrapper.find('[data-test="summary-today-btn"]').trigger('click');
    expect(wrapper.find('[data-test="appointment-card-11"]').exists()).toBe(false);
    expect(wrapper.find('[data-test="appointment-card-12"]').exists()).toBe(true);

    await wrapper.find('[data-test="summary-today-btn"]').trigger('click');
    await wrapper.find('[data-test="status-filter-no_show"]').trigger('click');
    expect(wrapper.find('[data-test="appointment-card-11"]').exists()).toBe(true);
    expect(wrapper.find('[data-test="appointment-card-12"]').exists()).toBe(false);

    await wrapper.find('[data-test="status-filter-all"]').trigger('click');
    await wrapper.find('[data-test="appointments-search-input"]').setValue('CC-1012');
    expect(wrapper.find('[data-test="appointment-card-12"]').exists()).toBe(true);
    expect(wrapper.find('[data-test="appointment-card-11"]').exists()).toBe(false);
  });

  it('completes walk-in directly, opens verification modal for online, and invokes receipt viewer / forfeit deposit', async () => {
    const wrapper = mountPage();
    await flushPromises();

    // Walk-in #13 completes directly without modal
    const walkInCompleteBtn = wrapper
      .find('[data-test="appointment-card-13"]')
      .findAll('button')
      .find((b) => b.text().includes('Complete'));
    await walkInCompleteBtn.trigger('click');
    await flushPromises();
    expect(api.patch).toHaveBeenCalledWith('/barber/appointments/13/complete', {
      verification_code: '',
    });

    // Online #14 opens verification modal
    const onlineCompleteBtn = wrapper
      .find('[data-test="appointment-card-14"]')
      .findAll('button')
      .find((b) => b.text().includes('Complete'));
    await onlineCompleteBtn.trigger('click');
    await flushPromises();
    expect(wrapper.find('[role="dialog"]').exists()).toBe(true);
    expect(wrapper.find('[role="dialog"]').text()).toContain('Chidi Eze');

    // Close modal via close button
    await wrapper.find('button[aria-label="Close verification modal"]').trigger('click');
    await flushPromises();

    // Forfeit Deposit on no_show #11
    const forfeitBtn = wrapper
      .find('[data-test="appointment-card-11"]')
      .findAll('button')
      .find((b) => b.text().includes('Forfeit Deposit'));
    await forfeitBtn.trigger('click');
    await flushPromises();
    expect(api.post).toHaveBeenCalledWith('/barber/appointments/11/forfeit-deposit', {
      reason: 'Deposit forfeited by barber',
    });

    // Receipt viewer on pending awaiting_verification #12
    const receiptBtn = wrapper
      .find('[data-test="appointment-card-12"]')
      .findAll('button')
      .find((b) => b.text().includes('Verify Receipt'));
    await receiptBtn.trigger('click');
    await flushPromises();
    expect(wrapper.find('[data-test="receipt-viewer-stub"]').text()).toContain('Amaka Okafor');
  });
});
