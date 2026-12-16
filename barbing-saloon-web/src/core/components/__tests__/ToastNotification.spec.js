import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { mount } from '@vue/test-utils';
import ToastNotification from '../ToastNotification.vue';
import { useToast } from '../../composables/useToast';

describe('ToastNotification.vue', () => {
  beforeEach(() => {
    useToast().dismissAll();
  });

  afterEach(() => {
    useToast().dismissAll();
  });

  it('renders mobile-only floating card styling and compact desktop classes for light & dark mode', async () => {
    const wrapper = mount(ToastNotification, { attachTo: document.body });
    const { show } = useToast();

    show({
      type: 'success',
      category: 'publish',
      title: 'We are live!',
      message: 'The changes have been published and are now live.',
      actionLabel: 'View live',
      onAction: vi.fn(),
    });

    await wrapper.vm.$nextTick();

    const card = document.body.querySelector('[data-testid="toast-card"]');
    const backdrop = document.body.querySelector('[data-testid="mobile-alert-backdrop"]');
    expect(card).not.toBeNull();
    expect(backdrop).not.toBeNull();

    // Backdrop is strictly mobile-only (md:hidden)
    expect(backdrop.className).toContain('md:hidden');

    // Card uses super-rounded mobile styling and switches to compact desktop layout at md:
    expect(card.className).toContain('rounded-[28px]');
    expect(card.className).toContain('md:rounded-2xl');
    expect(card.className).toContain('bg-white');
    expect(card.className).toContain('dark:bg-[#14151B]');
    expect(card.textContent).toContain('We are live!');
    expect(card.textContent).toContain('View live');

    wrapper.unmount();
  });

  it('invokes onRetry when tapping Try again pill and dismisses on Close pill', async () => {
    const wrapper = mount(ToastNotification, { attachTo: document.body });
    const { show, toasts } = useToast();
    const retrySpy = vi.fn();

    show({
      type: 'error',
      category: 'network',
      title: 'There is a problem',
      message: 'Please ensure you are connected to the internet and try again.',
      onRetry: retrySpy,
    });

    await wrapper.vm.$nextTick();

    const retryBtn = document.body.querySelector('[data-testid="toast-primary-btn"]');
    expect(retryBtn).not.toBeNull();
    expect(retryBtn.textContent).toContain('Try again');
    retryBtn.click();
    expect(retrySpy).toHaveBeenCalledTimes(1);

    const closeBtn = document.body.querySelector('[data-testid="toast-close-btn"]');
    expect(closeBtn).not.toBeNull();
    closeBtn.click();
    await wrapper.vm.$nextTick();
    expect(toasts.value[0]?.visible).toBe(false);

    wrapper.unmount();
  });

  it('renders loading spinner pill without a Close button while in progress', async () => {
    const wrapper = mount(ToastNotification, { attachTo: document.body });
    const { loading } = useToast();

    loading({
      category: 'booking',
      message: 'Securing your appointment slot...',
      loadingLabel: 'Booking...',
    });

    await wrapper.vm.$nextTick();

    const card = document.body.querySelector('[data-testid="toast-card"]');
    expect(card).not.toBeNull();
    expect(card.textContent).toContain('Securing your appointment slot...');
    expect(card.textContent).toContain('Booking...');
    expect(document.body.querySelector('[data-testid="toast-close-btn"]')).toBeNull();

    wrapper.unmount();
  });
});
