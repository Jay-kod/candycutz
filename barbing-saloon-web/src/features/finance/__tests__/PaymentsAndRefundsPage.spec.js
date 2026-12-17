import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { createRouter, createMemoryHistory } from 'vue-router';
import { createPinia, setActivePinia } from 'pinia';
import PaymentsAndRefundsPage from '../pages/PaymentsAndRefundsPage.vue';
import { financeApi } from '../api/financeApi';
import { refundApi } from '@/features/refunds/api/refundApi';

vi.mock('../api/financeApi', () => ({
  financeApi: {
    getOverview: vi.fn(),
    listPayments: vi.fn(),
    getPayment: vi.fn(),
    verifyPayment: vi.fn(),
    rejectPayment: vi.fn(),
    reverifyPayment: vi.fn(),
    refundPayment: vi.fn(),
    reassignBarber: vi.fn(),
    reconcileGateway: vi.fn(),
    listWebhooks: vi.fn(),
    replayWebhook: vi.fn(),
    listBarbers: vi.fn(),
    fetchReceiptBlob: vi.fn(),
  },
}));

vi.mock('@/features/refunds/api/refundApi', () => ({
  refundApi: {
    listAdminRefunds: vi.fn(),
    getAdminPolicy: vi.fn(),
    updateAdminPolicy: vi.fn(),
    decideRefund: vi.fn(),
    completeManualRefund: vi.fn(),
    fetchEvidenceBlob: vi.fn(),
  },
}));

const cleanCompletedPayment = {
  id: 11,
  reference: 'WI-20261217-001-ABCD',
  provider: 'venue',
  payment_method: 'cash',
  status: 'successful',
  gateway_sync_state: 'verified_venue',
  session_state: 'session_completed',
  session_label: 'Session Completed',
  has_issue: false,
  issue_type: null,
  issue_detail: null,
  can_refund: false,
  service_amount: 5000,
  gateway_fee: 0,
  total_paid: 5000,
  refunded_amount: 0,
  net_amount: 5000,
  is_walk_in: true,
  walk_in_counter: '#001',
  customer: { name: 'CUS/WALK-IN/2026-12-17/10:00 #001' },
  appointment: { booking_reference: 'CC-WALK1', service: { name: 'Low Fade' }, barber: { name: 'Marcus' }, appointment_date: '2026-12-17' },
};

const noShowPayment = {
  id: 12,
  reference: 'PS-NOSHOW-999',
  provider: 'paystack',
  payment_method: 'card',
  status: 'successful',
  gateway_sync_state: 'verified_gateway',
  session_state: 'has_issue',
  session_label: 'No-Show Recorded',
  has_issue: true,
  issue_type: 'no_show',
  issue_detail: 'Client did not arrive within grace window.',
  can_refund: true,
  service_amount: 8000,
  gateway_fee: 220,
  total_paid: 8220,
  refunded_amount: 0,
  net_amount: 8000,
  is_walk_in: false,
  customer: { name: 'Tunde Client' },
  appointment: { booking_reference: 'CC-NS99', service: { name: 'Skin Fade' }, barber: { name: 'Marcus' }, appointment_date: '2026-12-17' },
};

describe('PaymentsAndRefundsPage.vue', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    vi.clearAllMocks();

    financeApi.getOverview.mockResolvedValue({
      data: {
        data: {
          connections: {
            database: { status: 'connected', latency_ms: 4 },
            paystack: { configured: true, mode: 'test', circuit_state: 'closed', reachable: true, latency_ms: 45, balance_ngn: 120000, status_label: 'Test Connected' },
            webhooks: { failed_count: 0, processed_24h: 8 },
            manual_transfer_auto_confirm: false,
          },
          kpis: {
            gross_collected: 50000,
            gateway_fees: 750,
            service_principal: 49250,
            total_refunded: 5000,
            pending_refund_amount: 0,
            net_salon_revenue: 44250,
            walk_in_revenue: 15000,
            online_revenue: 29250,
          },
          queues: {
            awaiting_verification: 1,
            pending_gateway: 1,
            pending_refunds: 0,
            processing_manual_refunds: 0,
            failed_webhooks: 0,
            unpaid_walk_ins_today: 1,
          },
          outcomes: {
            session_completed: 1,
            scheduled_clean: 0,
            has_issue: 1,
            refunded: 0,
          },
          synced_at: '2026-12-17T12:00:00Z',
        },
      },
    });

    financeApi.listPayments.mockResolvedValue({
      data: {
        data: {
          current_page: 1,
          last_page: 1,
          total: 2,
          data: [cleanCompletedPayment, noShowPayment],
        },
      },
    });

    financeApi.getPayment.mockImplementation((id) => {
      return Promise.resolve({
        data: { data: id === 12 ? noShowPayment : cleanCompletedPayment },
      });
    });

    financeApi.listWebhooks.mockResolvedValue({ data: { data: { current_page: 1, last_page: 1, total: 0, data: [] } } });
    financeApi.listBarbers.mockResolvedValue({ data: { data: [] } });
    financeApi.reconcileGateway.mockResolvedValue({ data: { data: { checked_payments: 1, confirmed_payments: 1, checked_refunds: 0, completed_refunds: 0 } } });
    refundApi.listAdminRefunds.mockResolvedValue({ items: [], meta: { current_page: 1, last_page: 1, total: 0 }, stats: {} });
  });

  it('separates completed sessions from issue/no-show rows and hides Refund button when session completed cleanly', async () => {
    const router = createRouter({
      history: createMemoryHistory(),
      routes: [
        { path: '/admin/payments', component: PaymentsAndRefundsPage },
        { path: '/admin/bank-details', component: { template: '<div />' } },
        { path: '/admin/refunds', component: { template: '<div />' } },
      ],
    });
    await router.push('/admin/payments');
    await router.isReady();

    const wrapper = mount(PaymentsAndRefundsPage, {
      global: {
        plugins: [router],
        stubs: {
          AdminLayout: { template: '<div><slot /></div>' },
          SuperAdminLayout: { template: '<div><slot /></div>' },
        },
      },
    });

    await flushPromises();

    expect(wrapper.text()).toContain('Payments & Refunds Monitor');
    expect(wrapper.text()).toContain('Session Completed');
    expect(wrapper.text()).toContain('No-Show Recorded');
    expect(wrapper.text()).toContain('CUS/WALK-IN/2026-12-17/10:00 #001');

    // Inspect clean completed row -> Refund box must NOT render
    const rows = wrapper.findAll('tbody tr');
    await rows[0].trigger('click');
    await flushPromises();
    expect(wrapper.text()).toContain('Refund actions are disabled for completed clean bookings');
    expect(wrapper.text()).not.toContain('Issue Refund (Protected by 2FA Step-Up)');

    // Inspect No-Show row -> Refund box MUST render
    await rows[1].trigger('click');
    await flushPromises();
    expect(wrapper.text()).toContain('No-Show Recorded');
    expect(wrapper.text()).toContain('Client did not arrive within grace window.');
    expect(wrapper.text()).toContain('Issue Refund (Protected by 2FA Step-Up)');

    const reconcileBtn = wrapper.findAll('button').find((b) => b.text().includes('Reconcile Pending with Paystack'));
    await reconcileBtn.trigger('click');
    await flushPromises();
    expect(financeApi.reconcileGateway).toHaveBeenCalledTimes(1);
  });
});
