import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { defineComponent, h } from 'vue'

const mockGet = vi.fn()
const mockPost = vi.fn()
const mockPatch = vi.fn()
const mockDelete = vi.fn()
const mockToastSuccess = vi.fn()
const mockToastError = vi.fn()
const routeState = { path: '/superadmin/system-errors', query: {} }

vi.mock('vue-router', async (importOriginal) => {
  const actual = await importOriginal()
  return {
    ...actual,
    useRoute: () => routeState,
    RouterLink: defineComponent({
      props: ['to'],
      setup(props, { slots }) {
        return () => h('a', { href: typeof props.to === 'string' ? props.to : '' }, slots.default?.())
      },
    }),
  }
})

vi.mock('@/portals/admin/layouts/AdminLayout.vue', () => ({
  default: defineComponent({
    name: 'AdminLayout',
    setup(_, { slots }) {
      return () => h('div', { 'data-testid': 'admin-layout' }, slots.default?.())
    },
  }),
}))

vi.mock('@/shared/api/client', () => ({
  default: {
    get: (...args) => mockGet(...args),
    post: (...args) => mockPost(...args),
    patch: (...args) => mockPatch(...args),
    delete: (...args) => mockDelete(...args),
  },
}))

vi.mock('@/core/composables/useToast', () => ({
  useToast: () => ({
    success: mockToastSuccess,
    error: mockToastError,
  }),
}))

import SystemErrorsPage from '../SystemErrorsPage.vue'

function makePaginatedPayload() {
  return {
    data: {
      success: true,
      data: [
        {
          id: 11,
          error_code: 'ERR_GATEWAY_TIMEOUT',
          severity: 'critical',
          status: 'open',
          category: 'payment',
          sample_message: 'Paystack API timeout after 10s',
          exception_class: 'RuntimeException',
          occurrences: 7,
          last_seen_at: '2026-12-30T15:00:00Z',
          triage: {
            group_type: 'system',
            actionability: 'auto_fixable',
            actionability_label: 'Auto-Fixable',
            can_remediate: true,
            remediation_action: 'fix_payment',
            remediation_label: 'Reset Paystack & Reconcile',
            operator_hint: 'Resets Paystack breaker.',
            honest_note: 'Resets Paystack breaker and reconciles pending payments.',
          },
        },
        {
          id: 12,
          error_code: 'ERR_MAIL_RATE',
          severity: 'warning',
          status: 'open',
          category: 'mail',
          sample_message: 'Brevo temporary rate limit',
          exception_class: 'RuntimeException',
          occurrences: 2,
          last_seen_at: '2026-12-30T14:55:00Z',
          triage: {
            group_type: 'system',
            actionability: 'auto_fixable',
            actionability_label: 'Auto-Fixable',
            can_remediate: true,
            remediation_action: 'fix_mail',
            remediation_label: 'Reset Mail & Retry Queue',
          },
        },
      ],
      meta: {
        current_page: 1,
        last_page: 1,
        per_page: 15,
        total: 2,
        summary: {
          total: 5,
          open: 3,
          critical: 1,
          acknowledged: 1,
          resolved: 1,
          failed_jobs_count: 1,
          system_bugs_open: 2,
          rate_limit_open: 1,
          user_events_open: 0,
          auto_fixable_open: 2,
        },
        rate_limit_spikes: [
          {
            group_id: 45,
            error_code: 'RATE_LIMITED',
            actor_label: 'John Burst (john@candycutz.com)',
            user_role: 'customer',
            method: 'GET',
            route_uri: 'api/v1/customer/dashboard',
            limit: 120,
            hits_window: 6,
            probable_cause: 'polling_or_refresh_loop',
            why_it_happened: 'Rapid GET requests from John Burst exceeded 120 req/min.',
            recommended_action: 'Check open tabs and clear cooldown.',
          },
        ],
        failed_jobs: [
          {
            id: 99,
            queue: 'default',
            command_name: 'OptimizeUploadedImageJob',
            error_summary: 'RuntimeException: GD timeout',
            failed_at: '2026-12-30 14:40:00',
          },
        ],
      },
    },
  }
}

describe('SystemErrorsPage.vue', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    routeState.path = '/superadmin/system-errors'
    routeState.query = {}
    mockGet.mockResolvedValue(makePaginatedPayload())
    mockPatch.mockResolvedValue({ data: { success: true } })
    mockPost.mockResolvedValue({ data: { success: true, message: 'Updated cleanly', data: { updated_count: 3 } } })
    mockDelete.mockResolvedValue({ data: { success: true, message: 'Queue cleared' } })
  })

  it('parses ApiResponse::paginated payload, shows DB-wide KPI summary, and renders failed queue jobs', async () => {
    const wrapper = mount(SystemErrorsPage)
    await flushPromises()

    expect(mockGet).toHaveBeenCalledWith('/admin/system/errors', { params: { page: 1 } })
    expect(wrapper.text()).toContain('ERR_GATEWAY_TIMEOUT')
    expect(wrapper.text()).toContain('ERR_MAIL_RATE')
    expect(wrapper.text()).toContain('Resolve All Open (3)')
    expect(wrapper.text()).toContain('1-Click Operations Auto-Fix')
    expect(wrapper.text()).toContain('Dead-Letter Failed Queue Jobs (1)')
    expect(wrapper.text()).toContain('OptimizeUploadedImageJob')
  })

  it('supports inline Resolve and Resolve All Open actions cleanly', async () => {
    const wrapper = mount(SystemErrorsPage)
    await flushPromises()

    const resolveBtn = wrapper.findAll('button').find((b) => b.text().trim() === 'Resolve')
    expect(resolveBtn).toBeTruthy()
    await resolveBtn.trigger('click')
    await flushPromises()

    expect(mockPatch).toHaveBeenCalledWith('/admin/system/errors/11', {
      status: 'resolved',
      resolution_note: 'Resolved directly from incident triage list.',
    })

    const resolveAllBtn = wrapper.findAll('button').find((b) => b.text().includes('Resolve All Open'))
    expect(resolveAllBtn).toBeTruthy()
    await resolveAllBtn.trigger('click')
    await flushPromises()

    expect(mockPost).toHaveBeenCalledWith('/admin/system/errors/bulk-update', {
      status: 'resolved',
      all_open: true,
    })
  })

  it('supports retrying and clearing failed queue jobs', async () => {
    const wrapper = mount(SystemErrorsPage)
    await flushPromises()

    const retryAllBtn = wrapper.findAll('button').find((b) => b.text().includes('Retry All Jobs'))
    await retryAllBtn.trigger('click')
    await flushPromises()
    expect(mockPost).toHaveBeenCalledWith('/admin/system/failed-jobs/retry-all')

    const clearQueueBtn = wrapper.findAll('button').find((b) => b.text().includes('Clear Queue'))
    await clearQueueBtn.trigger('click')
    await flushPromises()
    expect(mockDelete).toHaveBeenCalledWith('/admin/system/failed-jobs')
  })

  it('renders traffic spikes, classification tabs, contextual remediation buttons, and full drawer forensics', async () => {
    document.body.innerHTML = ''
    mockGet.mockImplementation((url) => {
      if (url === '/admin/system/errors/11') {
        return Promise.resolve({
          data: {
            data: {
              group: makePaginatedPayload().data.data[0],
              events: [
                {
                  id: 501,
                  severity: 'error',
                  http_status: 429,
                  method: 'GET',
                  url_redacted: 'https://api.candycutz.com/api/v1/customer/dashboard',
                  file: 'app/Http/Middleware/RequestContextMiddleware.php',
                  line: 30,
                  message: 'Rapid GET requests triggered limit',
                  request_id: 'req_spike_123',
                  occurred_at: '2026-12-30T15:00:00Z',
                  user: { id: 7, name: 'John Burst', email: 'john@candycutz.com', role: 'customer' },
                  role: 'customer',
                  trace: '#0 app/Support/Errors/RateLimitForensicsService.php:40',
                  context: {
                    rate_limit: {
                      actor_label: 'John Burst (john@candycutz.com)',
                      probable_cause: 'polling_or_refresh_loop',
                      burst_count_5m: 6,
                      retry_after_seconds: 42,
                      masked_ip: '102.89.14.*',
                      why_it_happened: 'Too many open tabs polling dashboard.',
                      recommended_action: 'Safe to clear cooldown once verified.',
                    },
                  },
                },
              ],
            },
          },
        })
      }
      return Promise.resolve(makePaginatedPayload())
    })
    mockPost.mockResolvedValue({
      data: {
        data: {
          ok: true,
          resolved: true,
          action: 'fix_payment',
          message: 'Paystack circuit breaker reset and reconciled.',
        },
      },
    })

    const wrapper = mount(SystemErrorsPage, { attachTo: document.body })
    await flushPromises()

    // Traffic spikes panel displays WHO / WHAT / WHY
    const spikesPanel = wrapper.find('[data-test="rate-limit-spikes-panel"]')
    expect(spikesPanel.exists()).toBe(true)
    expect(spikesPanel.text()).toContain('John Burst (john@candycutz.com)')
    expect(spikesPanel.text()).toContain('polling_or_refresh_loop')
    expect(spikesPanel.text()).toContain('6x blocked')

    // Inline Fix & Verify button triggers real remediation endpoint
    const remediateBtn = wrapper.find('[data-test="remediate-error-btn"]')
    expect(remediateBtn.text()).toContain('Reset Paystack & Reconcile')
    await remediateBtn.trigger('click')
    await flushPromises()
    expect(mockPost).toHaveBeenCalledWith('/admin/system/errors/11/remediate')

    // Switch classification tab passes group_type query
    await wrapper.find('[data-test="group-tab-rate_limit"]').trigger('click')
    await flushPromises()
    expect(mockGet).toHaveBeenLastCalledWith('/admin/system/errors', {
      params: { page: 1, group_type: 'rate_limit' },
    })

    // Drawer displays actor, trace, rate-limit WHO/WHAT/WHY box & remediation action
    const inspectBtn = wrapper.findAll('button').find((b) => b.text().trim() === 'Inspect')
    await inspectBtn.trigger('click')
    await flushPromises()

    const bodyText = document.body.textContent
    expect(bodyText).toContain('John Burst (john@candycutz.com)')
    expect(bodyText).toContain('app/Support/Errors/RateLimitForensicsService.php:40')
    expect(bodyText).toContain('Too many open tabs polling dashboard.')
    expect(document.body.querySelector('[data-test="drawer-remediate-btn"]')).not.toBeNull()

    wrapper.unmount()
  })
})
