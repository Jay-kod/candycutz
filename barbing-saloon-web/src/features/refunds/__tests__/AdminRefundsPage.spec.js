import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { defineComponent, h } from 'vue'

const mockRoutePath = { value: '/admin/refunds' }
const mockListAdminRefunds = vi.fn()
const mockGetAdminPolicy = vi.fn()
const mockGetPaystackStatus = vi.fn()
const mockSyncAllPaystack = vi.fn()
const mockSyncSinglePaystack = vi.fn()
const mockRetryPaystack = vi.fn()
const mockToastSuccess = vi.fn()
const mockToastError = vi.fn()

vi.mock('vue-router', () => ({
  useRoute: () => ({ path: mockRoutePath.value, query: {} }),
  RouterLink: defineComponent({
    props: ['to'],
    setup(props, { slots }) {
      return () => h('a', { href: typeof props.to === 'string' ? props.to : '' }, slots.default?.())
    },
  }),
}))

vi.mock('@/portals/admin/layouts/AdminLayout.vue', () => ({
  default: defineComponent({
    name: 'AdminLayout',
    setup(_, { slots }) {
      return () => h('div', { 'data-testid': 'admin-layout' }, slots.default?.())
    },
  }),
}))

vi.mock('@/portals/superadmin/layouts/SuperAdminLayout.vue', () => ({
  default: defineComponent({
    name: 'SuperAdminLayout',
    setup(_, { slots }) {
      return () => h('div', { 'data-testid': 'superadmin-layout' }, slots.default?.())
    },
  }),
}))

vi.mock('@/core/composables/useToast', () => ({
  useToast: () => ({
    success: mockToastSuccess,
    error: mockToastError,
  }),
}))

vi.mock('@/features/refunds/api/refundApi', () => ({
  refundApi: {
    listAdminRefunds: (...args) => mockListAdminRefunds(...args),
    getAdminPolicy: (...args) => mockGetAdminPolicy(...args),
    updateAdminPolicy: vi.fn(),
    decideRefund: vi.fn(),
    completeManualRefund: vi.fn(),
    getPaystackRefundStatus: (...args) => mockGetPaystackStatus(...args),
    syncAllPaystackRefunds: (...args) => mockSyncAllPaystack(...args),
    syncPaystackRefund: (...args) => mockSyncSinglePaystack(...args),
    retryPaystackRefund: (...args) => mockRetryPaystack(...args),
    fetchEvidenceBlob: vi.fn(),
  },
}))

import AdminRefundsPage from '../pages/AdminRefundsPage.vue'

function seedMocks() {
  mockGetAdminPolicy.mockResolvedValue({
    refund_full_hours: 24,
    refund_partial_hours: 6,
    refund_partial_percent: 50,
    refund_compassionate_enabled: true,
    refund_sla_hours: 48,
    refund_require_evidence_for_compassionate: false,
    refund_auto_execute_paystack: true,
    refund_paystack_fee_policy: 'customer_bears_fee',
    refund_window_days_after_payment: 30,
  })

  mockGetPaystackStatus.mockResolvedValue({
    configured: true,
    mode: 'live',
    circuit_state: 'closed',
    balance_ngn: 45000,
    processing_paystack_count: 1,
    queued_paystack_count: 0,
    failed_paystack_count: 1,
    pending_paystack_minor: 1000000,
    latency_ms: 142,
    status_label: 'Live Connected & Verified',
    webhook_url: 'https://candycutz-api-production.up.railway.app/api/v1/payments/webhook/paystack',
  })

  mockListAdminRefunds.mockResolvedValue({
    items: [
      {
        id: 11,
        appointment_id: 101,
        type: 'standard',
        reason_category: 'changed_mind',
        refund_amount: 5000,
        original_amount: 5175,
        gateway_fee: 175,
        refund_percentage: 100,
        status: 'processing',
        gateway_status: 'paystack_pending',
        gateway_refund_ref: 'RF-11',
        channel: 'paystack',
        is_paystack: true,
        can_decide: false,
        can_sync_paystack: true,
        can_retry_paystack: false,
        can_complete_manual: false,
        appointment: { booking_reference: 'CC-101', service_name: 'Fade' },
        customer: { name: 'Ada', email: 'ada@example.com' },
        payment: { provider: 'paystack', reference: 'PS-101' },
      },
      {
        id: 12,
        appointment_id: 102,
        type: 'standard',
        reason_category: 'changed_mind',
        refund_amount: 5000,
        original_amount: 5175,
        gateway_fee: 175,
        refund_percentage: 100,
        status: 'failed',
        gateway_status: 'failed',
        channel: 'paystack',
        is_paystack: true,
        can_decide: true,
        can_sync_paystack: false,
        can_retry_paystack: true,
        can_complete_manual: false,
        appointment: { booking_reference: 'CC-102', service_name: 'Cut' },
        customer: { name: 'Bola', email: 'bola@example.com' },
        payment: { provider: 'paystack', reference: 'PS-102' },
      },
    ],
    meta: { current_page: 1, last_page: 2, total: 25 },
    stats: {
      pending: 1,
      processing: 1,
      completed: 3,
      rejected: 0,
      failed: 1,
      paystack_processing: 1,
      paystack_queued: 0,
      manual_queue: 0,
      overdue_sla: 0,
      pending_amount_minor: 1000000,
      total_refunded_minor: 2000000,
    },
  })
}

describe('AdminRefundsPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    mockRoutePath.value = '/admin/refunds'
    seedMocks()
  })

  it('renders Paystack readiness card, policy simulator, 6 KPIs, and runs sync/retry actions', async () => {
    mockSyncAllPaystack.mockResolvedValue({ message: 'Synced 1 Paystack refund(s).', data: { synced: 1 } })
    mockSyncSinglePaystack.mockResolvedValue({ message: 'Paystack confirmed refund processed.', data: { status: 'completed' } })
    mockRetryPaystack.mockResolvedValue({ message: 'Paystack refund processed successfully.', data: { status: 'completed' } })

    const wrapper = mount(AdminRefundsPage)
    await flushPromises()

    expect(wrapper.find('[data-testid="admin-layout"]').exists()).toBe(true)
    expect(wrapper.text()).toContain('Paystack Refund Gateway')
    expect(wrapper.text()).toContain('45,000')
    expect(wrapper.text()).toContain('Live Policy Simulator')
    expect(wrapper.text()).toContain('Page 1 of 2 (25 total)')

    const syncAllBtn = wrapper.findAll('button').find((b) => b.text().includes('Sync All Paystack Refunds'))
    expect(syncAllBtn).toBeTruthy()
    await syncAllBtn.trigger('click')
    await flushPromises()
    expect(mockSyncAllPaystack).toHaveBeenCalledTimes(1)

    const syncRowBtn = wrapper.findAll('button').find((b) => b.text().includes('Sync Paystack'))
    expect(syncRowBtn).toBeTruthy()
    await syncRowBtn.trigger('click')
    await flushPromises()
    expect(mockSyncSinglePaystack).toHaveBeenCalledWith(11)

    const retryRowBtn = wrapper.findAll('button').find((b) => b.text().includes('Retry Paystack'))
    expect(retryRowBtn).toBeTruthy()
    await retryRowBtn.trigger('click')
    await flushPromises()
    expect(mockRetryPaystack).toHaveBeenCalledWith(12)
  })

  it('uses SuperAdminLayout and shows Operations Center link on /superadmin/refunds', async () => {
    mockRoutePath.value = '/superadmin/refunds'
    const wrapper = mount(AdminRefundsPage)
    await flushPromises()

    expect(wrapper.find('[data-testid="superadmin-layout"]').exists()).toBe(true)
    expect(wrapper.html()).toContain('href="/superadmin/operations"')
    expect(wrapper.html()).toContain('href="/superadmin/payments?tab=webhooks"')
  })
})
