import { describe, it, expect, vi, beforeEach } from 'vitest'
import { resetNotifications, useNotifications } from '../useNotifications'
import { getLabelForType, getIconColorForType, getBgColorForType } from '../../components/notifications/notificationUtils'
import api from '@/shared/api/client'

vi.mock('@/shared/api/client', () => ({
  default: {
    get: vi.fn(),
    patch: vi.fn(),
    delete: vi.fn(),
  },
}))

describe('useNotifications composable', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    sessionStorage.setItem('candycutz_auth_token', 'mock-token')
  })

  it('initializes with reactive state and exposes helper methods', () => {
    const { notifications, unreadCount, isLoading, markAsRead, markAllRead, deleteNotification } = useNotifications()

    expect(Array.isArray(notifications.value)).toBe(true)
    expect(typeof unreadCount.value).toBe('number')
    expect(typeof isLoading.value).toBe('boolean')
    expect(typeof markAsRead).toBe('function')
    expect(typeof markAllRead).toBe('function')
    expect(typeof deleteNotification).toBe('function')
  })

  it('fetches notifications and synchronizes unread count', async () => {
    api.get.mockResolvedValueOnce({
      data: {
        success: true,
        data: [
          { id: 101, title: 'Booking Confirmed', type: 'booking_created', is_read: false },
          { id: 102, title: 'Payment Confirmed', type: 'payment_verified', is_read: true },
        ],
      },
    })

    const { notifications, unreadCount, fetchNotifications } = useNotifications()
    await fetchNotifications()

    expect(notifications.value).toHaveLength(2)
    expect(unreadCount.value).toBe(1)
    expect(api.get).toHaveBeenCalledWith('/v1/notifications')
  })

  it('optimistically marks a notification as read and decrements unread count', async () => {
    api.patch.mockResolvedValueOnce({ data: { success: true } })

    const { notifications, unreadCount, markAsRead } = useNotifications()
    notifications.value = [
      { id: 201, title: 'Test 1', is_read: false },
      { id: 202, title: 'Test 2', is_read: false },
    ]
    unreadCount.value = 2

    await markAsRead(201)

    expect(notifications.value.find((n) => n.id === 201).is_read).toBe(true)
    expect(unreadCount.value).toBe(1)
    expect(api.patch).toHaveBeenCalledWith('/v1/notifications/201/read')
  })

  it('optimistically marks all notifications as read', async () => {
    api.patch.mockResolvedValueOnce({ data: { success: true } })

    const { notifications, unreadCount, markAllRead } = useNotifications()
    notifications.value = [
      { id: 301, title: 'Test 1', is_read: false },
      { id: 302, title: 'Test 2', is_read: false },
    ]
    unreadCount.value = 2

    await markAllRead()

    expect(notifications.value.every((n) => n.is_read)).toBe(true)
    expect(unreadCount.value).toBe(0)
    expect(api.patch).toHaveBeenCalledWith('/v1/notifications/read-all')
  })

  it('optimistically deletes notification and updates unread count', async () => {
    api.delete.mockResolvedValueOnce({ data: { success: true } })

    const { notifications, unreadCount, deleteNotification } = useNotifications()
    notifications.value = [
      { id: 401, title: 'Test 1', is_read: false },
      { id: 402, title: 'Test 2', is_read: true },
    ]
    unreadCount.value = 1

    await deleteNotification(401)

    expect(notifications.value).toHaveLength(1)
    expect(notifications.value[0].id).toBe(402)
    expect(unreadCount.value).toBe(0)
    expect(api.delete).toHaveBeenCalledWith('/v1/notifications/401')
  })

  it('optimistically clears all notifications and calls DELETE /v1/notifications', async () => {
    api.delete.mockResolvedValueOnce({ data: { success: true } })

    const { notifications, unreadCount, clearAll } = useNotifications()
    notifications.value = [
      { id: 451, title: 'Test 1', is_read: false },
      { id: 452, title: 'Test 2', is_read: true },
    ]
    unreadCount.value = 1

    await clearAll()

    expect(notifications.value).toHaveLength(0)
    expect(unreadCount.value).toBe(0)
    expect(api.delete).toHaveBeenCalledWith('/v1/notifications')
  })

  it('resets notifications state upon resetNotifications call', () => {
    const { notifications, unreadCount, resetNotifications } = useNotifications()
    notifications.value = [
      { id: 501, title: 'Previous User Notif', is_read: false },
    ]
    unreadCount.value = 1

    resetNotifications()

    expect(notifications.value).toHaveLength(0)
    expect(unreadCount.value).toBe(0)
  })

  it('continues short-polling with an explicit zero SSE cursor', async () => {
    vi.useFakeTimers()
    api.get.mockResolvedValue({ data: { data: { count: 0 } } })

    const makeStreamResponse = () => {
      const chunks = [
        { value: new TextEncoder().encode('id: 0\n: ping\n\n'), done: false },
        { value: undefined, done: true },
      ]

      return {
        ok: true,
        body: {
          getReader: () => ({
            read: vi.fn().mockImplementation(() => Promise.resolve(chunks.shift())),
          }),
        },
      }
    }

    const fetchMock = vi.fn().mockImplementation(() => Promise.resolve(makeStreamResponse()))
    vi.stubGlobal('fetch', fetchMock)
    const { startPolling, stopPolling } = useNotifications()

    try {
      startPolling()
      await Promise.resolve()
      await Promise.resolve()
      await Promise.resolve()
      await vi.advanceTimersByTimeAsync(2000)

      expect(fetchMock).toHaveBeenCalledTimes(2)
      expect(fetchMock.mock.calls[1][0]).toContain('/notifications/stream?last_event_id=0')
      expect(fetchMock.mock.calls[1][1].headers['Last-Event-ID']).toBe('0')
    } finally {
      stopPolling()
      resetNotifications()
      vi.unstubAllGlobals()
      vi.useRealTimers()
    }
  })

  it('aborts active SSE stream when tab becomes hidden and resumes when visible', async () => {
    vi.useFakeTimers()
    api.get.mockResolvedValue({ data: { data: { count: 0 } } })

    const signals = []
    const fetchMock = vi.fn().mockImplementation((_url, options) => {
      signals.push(options.signal)
      return new Promise((_resolve, reject) => {
        options.signal.addEventListener('abort', () => {
          const err = new Error('Aborted')
          err.name = 'AbortError'
          reject(err)
        })
      })
    })
    vi.stubGlobal('fetch', fetchMock)

    const originalHidden = Object.getOwnPropertyDescriptor(document, 'hidden')
    let isHidden = false
    Object.defineProperty(document, 'hidden', {
      configurable: true,
      get: () => isHidden,
    })

    const { startPolling, stopPolling } = useNotifications()

    try {
      startPolling()
      await Promise.resolve()

      expect(fetchMock).toHaveBeenCalledTimes(1)
      expect(signals[0].aborted).toBe(false)

      // Hide tab: active SSE stream must be aborted immediately and must not reconnect while hidden.
      isHidden = true
      document.dispatchEvent(new Event('visibilitychange'))
      await Promise.resolve()

      expect(signals[0].aborted).toBe(true)

      await vi.advanceTimersByTimeAsync(15000)
      expect(fetchMock).toHaveBeenCalledTimes(1)

      // Return to tab: SSE stream reconnects.
      isHidden = false
      document.dispatchEvent(new Event('visibilitychange'))
      await Promise.resolve()

      expect(fetchMock).toHaveBeenCalledTimes(2)
    } finally {
      stopPolling()
      resetNotifications()
      if (originalHidden) {
        Object.defineProperty(document, 'hidden', originalHidden)
      } else {
        delete document.hidden
      }
      vi.unstubAllGlobals()
      vi.useRealTimers()
    }
  })
})

describe('notificationUtils mapping', () => {
  it('correctly maps labels for multi-party booking and payment event types', () => {
    expect(getLabelForType('booking_created')).toBe('New Booking')
    expect(getLabelForType('booking_approved')).toBe('Approved')
    expect(getLabelForType('booking_cancelled')).toBe('Cancelled')
    expect(getLabelForType('booking_completed')).toBe('Completed')
    expect(getLabelForType('booking_no_show')).toBe('No-Show')
    expect(getLabelForType('payment_verified')).toBe('Confirmed')
    expect(getLabelForType('payment_failed')).toBe('Failed')
  })

  it('assigns danger styles to cancelled and failed events', () => {
    expect(getIconColorForType('booking_cancelled')).toContain('color-danger')
    expect(getBgColorForType('booking_cancelled')).toContain('red')
    expect(getIconColorForType('payment_failed')).toContain('color-danger')
    expect(getBgColorForType('payment_failed')).toContain('red')
  })

  it('assigns positive emerald styles to completed and verified events', () => {
    expect(getIconColorForType('booking_completed')).toContain('emerald')
    expect(getBgColorForType('booking_completed')).toContain('emerald')
    expect(getIconColorForType('payment_verified')).toContain('emerald')
    expect(getBgColorForType('payment_verified')).toContain('emerald')
  })
})

