import { describe, expect, it, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import BarberRefundsPage from '../pages/BarberRefundsPage.vue'

const { mockRefundApi, mockToast } = vi.hoisted(() => ({
  mockRefundApi: {
    listBarberRefunds: vi.fn(),
    respondAsBarber: vi.fn(),
  },
  mockToast: {
    success: vi.fn(),
    error: vi.fn(),
  },
}))

vi.mock('../api/refundApi', () => ({
  refundApi: mockRefundApi,
}))

vi.mock('@/core/composables/useToast', () => ({
  useToast: () => mockToast,
}))

describe('BarberRefundsPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    mockRefundApi.listBarberRefunds.mockResolvedValue({
      items: [
        {
          id: 41,
          appointment_id: 99,
          type: 'compassionate',
          reason_category: 'illness',
          reason_text: 'Fell ill on appointment morning',
          refund_amount: 10000,
          original_amount: 10000,
          refund_percentage: 100,
          status: 'pending',
          barber_recommendation: null,
          barber_note: null,
          barber_responded_at: null,
          can_barber_respond: true,
          customer: { id: 7, name: 'Test Guest' },
          appointment: { id: 99, booking_reference: 'CC-BARBER-99', service_name: 'Executive Cut' },
        },
      ],
      meta: { current_page: 1, last_page: 1, total: 1 },
      stats: { pending_input: 1, processing: 0, completed: 0, total_refunded_impact_minor: 0 },
    })
    mockRefundApi.respondAsBarber.mockResolvedValue({
      id: 41,
      barber_recommendation: 'confirm_refund',
      barber_note: 'Verified absence at chair time',
    })
  })

  it('renders chair refund requests without admin decide controls and submits barber statement', async () => {
    const wrapper = mount(BarberRefundsPage, {
      global: {
        stubs: {
          BarberLayout: { template: '<div><slot /></div>' },
        },
      },
    })
    await flushPromises()

    expect(wrapper.text()).toContain('Chair Refund Requests')
    expect(wrapper.text()).toContain('CC-BARBER-99')
    expect(wrapper.text()).not.toContain('Approve Refund')
    expect(wrapper.text()).not.toContain('Mark Transferred')

    const submitNoteBtn = wrapper.findAll('button').find((b) => b.text().includes('Submit Note'))
    expect(submitNoteBtn).toBeDefined()
    await submitNoteBtn.trigger('click')
    await flushPromises()

    await wrapper.find('select').setValue('confirm_refund')
    await wrapper.find('textarea').setValue('Verified absence at chair time')
    await wrapper.find('form').trigger('submit')
    await flushPromises()

    expect(mockRefundApi.respondAsBarber).toHaveBeenCalledWith(41, {
      barber_recommendation: 'confirm_refund',
      barber_note: 'Verified absence at chair time',
    })
    expect(mockToast.success).toHaveBeenCalled()
  })
})
