import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import BackupCreateModal from '../BackupCreateModal.vue'

describe('BackupCreateModal.vue', () => {
  it('uses an automatic date-and-time filename instead of asking for a custom name', () => {
    const wrapper = mount(BackupCreateModal, {
      props: {
        show: true,
        creating: false,
      },
      global: {
        stubs: {
          Teleport: true,
        },
      },
    })

    expect(wrapper.text()).toContain('Automatic filename')
    expect(wrapper.text()).toContain('current date and time')
    expect(wrapper.find('input').exists()).toBe(false)
  })
})
