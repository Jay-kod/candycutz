import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { useToast } from '../useToast';

describe('useToast composable', () => {
  beforeEach(() => {
    vi.useFakeTimers();
    useToast().dismissAll();
  });

  afterEach(() => {
    useToast().dismissAll();
    vi.useRealTimers();
  });

  it('supports backwards-compatible string calls and auto-dismisses passive toasts', () => {
    const { toasts, success } = useToast();
    success('Profile updated', 2000);

    expect(toasts.value).toHaveLength(1);
    expect(toasts.value[0].type).toBe('success');
    expect(toasts.value[0].category).toBe('profile');
    expect(toasts.value[0].visible).toBe(true);

    vi.advanceTimersByTime(2000);
    expect(toasts.value[0].visible).toBe(false);

    vi.advanceTimersByTime(300);
    expect(toasts.value).toHaveLength(0);
  });

  it('morphs a loading toast in place into success or retryable error', () => {
    const { toasts, loading, update } = useToast();
    const retrySpy = vi.fn();

    const id = loading({ category: 'publish', message: 'Publishing hero...' });
    expect(toasts.value).toHaveLength(1);
    expect(toasts.value[0].type).toBe('loading');
    expect(toasts.value[0].persistent).toBe(true);

    update(id, {
      type: 'error',
      title: 'There is a problem',
      message: 'Network interrupted.',
      onRetry: retrySpy,
    });

    expect(toasts.value).toHaveLength(1);
    expect(toasts.value[0].id).toBe(id);
    expect(toasts.value[0].type).toBe('error');
    expect(toasts.value[0].primaryLabel).toBe('Try again');
    expect(toasts.value[0].persistent).toBe(true);
  });

  it('deduplicates rapid identical alerts and caps active alerts to 1', () => {
    const { toasts, error, success } = useToast();
    const id1 = error('Connection lost');
    const id2 = error('Connection lost');
    expect(id2).toBe(id1);
    expect(toasts.value).toHaveLength(1);

    success('Reconnected!');
    expect(toasts.value).toHaveLength(1);
    expect(toasts.value[0].type).toBe('success');
  });

  it('pauses and resumes countdown timers cleanly', () => {
    const { toasts, info, pause, resume } = useToast();
    const id = info('Catalogue refreshed', 2000);

    vi.advanceTimersByTime(1000);
    pause(id);
    expect(toasts.value[0].paused).toBe(true);

    vi.advanceTimersByTime(5000);
    expect(toasts.value[0].visible).toBe(true);

    resume(id);
    expect(toasts.value[0].paused).toBe(false);

    vi.advanceTimersByTime(1100);
    expect(toasts.value[0].visible).toBe(false);
  });

  it('runs 3-stage async tasks via run() and wires automatic retry on failure', async () => {
    const { toasts, run } = useToast();
    let attempts = 0;
    const task = vi.fn(async () => {
      attempts += 1;
      if (attempts === 1) {
        throw new Error('Offline');
      }
      return 'ok';
    });

    await expect(
      run(task, {
        category: 'publish',
        loading: 'Publishing changes...',
        success: { title: 'We are live!', message: 'Published!' },
      })
    ).rejects.toThrow('Offline');

    expect(toasts.value).toHaveLength(1);
    expect(toasts.value[0].type).toBe('error');
    expect(typeof toasts.value[0].onRetry).toBe('function');

    await toasts.value[0].onRetry();
    expect(task).toHaveBeenCalledTimes(2);
    expect(toasts.value[0].type).toBe('success');
    expect(toasts.value[0].title).toBe('We are live!');
  });
});
