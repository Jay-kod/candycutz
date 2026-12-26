import { beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import WalkInPage from '../WalkInPage.vue';
import api from '@/shared/api/client';

const mockToastSuccess = vi.hoisted(() => vi.fn());
const mockToastError = vi.hoisted(() => vi.fn());

vi.mock('@/shared/api/client', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
    patch: vi.fn(),
  },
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
  useRoute: () => ({ path: '/barber/walk-in' }),
  RouterLink: {
    template: '<a><slot /></a>',
    props: ['to'],
  },
}));

describe('WalkInPage.vue', () => {
  const sampleServices = [
    {
      id: 1,
      name: 'Executive Skin Fade',
      price: 5000,
      duration_minutes: 45,
      category_name: 'Fades',
      is_active: true,
    },
    {
      id: 2,
      name: 'Beard Sculpt & Steam',
      price: 3000,
      duration_minutes: 25,
      category_name: 'Beard',
      is_active: true,
    },
  ];

  const sampleWalkIns = [
    {
      id: 201,
      source: 'walk_in',
      is_walk_in: true,
      walk_in_counter: '#001',
      client_name: 'CUS/WALK-IN/2026-12-26/09:30 #001',
      service: { name: 'Executive Skin Fade', price: 5000 },
      grand_total: 5000,
      payment_status: 'paid',
      payment_method: 'cash',
      status: 'completed',
      appointment_time: '09:30',
      notes: 'Walk-in #001',
    },
    {
      id: 202,
      source: 'walk_in',
      is_walk_in: true,
      walk_in_counter: '#002',
      client_name: 'Chidi Obi',
      service: { name: 'Beard Sculpt & Steam', price: 3000 },
      grand_total: 3000,
      payment_status: 'unpaid',
      payment_method: 'pay_at_venue',
      status: 'in_progress',
      appointment_time: '11:00',
      notes: 'Keep mustache full',
    },
  ];

  const mountPage = () =>
    mount(WalkInPage, {
      global: {
        stubs: {
          BarberLayout: { template: '<div><slot /></div>' },
        },
      },
    });

  beforeEach(() => {
    vi.clearAllMocks();
    setActivePinia(createPinia());

    api.get.mockImplementation((path) => {
      if (path === '/barber/services') {
        return Promise.resolve({ data: { success: true, data: structuredClone(sampleServices) } });
      }
      if (path === '/barber/appointments/walk-in/next-ticket') {
        return Promise.resolve({
          data: {
            success: true,
            data: {
              date: '2026-12-26',
              daily_sequence: 3,
              formatted_counter: '#003',
              today_count: 2,
              today_paid_count: 1,
              today_unpaid_count: 1,
              today_paid_revenue: 5000,
            },
          },
        });
      }
      return Promise.resolve({ data: { success: true, data: structuredClone(sampleWalkIns) } });
    });

    api.post.mockResolvedValue({
      data: {
        success: true,
        data: {
          id: 203,
          walk_in_counter: '#003',
          client_name: 'CUS/WALK-IN/2026-12-26/12:15 #003',
          payment_status: 'paid',
          status: 'in_progress',
          service: { name: 'Executive Skin Fade', price: 5000 },
        },
      },
    });

    api.patch.mockResolvedValue({ data: { success: true } });
  });

  it('renders KPI summary, 1-tap service tiles, and soft status-tinted walk-in cards without left stripes', async () => {
    const wrapper = mountPage();
    await flushPromises();

    expect(wrapper.text()).toContain('Walk-In Desk');
    expect(wrapper.text()).toContain('#003');
    expect(wrapper.text()).toContain('₦5,000');

    const serviceTiles = wrapper.findAll('[data-test="service-option"]');
    expect(serviceTiles).toHaveLength(2);

    const logCards = wrapper.findAll('[data-test="walkin-log-card"]');
    expect(logCards).toHaveLength(2);
    expect(logCards[0].classes()).toContain('bg-amber-50/75');
    expect(logCards[1].classes()).toContain('bg-emerald-50/70');
    expect(logCards[0].find('.w-1').exists()).toBe(false);
    expect(wrapper.text()).toContain('Keep mustache full');
  });

  it('supports 2-tap Express check-in with floating quick confirm bar and inline POS settlement', async () => {
    const wrapper = mountPage();
    await flushPromises();

    // Floating quick bar hidden until service selected
    expect(wrapper.find('[data-test="walkin-floating-confirm-bar"]').exists()).toBe(false);

    // Tap first service card -> floating quick bar & voucher update
    await wrapper.findAll('[data-test="service-option"]')[0].trigger('click');
    expect(wrapper.find('[data-test="walkin-floating-confirm-bar"]').exists()).toBe(true);
    expect(wrapper.find('[data-test="ticket-price"]').text()).toContain('5,000');

    // Add chair note and confirm via floating bar
    await wrapper.find('[data-test="toggle-notes-btn"]').trigger('click');
    await wrapper.find('[data-test="walkin-notes-input"]').setValue('Zero skin fade');
    await wrapper.find('[data-test="floating-submit-walk-in"]').trigger('click');
    await flushPromises();

    expect(api.post).toHaveBeenCalledWith(
      '/barber/appointments/walk-in',
      expect.objectContaining({
        walk_in_mode: 'express',
        service_id: 1,
        notes: 'Zero skin fade',
        take_immediately: true,
      })
    );
    expect(wrapper.find('[data-test="walkin-created-banner"]').exists()).toBe(true);

    // Open inline payment collector on unpaid walk-in #202 and settle via POS
    await wrapper.find('[data-test="collect-payment-trigger"]').trigger('click');
    expect(wrapper.find('[data-test="collect-method-picker"]').exists()).toBe(true);
    await wrapper.find('[data-test="collect-method-pos"]').trigger('click');
    await flushPromises();

    expect(api.post).toHaveBeenCalledWith('/barber/appointments/202/collect-payment', {
      payment_method: 'pos',
    });
  });

  it('switches cleanly between All, Intake, and Log section tabs', async () => {
    const wrapper = mountPage();
    await flushPromises();

    await wrapper.find('[data-test="walkin-section-tab-log"]').trigger('click');
    expect(wrapper.find('[data-test="walkin-service-card"]').exists()).toBe(false);
    expect(wrapper.find('[data-test="walkin-recent-list"]').exists()).toBe(true);

    await wrapper.find('[data-test="walkin-section-tab-intake"]').trigger('click');
    expect(wrapper.find('[data-test="walkin-service-card"]').exists()).toBe(true);
    expect(wrapper.find('[data-test="walkin-recent-list"]').exists()).toBe(false);
  });
});
