import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import BarberAnalyticsPage from '../BarberAnalyticsPage.vue';
import BarberReportsPage from '../BarberReportsPage.vue';
import { client } from '@/shared/api/client';

vi.mock('@/shared/api/client', () => {
  const get = vi.fn();
  return {
    default: { get },
    client: { get },
  };
});

vi.mock('@/portals/barber/layouts/BarberLayout.vue', () => ({
  default: {
    name: 'BarberLayout',
    template: '<div><slot /></div>',
  },
}));

const samplePayload = {
  performance_metrics: {
    total_revenue: 85000,
    clients_served: 14,
    total_appointments: 16,
    completion_rate: 88,
    avg_rating: 4.9,
    average_rating: 4.9,
  },
  revenue_trends: [
    { month: 'Mon', date: '2026-12-21', revenue: 25000, count: 4 },
    { month: 'Tue', date: '2026-12-22', revenue: 60000, count: 10 },
  ],
  status_breakdown: {
    completed: 14,
    pending: 2,
    confirmed: 0,
    cancelled: 0,
    no_show: 0,
  },
  top_services: [
    { id: 1, name: 'Executive Skin Fade', count: 10, bookings: 10, revenue: 60000 },
    { id: 2, name: 'Royal Beard Trim', count: 4, bookings: 4, revenue: 25000 },
  ],
  busiest_days: [
    { day: 'Tuesday', count: 10 },
    { day: 'Monday', count: 4 },
  ],
};

describe('BarberAnalyticsPage.vue & BarberReportsPage.vue', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    localStorage.clear();
    client.get.mockResolvedValue({ data: { data: samplePayload } });
  });

  it('renders live database analytics on BarberAnalyticsPage and updates when switching ranges', async () => {
    const wrapper = mount(BarberAnalyticsPage, {
      global: {
        stubs: {
          'router-link': true,
        },
      },
    });

    await flushPromises();

    expect(client.get).toHaveBeenCalledWith('/barber/analytics', { params: { range: '7d' } });
    expect(wrapper.text()).toContain('85,000');
    expect(wrapper.text()).toContain('14');
    expect(wrapper.text()).toContain('88%');
    expect(wrapper.text()).toContain('4.9');
    expect(wrapper.text()).toContain('Executive Skin Fade');
    expect(wrapper.text()).toContain('Tuesday');

    await wrapper.find('[data-test="analytics-range-30d"]').trigger('click');
    await flushPromises();

    expect(client.get).toHaveBeenCalledWith('/barber/analytics', { params: { range: '30d' } });
  });

  it('renders live report KPIs, services, status breakdown, and opens PDF preview on BarberReportsPage', async () => {
    const wrapper = mount(BarberReportsPage, {
      global: {
        stubs: {
          'router-link': true,
          BarberReportsPDFPreview: {
            props: ['show', 'activeRangeLabel'],
            template: '<div v-if="show" data-test="pdf-preview-stub">{{ activeRangeLabel }}</div>',
          },
        },
      },
    });

    await flushPromises();

    expect(client.get).toHaveBeenCalledWith('/barber/analytics', { params: { range: '7d' } });
    expect(wrapper.text()).toContain('85,000');
    expect(wrapper.text()).toContain('Executive Skin Fade');
    expect(wrapper.text()).toContain('completed');
    expect(wrapper.find('[data-test="pdf-preview-stub"]').exists()).toBe(false);

    const generateBtn = wrapper.findAll('button').find((b) => b.text().includes('Generate PDF'));
    expect(generateBtn).toBeDefined();
    await generateBtn.trigger('click');
    await flushPromises();

    expect(wrapper.find('[data-test="pdf-preview-stub"]').exists()).toBe(true);
    expect(wrapper.find('[data-test="pdf-preview-stub"]').text()).toContain('7 Days');
  });
});
