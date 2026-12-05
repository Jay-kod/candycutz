import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import BackToTop from '../BackToTop.vue';

vi.mock('vue-router', () => ({
  useRoute: () => ({ path: '/' }),
}));

describe('BackToTop', () => {
  let currentY;
  let frameCallback;
  let originalRequestAnimationFrame;
  let originalCancelAnimationFrame;
  let originalScrollHeight;
  let originalInnerHeight;
  let originalScrollY;

  beforeEach(() => {
    currentY = 0;
    frameCallback = null;
    originalRequestAnimationFrame = window.requestAnimationFrame;
    originalCancelAnimationFrame = window.cancelAnimationFrame;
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
    window.requestAnimationFrame = vi.fn((callback) => {
      frameCallback = callback;
      return 1;
    });
    window.cancelAnimationFrame = vi.fn();
  });

  afterEach(() => {
    window.requestAnimationFrame = originalRequestAnimationFrame;
    window.cancelAnimationFrame = originalCancelAnimationFrame;
    if (originalScrollHeight) {
      Object.defineProperty(document.documentElement, 'scrollHeight', originalScrollHeight);
    } else {
      delete document.documentElement.scrollHeight;
    }
    if (originalInnerHeight) Object.defineProperty(window, 'innerHeight', originalInnerHeight);
    if (originalScrollY) Object.defineProperty(window, 'scrollY', originalScrollY);
  });

  it('appears only after 400px of scrolling', async () => {
    const wrapper = mount(BackToTop, { attachTo: document.body });
    const button = wrapper.find('button');

    currentY = 400;
    window.dispatchEvent(new Event('scroll'));
    frameCallback(16);
    await wrapper.vm.$nextTick();
    expect(button.isVisible()).toBe(false);

    currentY = 401;
    window.dispatchEvent(new Event('scroll'));
    frameCallback(32);
    await wrapper.vm.$nextTick();
    expect(button.isVisible()).toBe(true);
    expect(button.attributes('aria-label')).toBe('Back to top');

    wrapper.unmount();
  });
});
