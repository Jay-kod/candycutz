import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import BackupEmailScheduleCard from '../BackupEmailScheduleCard.vue'

describe('BackupEmailScheduleCard.vue', () => {
  const baseSchedule = {
    enabled: true,
    recipient: 'darkdev02022@gmail.com',
    default_super_admin_email: 'darkdev02022@gmail.com',
    weekly_enabled: true,
    weekly_day: 0,
    monthly_enabled: true,
    monthly_day: 1,
    time: '02:00',
    max_attachment_mb: 12,
    retention_count: 14,
    timezone: 'Africa/Lagos',
    next_weekly_run: '2027-01-03T02:00:00+01:00',
    next_monthly_run: '2027-02-01T02:00:00+01:00',
    last_delivery: {
      sent_at: '2027-01-01T19:30:00+01:00',
      cadence: 'manual',
      filename: 'candycutz_backup_2027-01-01.sql.gz.enc',
      status: 'sent_attached',
      recipient: 'darkdev02022@gmail.com',
      sha256: 'abc123def456',
      attached: true,
    },
  }

  it('renders schedule controls, crash recovery guide, and last delivery telemetry', () => {
    const wrapper = mount(BackupEmailScheduleCard, {
      props: {
        schedule: baseSchedule,
        formatTime: (iso) => iso || '—',
      },
    })

    const text = wrapper.text()
    expect(text).toContain('Automated Gmail Backup Delivery')
    expect(text).toContain('Weekly Snapshot Email')
    expect(text).toContain('Monthly Snapshot Email')
    expect(text).toContain('Attached & Delivered')
    expect(text).toContain('candycutz_backup_2027-01-01.sql.gz.enc')
    expect(text).toContain('Crash Recovery Workflow')
  })

  it('emits schedule updates, save, and emailNow actions', async () => {
    const wrapper = mount(BackupEmailScheduleCard, {
      props: {
        schedule: baseSchedule,
        formatTime: (iso) => iso || '—',
      },
    })

    await wrapper.get('[data-testid="toggle-weekly"]').trigger('click')
    expect(wrapper.emitted('update:schedule')[0][0].weekly_enabled).toBe(false)

    await wrapper.get('[data-testid="email-backup-now"]').trigger('click')
    expect(wrapper.emitted('emailNow')).toHaveLength(1)

    const saveBtn = wrapper.findAll('button').find((b) => b.text().includes('Save Schedule'))
    await saveBtn.trigger('click')
    expect(wrapper.emitted('save')).toHaveLength(1)
  })
})
