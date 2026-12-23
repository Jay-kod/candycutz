import { beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import SchedulePage from '../SchedulePage.vue';
import api from '@/shared/api/client';

const mockToastSuccess = vi.hoisted(() => vi.fn());
const mockToastError = vi.hoisted(() => vi.fn());

vi.mock('@/shared/api/client', () => ({
  default: {
    get: vi.fn(),
    put: vi.fn(),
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
  useRoute: () => ({ path: '/barber/schedule' }),
  RouterLink: {
    template: '<a><slot /></a>',
    props: ['to'],
  },
}));

describe('SchedulePage.vue', () => {
  const sampleSchedule = [
    { day_of_week: 0, open_time: '09:00', close_time: '17:00', is_closed: true },
    { day_of_week: 1, open_time: '08:00', close_time: '18:00', is_closed: false },
    { day_of_week: 2, open_time: '08:00', close_time: '18:00', is_closed: false },
    { day_of_week: 3, open_time: '08:00', close_time: '18:00', is_closed: false },
    { day_of_week: 4, open_time: '08:00', close_time: '18:00', is_closed: false },
    { day_of_week: 5, open_time: '08:00', close_time: '18:00', is_closed: false },
    { day_of_week: 6, open_time: '10:00', close_time: '16:00', is_closed: false },
  ];

  const sampleUpcoming = [
    {
      id: 31,
      client_name: 'Tunde Bello',
      appointment_date: '2026-12-26',
      appointment_time: '11:30',
      status: 'confirmed',
      total_price: 5500,
      service: { name: 'Executive Skin Fade' },
    },
    {
      id: 32,
      client_name: 'Amaka Okafor',
      appointment_date: '2026-12-27',
      appointment_time: '15:00',
      status: 'pending',
      total_price: 4000,
      service: { name: 'Royal Beard Trim' },
    },
  ];

  const mountPage = () =>
    mount(SchedulePage, {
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
      if (path === '/barber/schedule') {
        return Promise.resolve({ data: { success: true, data: structuredClone(sampleSchedule) } });
      }
      return Promise.resolve({ data: { success: true, data: structuredClone(sampleUpcoming) } });
    });
    api.put.mockResolvedValue({ data: { success: true } });
  });

  it('renders KPI summary, tinted day rows without left strips, and tinted upcoming booking cards', async () => {
    const wrapper = mountPage();
    await flushPromises();

    expect(wrapper.text()).toContain('Open Days');
    expect(wrapper.text()).toContain('6 / 7');
    expect(wrapper.text()).toContain('Weekly Hours');
    expect(wrapper.text()).toContain('56h');
    expect(wrapper.text()).toContain('Days Off');
    expect(wrapper.text()).toContain('Upcoming');

    const dayRows = wrapper.findAll('[data-test="day-row"]');
    expect(dayRows).toHaveLength(7);
    expect(dayRows[0].classes()).toContain('bg-slate-100/85');
    expect(dayRows[1].classes()).toContain('bg-emerald-50/75');
    expect(dayRows[0].find('.w-1').exists()).toBe(false);

    const upcomingCards = wrapper.findAll('[data-test="upcoming-booking-card"]');
    expect(upcomingCards).toHaveLength(2);
    expect(upcomingCards[0].classes()).toContain('bg-sky-50/85');
    expect(upcomingCards[1].classes()).toContain('bg-amber-50/85');
    expect(upcomingCards[0].find('.w-1').exists()).toBe(false);
    expect(wrapper.text()).toContain('Tunde Bello');
    expect(wrapper.text()).toContain('Executive Skin Fade');
  });

  it('switches sections cleanly between All, Roster, and Upcoming', async () => {
    const wrapper = mountPage();
    await flushPromises();

    await wrapper.find('[data-test="schedule-section-tab-upcoming"]').trigger('click');
    expect(wrapper.findAll('[data-test="day-row"]')).toHaveLength(0);
    expect(wrapper.findAll('[data-test="upcoming-booking-card"]')).toHaveLength(2);

    await wrapper.find('[data-test="schedule-section-tab-roster"]').trigger('click');
    expect(wrapper.findAll('[data-test="day-row"]')).toHaveLength(7);
    expect(wrapper.findAll('[data-test="upcoming-booking-card"]')).toHaveLength(0);

    await wrapper.find('[data-test="schedule-section-tab-all"]').trigger('click');
    expect(wrapper.findAll('[data-test="day-row"]')).toHaveLength(7);
    expect(wrapper.findAll('[data-test="upcoming-booking-card"]')).toHaveLength(2);
  });

  it('shows floating save bar on edits, supports Discard, and persists on Save Schedule', async () => {
    const wrapper = mountPage();
    await flushPromises();

    expect(wrapper.find('[data-test="schedule-floating-save-bar"]').exists()).toBe(false);

    // Toggle Sunday open
    const toggles = wrapper.findAll('[data-test="toggle-day-closed"]');
    await toggles[0].trigger('click');
    expect(wrapper.find('[data-test="schedule-floating-save-bar"]').exists()).toBe(true);

    // Discard restores Sunday closed
    await wrapper.find('[data-test="discard-schedule-btn"]').trigger('click');
    expect(wrapper.find('[data-test="schedule-floating-save-bar"]').exists()).toBe(false);
    expect(wrapper.findAll('[data-test="day-row"]')[0].text()).toContain('Day Off / Closed');

    // Toggle Sunday open again and save via floating bar
    await toggles[0].trigger('click');
    await wrapper.find('[data-test="floating-save-schedule-btn"]').trigger('click');
    await flushPromises();

    expect(api.put).toHaveBeenCalledWith(
      '/barber/schedule',
      expect.objectContaining({ working_hours: expect.any(Array) })
    );
    expect(mockToastSuccess).toHaveBeenCalledWith('Roster schedule updated successfully');
    expect(wrapper.find('[data-test="schedule-floating-save-bar"]').exists()).toBe(false);
  });
});
