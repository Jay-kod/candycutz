import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h, withDirectives } from 'vue';
import { mount } from '@vue/test-utils';
import { vMagnetic, vSpotlight, vTilt } from '../directives';

describe('pointer motion directives', () => {
  let originalMatchMedia;
  let originalRequestAnimationFrame;
  let originalCancelAnimationFrame;
  let frameCallback;

  beforeEach(() => {
    originalMatchMedia = window.matchMedia;
    originalRequestAnimationFrame = window.requestAnimationFrame;
    originalCancelAnimationFrame = window.cancelAnimationFrame;
    frameCallback = null;

    window.matchMedia = vi.fn((query) => ({
      matches: query === '(hover: hover) and (pointer: fine)',
      addEventListener: vi.fn(),
      removeEventListener: vi.fn(),
    }));
    window.requestAnimationFrame = vi.fn((callback) => {
      frameCallback = callback;
      return 1;
    });
    window.cancelAnimationFrame = vi.fn();
  });

  afterEach(() => {
    window.matchMedia = originalMatchMedia;
    window.requestAnimationFrame = originalRequestAnimationFrame;
    window.cancelAnimationFrame = originalCancelAnimationFrame;
  });

  const mountDirective = (directive, value = true) => mount(defineComponent({
    setup() {
      return () => withDirectives(h('button', { class: 'motion-target' }), [[directive, value]]);
    },
  }), { attachTo: document.body });

  const pointerEvent = (type, x, y, pointerType = 'mouse') => {
    const event = new MouseEvent(type, { bubbles: true, clientX: x, clientY: y });
    Object.defineProperty(event, 'pointerType', { value: pointerType });
    return event;
  };

  it('pulls a nearby magnetic target and eases it back when the pointer leaves range', () => {
    const wrapper = mountDirective(vMagnetic);
    const target = wrapper.find('.motion-target').element;
    vi.spyOn(target, 'getBoundingClientRect').mockReturnValue({
      left: 50, top: 50, width: 100, height: 100,
    });

    window.dispatchEvent(pointerEvent('pointermove', 120, 100));
    frameCallback(16);
    expect(target.style.getPropertyValue('--motion-magnetic-x')).toBe('15px');
    expect(target.classList.contains('motion-magnetic-active')).toBe(true);

    window.dispatchEvent(pointerEvent('pointermove', 300, 300));
    frameCallback(32);
    expect(target.style.getPropertyValue('--motion-magnetic-x')).toBe('0px');
    expect(target.classList.contains('motion-magnetic-active')).toBe(false);

    wrapper.unmount();
    expect(target.classList.contains('motion-magnetic')).toBe(false);
  });

  it('measures magnetic pull from the resting position instead of chasing its own translation', () => {
    const wrapper = mountDirective(vMagnetic);
    const target = wrapper.find('.motion-target').element;
    const restingRect = { left: 50, top: 50, width: 100, height: 100 };
    const getRect = vi.spyOn(target, 'getBoundingClientRect').mockImplementation(() => {
      const x = Number.parseFloat(target.style.getPropertyValue('--motion-magnetic-x')) || 0;
      const y = Number.parseFloat(target.style.getPropertyValue('--motion-magnetic-y')) || 0;
      return { ...restingRect, left: restingRect.left + x, top: restingRect.top + y };
    });
    const originalGetComputedStyle = window.getComputedStyle;
    const getComputedStyle = vi.spyOn(window, 'getComputedStyle').mockImplementation((element) => {
      if (element !== target) return originalGetComputedStyle.call(window, element);
      const x = target.style.getPropertyValue('--motion-magnetic-x') || '0px';
      const y = target.style.getPropertyValue('--motion-magnetic-y') || '0px';
      return { translate: `${x} ${y}` };
    });

    window.dispatchEvent(pointerEvent('pointermove', 120, 100));
    frameCallback(16);
    window.dispatchEvent(pointerEvent('pointermove', 120, 100));
    frameCallback(32);

    expect(target.style.getPropertyValue('--motion-magnetic-x')).toBe('15px');
    getRect.mockRestore();
    getComputedStyle.mockRestore();
    wrapper.unmount();
  });

  it('updates spotlight coordinates and resets them on pointer leave', () => {
    const wrapper = mountDirective(vSpotlight);
    const target = wrapper.find('.motion-target').element;
    vi.spyOn(target, 'getBoundingClientRect').mockReturnValue({
      left: 50, top: 70, width: 100, height: 100,
    });

    target.dispatchEvent(pointerEvent('pointermove', 75, 90));
    frameCallback(16);
    expect(target.style.getPropertyValue('--mx')).toBe('25px');
    expect(target.style.getPropertyValue('--my')).toBe('20px');
    expect(target.classList.contains('motion-spotlight-active')).toBe(true);

    target.dispatchEvent(pointerEvent('pointerleave', 200, 200));
    expect(target.style.getPropertyValue('--mx')).toBe('');
    expect(target.classList.contains('motion-spotlight-active')).toBe(false);
    wrapper.unmount();
  });

  it('limits tilt to configured angles and disables pointer motion for reduced-motion users', () => {
    const wrapper = mountDirective(vTilt, { maxX: 4, maxY: 2 });
    const target = wrapper.find('.motion-target').element;
    vi.spyOn(target, 'getBoundingClientRect').mockReturnValue({
      left: 0, top: 0, width: 100, height: 100,
    });

    target.dispatchEvent(pointerEvent('pointermove', 100, 0));
    frameCallback(16);
    expect(target.style.getPropertyValue('--motion-tilt-x')).toBe('4.00deg');
    expect(target.style.getPropertyValue('--motion-tilt-y')).toBe('2.00deg');
    wrapper.unmount();

    window.matchMedia = vi.fn((query) => ({
      matches: query === '(prefers-reduced-motion: reduce)',
      addEventListener: vi.fn(),
      removeEventListener: vi.fn(),
    }));
    const reducedWrapper = mountDirective(vTilt);
    const reducedTarget = reducedWrapper.find('.motion-target').element;
    expect(reducedTarget.classList.contains('motion-tilt')).toBe(false);
    reducedWrapper.unmount();
  });

  it('does not activate magnetic motion for touch pointer events', () => {
    const wrapper = mountDirective(vMagnetic);
    window.dispatchEvent(pointerEvent('pointermove', 100, 100, 'touch'));
    expect(window.requestAnimationFrame).not.toHaveBeenCalled();
    wrapper.unmount();
  });
});
