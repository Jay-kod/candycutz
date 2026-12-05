import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';
import { mount } from '@vue/test-utils';
import { useNativeScroll } from '../useNativeScroll';

describe('useNativeScroll', () => {
  let api;
  let currentY;
  let frameCallback;
  let originalMatchMedia;
  let originalRequestAnimationFrame;
  let originalCancelAnimationFrame;
  let originalScrollTo;
  let originalScrollHeight;
  let originalInnerHeight;
  let originalScrollY;

  beforeEach(() => {
    api = null;
    currentY = 0;
    frameCallback = null;
    originalMatchMedia = window.matchMedia;
    originalRequestAnimationFrame = window.requestAnimationFrame;
    originalCancelAnimationFrame = window.cancelAnimationFrame;
    originalScrollTo = window.scrollTo;
    originalScrollHeight = Object.getOwnPropertyDescriptor(document.documentElement, 'scrollHeight');
    originalInnerHeight = Object.getOwnPropertyDescriptor(window, 'innerHeight');
    originalScrollY = Object.getOwnPropertyDescriptor(window, 'scrollY');

    Object.defineProperty(document.documentElement, 'scrollHeight', {
      configurable: true,
      value: 2000,
    });
    Object.defineProperty(window, 'innerHeight', { configurable: true, value: 1000 });
    Object.defineProperty(window, 'scrollY', {
      configurable: true,
      get: () => currentY,
    });
    window.matchMedia = vi.fn(() => ({
      matches: false,
      addEventListener: vi.fn(),
      removeEventListener: vi.fn(),
    }));
    window.requestAnimationFrame = vi.fn((callback) => {
      frameCallback = callback;
      return 1;
    });
    window.cancelAnimationFrame = vi.fn();
    window.scrollTo = vi.fn();
  });

  afterEach(() => {
    window.matchMedia = originalMatchMedia;
    window.requestAnimationFrame = originalRequestAnimationFrame;
    window.cancelAnimationFrame = originalCancelAnimationFrame;
    window.scrollTo = originalScrollTo;
    if (originalScrollHeight) {
      Object.defineProperty(document.documentElement, 'scrollHeight', originalScrollHeight);
    } else {
      delete document.documentElement.scrollHeight;
    }
    if (originalInnerHeight) Object.defineProperty(window, 'innerHeight', originalInnerHeight);
    if (originalScrollY) Object.defineProperty(window, 'scrollY', originalScrollY);
    document.documentElement.classList.remove('public-scroll-locked');
  });

  it('tracks native scroll in a passive animation frame and restores scroll locks on teardown', () => {
    const wrapper = mount(defineComponent({
      setup() {
        api = useNativeScroll();
        return () => h('div');
      },
    }));

    currentY = 500;
    window.dispatchEvent(new Event('scroll'));
    frameCallback(16);
    expect(api.scrollY.value).toBe(500);
    expect(api.progress.value).toBe(0.5);

    api.pause();
    expect(document.documentElement.classList.contains('public-scroll-locked')).toBe(true);
    api.resume();
    expect(document.documentElement.classList.contains('public-scroll-locked')).toBe(false);

    api.scrollToTop(false);
    expect(window.scrollTo).toHaveBeenLastCalledWith({ top: 0, behavior: 'smooth' });

    const scheduledFrames = window.requestAnimationFrame.mock.calls.length;
    wrapper.unmount();
    window.dispatchEvent(new Event('scroll'));
    expect(window.requestAnimationFrame).toHaveBeenCalledTimes(scheduledFrames);
    expect(window.cancelAnimationFrame).not.toHaveBeenCalled();
  });

  it('uses immediate scrolling when reduced motion is enabled', () => {
    window.matchMedia = vi.fn(() => ({
      matches: true,
      addEventListener: vi.fn(),
      removeEventListener: vi.fn(),
    }));
    const wrapper = mount(defineComponent({
      setup() {
        api = useNativeScroll();
        return () => h('div');
      },
    }));

    api.scrollToTop(false);
    expect(window.scrollTo).toHaveBeenLastCalledWith({ top: 0, behavior: 'auto' });
    wrapper.unmount();
  });
});
