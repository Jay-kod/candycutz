import { describe, expect, it, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import StepUpAuthModal from '../StepUpAuthModal.vue'
import {
  stepUpState,
  requestStepUpVerification,
  cancelStepUpVerification,
  getActiveStepUpToken,
  clearStepUpToken,
} from '@/core/security/stepUpStore'

const { mockAuthApi } = vi.hoisted(() => ({
  mockAuthApi: {
    requestStepUpOtp: vi.fn(),
    verifyStepUp: vi.fn(),
  },
}))

vi.mock('@/shared/api/old_authApi', () => ({
  authApi: mockAuthApi,
}))

describe('StepUpAuthModal & stepUpStore', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    cancelStepUpVerification()
    clearStepUpToken()
  })

  it('requests OTP on open, submits 2FA verification, and resolves in-memory step-up token', async () => {
    mockAuthApi.requestStepUpOtp.mockResolvedValue({
      data: {
        data: {
          masked_email: 'ad***@candycutz.com',
          mail_configured: true,
          password_fallback_allowed: true,
        },
      },
    })
    mockAuthApi.verifyStepUp.mockResolvedValue({
      data: {
        data: {
          step_up_token: 'stepup-token-abc123',
          expires_in: 600,
        },
      },
    })

    const wrapper = mount(StepUpAuthModal, {
      global: {
        stubs: {
          Teleport: true,
        },
      },
    })

    const tokenPromise = requestStepUpVerification('Verify before approving refund.')
    await flushPromises()

    expect(mockAuthApi.requestStepUpOtp).toHaveBeenCalledTimes(1)
    expect(wrapper.text()).toContain('Verify Sensitive Action')
    expect(wrapper.text()).toContain('ad***@candycutz.com')

    await wrapper.find('#step-up-otp-input').setValue('654321')
    await wrapper.find('form').trigger('submit')
    await flushPromises()

    expect(mockAuthApi.verifyStepUp).toHaveBeenCalledWith({ code: '654321' })
    await expect(tokenPromise).resolves.toBe('stepup-token-abc123')
    expect(getActiveStepUpToken()).toBe('stepup-token-abc123')
    expect(stepUpState.isOpen).toBe(false)
  })
})
