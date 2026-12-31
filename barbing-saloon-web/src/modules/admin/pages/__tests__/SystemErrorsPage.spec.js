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
        },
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
})
