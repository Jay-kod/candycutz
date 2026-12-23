import { ref, computed } from 'vue';
import api from '@/shared/api/client';

export function useBarberAnalytics() {
  const loading = ref(true);
  const error = ref(false);
  const showReportPreview = ref(false);
  const selectedRange = ref('7d');
  const lastRefreshed = ref(null);

  const performanceMetrics = ref({});
  const topServices = ref([]);
  const statusBreakdown = ref([]);
  const revenueTrends = ref([]);
  const busiestDays = ref([]);

  const rangeOptions = [
    { label: '7 Days', value: '7d' },
    { label: '30 Days', value: '30d' },
    { label: 'This Month', value: 'month' },
    { label: 'All Time', value: 'all' },
  ];

  const activeRangeLabel = computed(() => {
    const match = rangeOptions.find((o) => o.value === selectedRange.value);
    return match ? match.label : selectedRange.value;
  });

  const fetchAnalytics = async () => {
    loading.value = true;
    error.value = false;
    try {
      const response = await api.get('/barber/analytics', {
        params: { range: selectedRange.value },
      });
      const data = response.data?.data || response.data || {};

      performanceMetrics.value = data.performance_metrics || {};
      topServices.value = Array.isArray(data.top_services) ? data.top_services : [];
      revenueTrends.value = Array.isArray(data.revenue_trends) ? data.revenue_trends : [];
      busiestDays.value = Array.isArray(data.busiest_days) ? data.busiest_days : [];

      const sb = data.status_breakdown || {};
      if (Array.isArray(sb)) {
        statusBreakdown.value = sb;
      } else {
        statusBreakdown.value = Object.entries(sb)
          .filter(([, count]) => Number(count) > 0)
          .map(([status, count]) => ({ status, count: Number(count) }));
      }

      lastRefreshed.value = new Date().toLocaleTimeString([], {
        hour: '2-digit',
        minute: '2-digit',
      });
    } catch (err) {
      console.error('Failed to fetch barber analytics:', err);
      error.value = true;
    } finally {
      loading.value = false;
    }
  };

  const setRange = (range) => {
    if (selectedRange.value === range) return;
    selectedRange.value = range;
    fetchAnalytics();
  };

  const escapeCsvCell = (value) => {
    const str = String(value ?? '');
    if (/[",\n\r]/.test(str)) {
      return `"${str.replace(/"/g, '""')}"`;
    }
    return str;
  };

  const exportCsv = () => {
    if (typeof window === 'undefined' || typeof document === 'undefined') return;
    const metrics = performanceMetrics.value || {};
    const rows = [
      ['CandyCutz Barber Operational Report', activeRangeLabel.value],
      [],
      ['Metric', 'Value'],
      ['Total Revenue (NGN)', metrics.total_revenue ?? 0],
      ['Clients Served', metrics.clients_served ?? 0],
      ['Total Appointments', metrics.total_appointments ?? 0],
      ['Completion Rate (%)', metrics.completion_rate ?? 0],
      ['Average Rating', metrics.average_rating ?? metrics.avg_rating ?? 0],
      [],
      ['Top Services', 'Bookings', 'Revenue (NGN)'],
      ...topServices.value.map((s) => [s.name, s.count ?? s.bookings ?? 0, s.revenue ?? 0]),
      [],
      ['Appointment Status', 'Count'],
      ...statusBreakdown.value.map((item) => [item.status, item.count ?? 0]),
    ];

    const csv = rows.map((row) => row.map(escapeCsvCell).join(',')).join('\r\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.setAttribute('download', `barber-report-${selectedRange.value}-${new Date().toISOString().slice(0, 10)}.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
  };

  return {
    loading,
    error,
    showReportPreview,
    selectedRange,
    rangeOptions,
    activeRangeLabel,
    lastRefreshed,
    performanceMetrics,
    topServices,
    statusBreakdown,
    revenueTrends,
    busiestDays,
    fetchAnalytics,
    setRange,
    exportCsv,
  };
}
