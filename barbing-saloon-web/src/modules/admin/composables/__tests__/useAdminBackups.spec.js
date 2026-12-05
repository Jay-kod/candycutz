import { beforeEach, describe, expect, it, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import { defineComponent, h } from 'vue'
import { useAdminBackups } from '../useAdminBackups'
import client from '@/shared/api/client'

vi.mock('@/shared/api/client', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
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
    client.get.mockResolvedValue({
      data: {
        data: {
          backups: [],
          total_count: 0,
        },
      },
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
})
