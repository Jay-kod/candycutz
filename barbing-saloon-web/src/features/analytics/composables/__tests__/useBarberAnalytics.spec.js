import { describe, it, expect, vi, beforeEach } from 'vitest';
import { useBarberAnalytics } from '../useBarberAnalytics';
import api from '@/shared/api/client';

vi.mock('@/shared/api/client', () => ({
  default: {
    get: vi.fn(),
  },
}));

describe('useBarberAnalytics', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('loads metrics, top services, and non-zero status breakdown from /barber/analytics', async () => {
    api.get.mockResolvedValueOnce({
      data: {
        data: {
          performance_metrics: {
            total_revenue: 42000,
            clients_served: 9,
            completion_rate: 90,
            average_rating: 4.8,
          },
          top_services: [
            { id: 1, name: 'Skin Fade', count: 6, revenue: 30000 },
          ],
          status_breakdown: {
            completed: 9,
            pending: 1,
            cancelled: 0,
          },
          revenue_trends: [
            { month: 'Mon', revenue: 12000 },
          ],
          busiest_days: [
            { day: 'Saturday', count: 5 },
          ],
        },
      },
    });

    const analytics = useBarberAnalytics();
    expect(analytics.showReportPreview.value).toBe(false);

    await analytics.fetchAnalytics();

    expect(api.get).toHaveBeenCalledWith('/barber/analytics', { params: { range: '7d' } });
    expect(analytics.loading.value).toBe(false);
    expect(analytics.error.value).toBe(false);
    expect(analytics.performanceMetrics.value.total_revenue).toBe(42000);
    expect(analytics.topServices.value).toHaveLength(1);
    expect(analytics.statusBreakdown.value).toEqual([
      { status: 'completed', count: 9 },
      { status: 'pending', count: 1 },
    ]);
    expect(analytics.lastRefreshed.value).toBeTruthy();
  });

  it('refetches when range changes and sets error on failure', async () => {
    api.get
      .mockResolvedValueOnce({ data: { data: {} } })
      .mockRejectedValueOnce(new Error('Network error'));

    const analytics = useBarberAnalytics();
    await analytics.fetchAnalytics();
    analytics.setRange('30d');
    await vi.waitFor(() => expect(analytics.loading.value).toBe(false));

    expect(api.get).toHaveBeenCalledWith('/barber/analytics', { params: { range: '30d' } });
    expect(analytics.error.value).toBe(true);
  });
});
