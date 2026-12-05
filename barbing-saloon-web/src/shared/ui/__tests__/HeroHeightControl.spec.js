import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import HeroHeightControl from '../HeroHeightControl.vue';

describe('HeroHeightControl', () => {
  it('renders page defaults, slider, numeric input, and page presets', () => {
    const wrapper = mount(HeroHeightControl, {
      props: {
        modelValue: 100,
        inputId: 'privacy-hero-height',
      },
    });

    expect(wrapper.text()).toContain('Header Height');
    expect(wrapper.text()).toContain('100vh (Default)');
    expect(wrapper.find('#privacy-hero-height').element.value).toBe('100');
    expect(wrapper.find('input[type="range"]').element.value).toBe('100');

    const presetButtons = wrapper.findAll('button');
    expect(presetButtons.map((btn) => btn.text())).toEqual([
      '35vh',
      '50vh',
      '65vh',
      '80vh',
      '100vh (Default)',
    ]);
  });

  it('renders home presets when isHome is true', () => {
    const wrapper = mount(HeroHeightControl, {
      props: {
        modelValue: 110,
        isHome: true,
      },
    });

    const presetButtons = wrapper.findAll('button');
    expect(presetButtons.map((btn) => btn.text())).toEqual([
      '65vh',
      '80vh',
      '95vh',
      '110vh (Default)',
      '120vh',
    ]);
  });

  it('emits update:modelValue when clicking presets, sliding range, or changing number input', async () => {
    const wrapper = mount(HeroHeightControl, {
      props: {
        modelValue: 100,
        inputId: 'terms-hero-height',
      },
    });

    const fiftyBtn = wrapper.findAll('button').find((btn) => btn.text() === '50vh');
    await fiftyBtn.trigger('click');
    expect(wrapper.emitted('update:modelValue')[0]).toEqual([50]);

    const range = wrapper.find('input[type="range"]');
    await range.setValue('75');
    expect(wrapper.emitted('update:modelValue')[1]).toEqual([75]);

    const numberInput = wrapper.find('#terms-hero-height');
    await numberInput.setValue('64');
    expect(wrapper.emitted('update:modelValue')[2]).toEqual([64]);

    await numberInput.setValue('10');
    await numberInput.trigger('blur');
    expect(wrapper.emitted('update:modelValue')[3]).toEqual([25]);

    await numberInput.setValue('999');
    await numberInput.trigger('keydown.enter');
    expect(wrapper.emitted('update:modelValue')[4]).toEqual([120]);
  });

  it('respects custom min and max props when clamping input', async () => {
    const wrapper = mount(HeroHeightControl, {
      props: {
        modelValue: 50,
        min: 40,
        max: 90,
        inputId: 'custom-bounds-height',
      },
    });

    const input = wrapper.find('#custom-bounds-height');
    await input.setValue('10');
    await input.trigger('blur');
    expect(wrapper.emitted('update:modelValue')[0]).toEqual([40]);
  });

  it('supports semantic theme tone styling classes', () => {
    const wrapper = mount(HeroHeightControl, {
      props: {
        modelValue: 80,
        tone: 'theme',
      },
    });

    expect(wrapper.html()).toContain('border-theme-border');
    expect(wrapper.html()).toContain('text-theme-muted');
  });

  it('defaults to adaptive theme tone with progress meter gradient and active preset highlight', () => {
    const wrapper = mount(HeroHeightControl, {
      props: {
        modelValue: 80,
      },
    });

    expect(wrapper.html()).toContain('border-theme-border');
    expect(wrapper.text()).toContain('25vh (Compact)');
    expect(wrapper.text()).toContain('Default: 100vh');
    expect(wrapper.text()).toContain('120vh (Tall)');

    const rangeStyle = wrapper.find('input[type="range"]').attributes('style');
    expect(rangeStyle).toContain('#FF6700');

    const activeBtn = wrapper.findAll('button').find((btn) => btn.text() === '80vh');
    expect(activeBtn.attributes('aria-pressed')).toBe('true');
    expect(activeBtn.classes()).toContain('bg-admin');
    expect(activeBtn.classes()).toContain('text-white');
  });
});
