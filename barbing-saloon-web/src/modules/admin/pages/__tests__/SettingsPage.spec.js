import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { defineComponent, h } from 'vue'

const mockGet = vi.fn()
const mockPost = vi.fn()
const mockToastSuccess = vi.fn()
const mockToastError = vi.fn()
const mockToastInfo = vi.fn()

vi.mock('@/portals/admin/layouts/AdminLayout.vue', () => ({
  default: defineComponent({
    name: 'AdminLayout',
    setup(_, { slots }) {
      return () => h('div', { 'data-testid': 'admin-layout' }, slots.default?.())
    },
  }),
}))

vi.mock('@/shared/components/UserProfileCookiePreferencesCard.vue', () => ({
  default: defineComponent({
    name: 'UserProfileCookiePreferencesCard',
    setup() {
      return () => h('div', { 'data-testid': 'cookie-prefs' })
    },
  }),
}))

vi.mock('@/shared/api/client', () => ({
  default: {
    get: (...args) => mockGet(...args),
    post: (...args) => mockPost(...args),
  },
}))

vi.mock('@/core/composables/useToast', () => ({
  useToast: () => ({
    success: mockToastSuccess,
    error: mockToastError,
    info: mockToastInfo,
  }),
}))

import SettingsPage from '../SettingsPage.vue'

describe('Admin SettingsPage.vue', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    mockGet.mockResolvedValue({
      data: {
        data: {
          saloon_name: 'CandyCutz',
          tagline: 'Premium cuts. Clean finish.',
          about_teaser_text: 'Welcome to CandyCutz, where precision meets style.',
          bank_name: 'Zenith Bank',
          account_name: 'Candy Cutz Luxury Grooming',
          account_number: '1012345678',
          social_tiktok: 'https://www.tiktok.com/@candycutz7',
        },
      },
    })
    mockPost.mockResolvedValue({ data: { success: true } })
  })

  it('pre-populates General & Business fields from existing legacy settings and saves only edits', async () => {
    const wrapper = mount(SettingsPage)
    await flushPromises()

    expect(mockGet).toHaveBeenCalledWith('/admin/settings')

    const siteNameInput = wrapper.find('[data-test="setting-input-site_name"]')
    const brandNameInput = wrapper.find('[data-test="setting-input-brand_name"]')
    const taglineInput = wrapper.find('[data-test="setting-input-brand_tagline"]')
    const currencyInput = wrapper.find('[data-test="setting-input-currency"]')
    const timezoneInput = wrapper.find('[data-test="setting-input-timezone"]')
    const textarea = wrapper.find('[data-test="setting-input-site_description"]')

    expect(siteNameInput.element.value).toBe('CandyCutz')
    expect(brandNameInput.element.value).toBe('CandyCutz')
    expect(taglineInput.element.value).toBe('Premium cuts. Clean finish.')
    expect(currencyInput.element.value).toBe('NGN')
    expect(timezoneInput.element.value).toBe('Africa/Lagos')
    expect(textarea.element.value).toBe('Welcome to CandyCutz, where precision meets style.')

    // Starts clean (Save button disabled)
    const saveBtn = wrapper.findAll('button').find((b) => b.text().includes('Save Configuration'))
    expect(saveBtn).toBeTruthy()
    expect(saveBtn.attributes('disabled')).toBeDefined()

    // Edit platform/salon name and description
    await siteNameInput.setValue('CandyCutz Studio')
    await textarea.setValue('Luxury barbering lounge in Keffi.')

    expect(saveBtn.attributes('disabled')).toBeUndefined()
    await saveBtn.trigger('click')
    await flushPromises()

    expect(mockPost).toHaveBeenCalledWith('/admin/settings', {
      settings: {
        site_name: 'CandyCutz Studio',
        site_description: 'Luxury barbering lounge in Keffi.',
      },
    })
    expect(mockToastSuccess).toHaveBeenCalled()
  })
})
