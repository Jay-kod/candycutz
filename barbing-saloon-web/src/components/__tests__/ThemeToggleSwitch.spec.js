import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import ThemeToggleSwitch from '../ThemeToggleSwitch.vue';
import { setTheme, isDark, themePreference } from '@/core/composables/useTheme';

describe('ThemeToggleSwitch', () => {
  const originalStartViewTransition = document.startViewTransition;
  const originalMatchMedia = window.matchMedia;

  beforeEach(() => {
    vi.useFakeTimers();
    localStorage.clear();
    document.documentElement.classList.remove('theme-view-transitioning');
    document.startViewTransition = undefined;
    setTheme('light');
  });

  afterEach(() => {
    vi.useRealTimers();
    document.startViewTransition = originalStartViewTransition;
    window.matchMedia = originalMatchMedia;
    document.documentElement.classList.remove('theme-view-transitioning');
  });

  it('renders single switch with LIGHT and DARK states, and exactly one button', () => {
    const wrapper = mount(ThemeToggleSwitch);
    expect(wrapper.text()).toContain('LIGHT');
    expect(wrapper.text()).toContain('DARK');
    // Exactly ONE button is rendered: the toggle switch
    const buttons = wrapper.findAll('button');
    expect(buttons.length).toBe(1);
    expect(buttons[0].attributes('role')).toBe('switch');
    expect(buttons[0].attributes('aria-checked')).toBe('false');
  });

  it('toggles theme between light and dark and animates decoupled knob layers on click', async () => {
    const wrapper = mount(ThemeToggleSwitch);
    const switchBtn = wrapper.find('button[role="switch"]');
    const slider = wrapper.find('.knob-slider');
    const body = wrapper.find('.knob-body');

    expect(isDark.value).toBe(false);
    expect(slider.classes()).toContain('translate-x-[42px]');

    await switchBtn.trigger('click');
    expect(isDark.value).toBe(true);
    expect(themePreference.value).toBe('dark');
    expect(switchBtn.attributes('aria-checked')).toBe('true');
    expect(localStorage.getItem('theme')).toBe('dark');
    expect(slider.classes()).toContain('translate-x-0');
    expect(switchBtn.classes()).toContain('is-toggling');
    expect(body.classes()).toContain('is-stretching');
    expect(wrapper.find('.knob-pulse-ring').exists()).toBe(true);

    // Transient animation classes clear cleanly after duration
    await vi.advanceTimersByTimeAsync(450);
    expect(switchBtn.classes()).not.toContain('is-toggling');
    expect(body.classes()).not.toContain('is-stretching');
    expect(wrapper.find('.knob-pulse-ring').exists()).toBe(false);

    await switchBtn.trigger('click');
    expect(isDark.value).toBe(false);
    expect(themePreference.value).toBe('light');
    expect(switchBtn.attributes('aria-checked')).toBe('false');
    expect(localStorage.getItem('theme')).toBe('light');
    expect(slider.classes()).toContain('translate-x-[42px]');
  });

  it('persists light mode and updates root element attributes properly', async () => {
    const wrapper = mount(ThemeToggleSwitch);
    const switchBtn = wrapper.find('button[role="switch"]');

    // Start dark
    setTheme('dark');
    expect(isDark.value).toBe(true);

    // Toggle to light
    await switchBtn.trigger('click');
    expect(isDark.value).toBe(false);
    expect(document.documentElement.getAttribute('data-theme')).toBe('light');
    expect(document.documentElement.classList.contains('light')).toBe(true);
    expect(document.documentElement.classList.contains('dark')).toBe(false);
    expect(localStorage.getItem('theme')).toBe('light');
    expect(localStorage.getItem('vueuse-color-scheme')).toBe('light');
  });

  it('uses origin-anchored startViewTransition when supported and skips when reduced motion is requested', async () => {
    const skipTransition = vi.fn();
    let resolveFinished;
    const startViewTransition = vi.fn((cb) => {
      cb();
      return {
        skipTransition,
        finished: new Promise((resolve) => {
          resolveFinished = resolve;
        }),
      };
    });
    document.startViewTransition = startViewTransition;

    const wrapper = mount(ThemeToggleSwitch);
    const switchBtn = wrapper.find('button[role="switch"]');

    await switchBtn.trigger('click');
    expect(startViewTransition).toHaveBeenCalledTimes(1);
    expect(document.documentElement.classList.contains('theme-view-transitioning')).toBe(true);
    expect(isDark.value).toBe(true);

    // Rapid second click skips in-flight transition cleanly
    await switchBtn.trigger('click');
    expect(skipTransition).toHaveBeenCalledTimes(1);
    expect(startViewTransition).toHaveBeenCalledTimes(2);
    expect(isDark.value).toBe(false);

    resolveFinished();
    await Promise.resolve();
    await Promise.resolve();
    expect(document.documentElement.classList.contains('theme-view-transitioning')).toBe(false);

    // Reduced motion disables View Transition and transient local burst
    window.matchMedia = vi.fn().mockReturnValue({ matches: true });
    await switchBtn.trigger('click');
    expect(startViewTransition).toHaveBeenCalledTimes(2);
    expect(switchBtn.classes()).not.toContain('is-toggling');
    expect(isDark.value).toBe(true);

    wrapper.unmount();
    expect(document.documentElement.classList.contains('theme-view-transitioning')).toBe(false);
  });
});
