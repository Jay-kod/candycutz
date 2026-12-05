import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { defineComponent, h, ref } from 'vue';
import { mount } from '@vue/test-utils';
import { useScrollReveal } from '../useScrollReveal';

describe('useScrollReveal', () => {
  let observedElements;
  let observerCallback;
  let disconnectSpy;
  let unobserveSpy;
  let originalIO;
  let originalMatchMedia;

  beforeEach(() => {
    observedElements = [];
    disconnectSpy = vi.fn();
    unobserveSpy = vi.fn();
    originalIO = globalThis.IntersectionObserver;
    originalMatchMedia = window.matchMedia;

    window.matchMedia = vi.fn().mockImplementation((query) => ({
      matches: false,
      media: query,
      addEventListener: vi.fn(),
      removeEventListener: vi.fn(),
    }));

    globalThis.IntersectionObserver = vi.fn(function (cb) {
      observerCallback = cb;
      return {
        observe: (el) => observedElements.push(el),
        unobserve: unobserveSpy,
        disconnect: disconnectSpy,
      };
    });
  });

  afterEach(() => {
    globalThis.IntersectionObserver = originalIO;
    window.matchMedia = originalMatchMedia;
  });

  it('observes [data-reveal] elements and reveals them with row-aware stagger', async () => {
    const TestComp = defineComponent({
      setup() {
        const rootRef = ref(null);
        useScrollReveal(rootRef);
        return () =>
          h('div', { ref: rootRef }, [
            h('div', { 'data-reveal': 'mask', class: 'first' }),
            h('div', { 'data-reveal': 'scale', class: 'second' }),
            h('div', { 'data-reveal': 'scale', 'data-reveal-delay': '250', class: 'third' }),
          ]);
      },
    });

    const wrapper = mount(TestComp, { attachTo: document.body });
    await wrapper.vm.$nextTick();

    expect(observedElements).toHaveLength(3);
    expect(observedElements[0].hasAttribute('data-motion-pending')).toBe(true);

    observerCallback([
      { target: observedElements[0], isIntersecting: true, boundingClientRect: { top: 100, left: 0 } },
      { target: observedElements[1], isIntersecting: true, boundingClientRect: { top: 100, left: 200 } },
      { target: observedElements[2], isIntersecting: true, boundingClientRect: { top: 100, left: 400 } },
    ]);

    expect(observedElements[0].classList.contains('revealed')).toBe(true);
    expect(observedElements[0].hasAttribute('data-motion-pending')).toBe(false);
    expect(observedElements[1].classList.contains('revealed')).toBe(true);
    expect(observedElements[1].style.getPropertyValue('--reveal-delay')).toBe('90ms');
    expect(observedElements[2].style.getPropertyValue('--reveal-delay')).toBe('250ms');

    // Reveals play once per node and do not reset when scrolling back.
    observerCallback([
      { target: observedElements[1], isIntersecting: false, boundingClientRect: { top: (window.innerHeight || 800) + 120, left: 200 } },
    ]);
    expect(observedElements[1].classList.contains('revealed')).toBe(true);

    wrapper.unmount();
    expect(disconnectSpy).toHaveBeenCalled();
  });

  it('reveals elements immediately without observer when prefers-reduced-motion is enabled', async () => {
    window.matchMedia = vi.fn().mockImplementation((query) => ({
      matches: query === '(prefers-reduced-motion: reduce)',
      media: query,
      addEventListener: vi.fn(),
      removeEventListener: vi.fn(),
    }));

    const TestComp = defineComponent({
      setup() {
        const rootRef = ref(null);
        useScrollReveal(rootRef);
        return () =>
          h('div', { ref: rootRef }, [
            h('div', { 'data-reveal': 'image' }),
          ]);
      },
    });

    const wrapper = mount(TestComp, { attachTo: document.body });
    await wrapper.vm.$nextTick();

    const el = wrapper.find('[data-reveal]').element;
    expect(el.classList.contains('revealed')).toBe(true);
    expect(observedElements).toHaveLength(0);

    wrapper.unmount();
  });

  it('picks up dynamically added [data-reveal] elements on init()', async () => {
    const showDynamic = ref(false);

    const TestComp = defineComponent({
      setup() {
        const rootRef = ref(null);
        const { init } = useScrollReveal(rootRef);
        return { rootRef, showDynamic, init };
      },
      template: `
        <div ref="rootRef">
          <div data-reveal>Static</div>
          <div v-if="showDynamic" data-reveal="scale" class="dynamic-card">Dynamic</div>
        </div>
      `,
    });

    const wrapper = mount(TestComp, { attachTo: document.body });
    await wrapper.vm.$nextTick();
    expect(observedElements).toHaveLength(1);

    showDynamic.value = true;
    await wrapper.vm.$nextTick();
    wrapper.vm.init();
    await wrapper.vm.$nextTick();

    expect(observedElements.some((el) => el.classList.contains('dynamic-card'))).toBe(true);
    wrapper.unmount();
  });

  it('reveals all content when IntersectionObserver is unavailable', async () => {
    globalThis.IntersectionObserver = undefined;

    const TestComp = defineComponent({
      setup() {
        useScrollReveal();
        return () => h('div', { 'data-reveal': 'scale', class: 'fallback' });
      },
    });

    const wrapper = mount(TestComp, { attachTo: document.body });
    await wrapper.vm.$nextTick();

    expect(wrapper.find('.fallback').classes()).toContain('revealed');
    expect(wrapper.find('.fallback').attributes('data-motion-pending')).toBeUndefined();
    wrapper.unmount();
  });
});
