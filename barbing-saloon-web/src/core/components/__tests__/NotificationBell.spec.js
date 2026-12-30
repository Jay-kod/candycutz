import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { mount } from '@vue/test-utils';
import NotificationBell from '../NotificationBell.vue';

const mockPush = vi.fn();
const mockFetchNotifications = vi.fn();
const mockMarkAsRead = vi.fn();
const mockMarkAllRead = vi.fn();
const mockStartPolling = vi.fn();
const mockStopPolling = vi.fn();

vi.mock('vue-router', () => ({
  useRouter: () => ({ push: mockPush }),
  useRoute: () => ({ path: '/superadmin' }),
}));

vi.mock('@/core/composables/useNotifications', () => ({
  useNotifications: () => ({
    notifications: [
      {
        id: 1,
        title: 'Booking Completed',
        message: 'Appointment CC-TEST01 completed.',
        is_read: false,
        created_at: '2026-12-26T15:49:51Z',
        data: { booking_reference: 'CC-TEST01' },
      },
    ],
    unreadCount: 1,
    fetchNotifications: mockFetchNotifications,
    markAsRead: mockMarkAsRead,
    markAllRead: mockMarkAllRead,
    startPolling: mockStartPolling,
    stopPolling: mockStopPolling,
  }),
}));

describe('NotificationBell.vue', () => {
  const originalInnerWidth = window.innerWidth;

  beforeEach(() => {
    vi.clearAllMocks();
    document.body.innerHTML = '';
  });

  afterEach(() => {
    Object.defineProperty(window, 'innerWidth', {
      configurable: true,
      writable: true,
      value: originalInnerWidth,
    });
  });

  function mountBell(rect = { top: 8, bottom: 52, left: 220, right: 264, width: 44, height: 44 }) {
    const wrapper = mount(NotificationBell, { attachTo: document.body });
    const btn = wrapper.find('button[aria-label="View notifications"]');
    btn.element.getBoundingClientRect = () => rect;
    return { wrapper, btn };
  }

  it.each([390, 320])('centers the teleported dropdown on mobile viewport (%ipx)', async (width) => {
    Object.defineProperty(window, 'innerWidth', { configurable: true, writable: true, value: width });
    const { wrapper, btn } = mountBell({ top: 6, bottom: 50, left: width - 170, right: width - 126, width: 44, height: 44 });

    expect(btn.attributes('aria-expanded')).toBe('false');
    await btn.trigger('click');
    expect(btn.attributes('aria-expanded')).toBe('true');

    const panel = document.body.querySelector('[data-test="notification-dropdown"]');
    expect(panel).not.toBeNull();
    expect(panel.style.position).toBe('fixed');
    expect(panel.style.top).toBe('58px');
    expect(panel.style.left).toBe('50%');
    expect(panel.style.transform).toBe('translateX(-50%)');
    expect(panel.style.right).toBe('auto');

    wrapper.unmount();
  });

  it('right-aligns the teleported dropdown right below the bell icon on desktop viewports', async () => {
    Object.defineProperty(window, 'innerWidth', { configurable: true, writable: true, value: 1440 });
    const { wrapper, btn } = mountBell({ top: 18, bottom: 62, left: 1200, right: 1244, width: 44, height: 44 });

    await btn.trigger('click');

    const panel = document.body.querySelector('[data-test="notification-dropdown"]');
    expect(panel).not.toBeNull();
    expect(panel.style.position).toBe('fixed');
    expect(panel.style.top).toBe('70px');
    expect(panel.style.right).toBe('196px');
    expect(panel.style.left).toBe('auto');
    expect(panel.style.transform).toBe('none');
    expect(panel.style.width).toBe('352px');

    wrapper.unmount();
  });

  it('keeps dropdown open on inside click, attaches scroll/resize listeners only while open, and cleans up listeners', async () => {
    Object.defineProperty(window, 'innerWidth', { configurable: true, writable: true, value: 390 });
    const addWindowSpy = vi.spyOn(window, 'addEventListener');
    const removeWindowSpy = vi.spyOn(window, 'removeEventListener');
    const removeDocSpy = vi.spyOn(document, 'removeEventListener');

    const { wrapper, btn } = mountBell();
    expect(addWindowSpy).not.toHaveBeenCalledWith('resize', expect.any(Function), expect.anything());
    expect(addWindowSpy).not.toHaveBeenCalledWith('scroll', expect.any(Function), expect.anything());

    await btn.trigger('click');
    await wrapper.vm.$nextTick();

    const panel = document.body.querySelector('[data-test="notification-dropdown"]');
    expect(panel).not.toBeNull();
    expect(addWindowSpy).toHaveBeenCalledWith('resize', expect.any(Function), { passive: true });
    expect(addWindowSpy).toHaveBeenCalledWith('scroll', expect.any(Function), { passive: true, capture: true });

    panel.dispatchEvent(new MouseEvent('click', { bubbles: true }));
    await wrapper.vm.$nextTick();
    expect(document.body.querySelector('[data-test="notification-dropdown"]')).not.toBeNull();

    document.body.dispatchEvent(new MouseEvent('click', { bubbles: true }));
    await wrapper.vm.$nextTick();
    expect(document.body.querySelector('[data-test="notification-dropdown"]')).toBeNull();
    expect(removeWindowSpy).toHaveBeenCalledWith('resize', expect.any(Function));
    expect(removeWindowSpy).toHaveBeenCalledWith('scroll', expect.any(Function), true);

    await btn.trigger('click');
    await wrapper.vm.$nextTick();
    expect(document.body.querySelector('[data-test="notification-dropdown"]')).not.toBeNull();

    document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }));
    await wrapper.vm.$nextTick();
    expect(document.body.querySelector('[data-test="notification-dropdown"]')).toBeNull();

    wrapper.unmount();
    expect(mockStopPolling).toHaveBeenCalledTimes(1);
    expect(removeDocSpy).toHaveBeenCalledWith('click', expect.any(Function));
    expect(removeDocSpy).toHaveBeenCalledWith('keydown', expect.any(Function));

    addWindowSpy.mockRestore();
    removeWindowSpy.mockRestore();
    removeDocSpy.mockRestore();
  });
});
