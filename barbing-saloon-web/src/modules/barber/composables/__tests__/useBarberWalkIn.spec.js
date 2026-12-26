import { beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';
import { flushPromises, mount } from '@vue/test-utils';
import api from '@/shared/api/client';
import { useBarberWalkIn } from '../useBarberWalkIn';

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
  }),
}));

describe('useBarberWalkIn', () => {
  beforeEach(() => {
    vi.clearAllMocks();

    api.get.mockImplementation((path) => {
      if (path === '/barber/services') {
        return Promise.resolve({
          data: {
            data: [
              { id: 1, name: 'Classic Fade', price: 3500, duration_minutes: 30, is_active: true },
              { id: 2, name: 'Archived Style', price: 2000, duration_minutes: 20, is_active: false },
            ],
          },
        });
      }
      if (path === '/barber/appointments/walk-in/next-ticket') {
        return Promise.resolve({
          data: {
            data: {
              date: '2026-12-26',
              daily_sequence: 3,
              formatted_counter: '#003',
              today_count: 2,
              today_paid_count: 1,
              today_unpaid_count: 1,
              today_paid_revenue: 3500,
            },
          },
        });
      }
      return Promise.resolve({
        data: {
          data: [
            {
              id: 101,
              source: 'walk_in',
              is_walk_in: true,
              walk_in_counter: '#001',
              client_name: 'CUS/WALK-IN/2026-12-26/10:00 #001',
              service: { name: 'Classic Fade', price: 3500 },
              payment_status: 'paid',
              payment_method: 'cash',
              status: 'completed',
              appointment_time: '10:00',
            },
            {
              id: 102,
              source: 'walk_in',
              is_walk_in: true,
              walk_in_counter: '#002',
              client_name: 'Tunde',
              service: { name: 'Classic Fade', price: 3500 },
              payment_status: 'unpaid',
              payment_method: 'pay_at_venue',
              status: 'in_progress',
              appointment_time: '11:15',
            },
          ],
        },
      });
    });

    api.post.mockResolvedValue({
      data: {
        data: {
          id: 103,
          walk_in_counter: '#003',
          client_name: 'CUS/WALK-IN/2026-12-26/12:00 #003',
          payment_status: 'paid',
          status: 'in_progress',
          service: { name: 'Classic Fade', price: 3500 },
        },
      },
    });
    api.patch.mockResolvedValue({ data: { success: true } });
  });

  it('loads walk-in data with source=walk_in, filters inactive services, and submits Express & settlement actions', async () => {
    let walkIn;
    const wrapper = mount(
      defineComponent({
        setup() {
          walkIn = useBarberWalkIn();
          return () => h('div');
        },
      })
    );

    await flushPromises();

    expect(api.get).toHaveBeenCalledWith('/barber/appointments', {
      params: { source: 'walk_in', per_page: 25 },
    });
    expect(walkIn.servicesList.value).toHaveLength(1);
    expect(walkIn.servicesList.value[0].name).toBe('Classic Fade');
    expect(walkIn.recentWalkIns.value.map((w) => w.id)).toEqual([102, 101]);
    expect(walkIn.logCounts.value).toEqual({
      all: 2,
      unpaid: 1,
      active: 1,
      completed: 1,
    });

    walkIn.logFilter.value = 'unpaid';
    expect(walkIn.filteredRecentWalkIns.value.map((w) => w.id)).toEqual([102]);
    walkIn.logFilter.value = 'all';

    walkIn.form.value.service_id = 1;
    walkIn.form.value.payment_method = 'transfer';
    walkIn.form.value.take_immediately = false;
    walkIn.form.value.notes = 'Low taper';

    await walkIn.submitWalkIn();
    await flushPromises();

    expect(api.post).toHaveBeenCalledWith(
      '/barber/appointments/walk-in',
      expect.objectContaining({
        walk_in_mode: 'express',
        service_id: 1,
        payment_method: 'transfer',
        payment_status: 'paid',
        notes: 'Low taper',
        take_immediately: false,
      })
    );
    expect(walkIn.lastCreatedWalkIn.value?.id).toBe(103);
    expect(mockToastSuccess).toHaveBeenCalled();

    await walkIn.markWalkInPaid(102, 'pos');
    expect(api.post).toHaveBeenCalledWith('/barber/appointments/102/collect-payment', {
      payment_method: 'pos',
    });

    await walkIn.completeWalkInCut(102);
    expect(api.patch).toHaveBeenCalledWith('/barber/appointments/102/complete');

    wrapper.unmount();
  });
});
