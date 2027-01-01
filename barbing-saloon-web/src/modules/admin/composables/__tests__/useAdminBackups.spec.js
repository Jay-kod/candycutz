import { beforeEach, describe, expect, it, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import { defineComponent, h } from 'vue'
import { useAdminBackups } from '../useAdminBackups'
import client from '@/shared/api/client'

vi.mock('@/shared/api/client', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
    put: vi.fn(),
  },
}))

const toast = vi.hoisted(() => ({
  success: vi.fn(),
  error: vi.fn(),
  info: vi.fn(),
}))

vi.mock('@/core/composables/useToast', () => ({
  useToast: () => toast,
}))

describe('useAdminBackups', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    client.get.mockImplementation((url) => {
      if (url === '/admin/system/backups/email-schedule') {
        return Promise.resolve({
          data: {
            data: {
              enabled: true,
              recipient: 'super@gmail.com',
              weekly_enabled: true,
              weekly_day: 0,
              monthly_enabled: true,
              monthly_day: 1,
              time: '02:00',
              max_attachment_mb: 12,
              retention_count: 14,
              last_delivery: {},
            },
          },
        })
      }
      return Promise.resolve({
        data: {
          data: {
            backups: [],
            total_count: 0,
          },
        },
      })
    })
  })

  it('adds a generated snapshot to the list after creation', async () => {
    let backups
    let createBackup
    const wrapper = mount(defineComponent({
      setup() {
        const state = useAdminBackups()
        backups = state.backups
        createBackup = state.createBackup
        return () => h('div')
      },
    }))

    await flushPromises()

    const snapshot = {
      filename: 'candycutz_backup_2026-11-27_194500_123456.sqlite',
      size_bytes: 1024,
      size_formatted: '1 KB',
      created_at: '2026-11-27T18:45:00Z',
    }
    client.post.mockResolvedValueOnce({ data: { data: snapshot } })
    client.get.mockResolvedValueOnce({
      data: {
        data: {
          backups: [{ ...snapshot, extension: 'sqlite', is_valid: true }],
          total_count: 1,
        },
      },
    })

    await createBackup()

    expect(client.post).toHaveBeenCalledWith('/admin/system/backups', {})
    expect(backups.value).toEqual([
      expect.objectContaining({
        filename: snapshot.filename,
        extension: 'sqlite',
        is_valid: true,
      }),
    ])

    wrapper.unmount()
  })

  it('saves email schedule preferences and triggers email-now dispatch', async () => {
    let saveEmailSchedule
    let sendBackupEmailNow
    let emailSchedule

    const wrapper = mount(defineComponent({
      setup() {
        const state = useAdminBackups()
        saveEmailSchedule = state.saveEmailSchedule
        sendBackupEmailNow = state.sendBackupEmailNow
        emailSchedule = state.emailSchedule
        return () => h('div')
      },
    }))

    await flushPromises()

    client.put.mockResolvedValueOnce({
      data: {
        data: {
          ...emailSchedule.value,
          recipient: 'updated@gmail.com',
          weekly_day: 5,
        },
      },
    })

    await saveEmailSchedule()
    expect(client.put).toHaveBeenCalledWith('/admin/system/backups/email-schedule', expect.objectContaining({
      enabled: true,
      weekly_enabled: true,
      monthly_enabled: true,
    }))
    expect(emailSchedule.value.recipient).toBe('updated@gmail.com')

    client.post.mockResolvedValueOnce({
      data: {
        data: {
          filename: 'candycutz_backup_2027-01-01.sql.gz.enc',
          recipient: 'updated@gmail.com',
          attached: true,
        },
      },
    })

    const sent = await sendBackupEmailNow()
    expect(client.post).toHaveBeenCalledWith('/admin/system/backups/email-now', {
      cadence: 'manual',
      recipient: 'updated@gmail.com',
    })
    expect(sent?.filename).toBe('candycutz_backup_2027-01-01.sql.gz.enc')

    wrapper.unmount()
  })
})
