import { describe, expect, it, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import BarberCta from '../BarberCta.vue';

describe('BarberCta', () => {
  const mountCta = (props = {}) => mount(BarberCta, {
    props,
    global: {
      stubs: {
        RouterLink: {
          props: ['to'],
          template: '<a><slot /></a>',
        },
      },
    },
  });

  it('renders a single colored headline followed by two supporting lines', () => {
    const wrapper = mountCta({
      titlePartOne: 'Fresh Cut.',
      titlePartTwo: 'Zero Stress.',
      titleColorOrder: 'first-white',
      subtitle: 'Pick a barber and book your style.',
      caption: 'Premium grooming, made simple.',
    });

    expect(wrapper.find('h1').text().replace(/\u00a0/g, ' ')).toBe('Fresh Cut. Zero Stress.');
    expect(wrapper.find('.barber-cta__title-white').text()).toBe('Fresh Cut.');
    expect(wrapper.find('.barber-cta__title-gold').text()).toBe('Zero Stress.');
    expect(wrapper.find('.barber-cta__subtitle').text()).toBe('Pick a barber and book your style.');
    expect(wrapper.find('.barber-cta__caption').text()).toBe('Premium grooming, made simple.');
    expect(wrapper.find('.barber-cta__actions').element.previousElementSibling).toBe(wrapper.find('.barber-cta__caption').element);
    expect(wrapper.find('h1').classes()).toContain('whitespace-nowrap');
  });

  it('supports the reverse white and gold headline order', () => {
    const wrapper = mountCta({
      titlePartOne: 'Fresh Cut.',
      titlePartTwo: 'Zero Stress.',
      titleColorOrder: 'first-gold',
    });

    const titleParts = wrapper.find('h1').element.children;
    expect(titleParts[0].classList.contains('barber-cta__title-gold')).toBe(true);
    expect(titleParts[1].classList.contains('barber-cta__title-white')).toBe(true);
  });

  it('splits a legacy headline into two colored phrases', () => {
    const wrapper = mountCta({ title: 'Fresh Cut. Zero Stress.' });

    expect(wrapper.find('.barber-cta__title-white').text()).toBe('Fresh Cut.');
    expect(wrapper.find('.barber-cta__title-gold').text()).toBe('Zero Stress.');
  });
  it('defaults gold overlay opacity to 45% when not specified', () => {
    const wrapper = mountCta();
    const shade = wrapper.find('.barber-cta__shade');
    expect(shade.attributes('style')).toContain('opacity: 0.45');
  });

  it('applies custom gold overlay opacity from props', () => {
    const wrapper = mountCta({ overlayOpacity: 70 });
    const shade = wrapper.find('.barber-cta__shade');
    expect(shade.attributes('style')).toContain('opacity: 0.7');
  });

  it('adds barber-cta--has-image class when background image is present and hides broken photo on error', async () => {
    const wrapper = mountCta({ backgroundImage: 'https://example.com/shop.jpg' });
    expect(wrapper.find('section').classes()).toContain('barber-cta--has-image');

    await wrapper.find('.barber-cta__lcp-img').trigger('error');
    expect(wrapper.find('section').classes()).not.toContain('barber-cta--has-image');
    expect(wrapper.find('.barber-cta__photo').exists()).toBe(false);

    await wrapper.setProps({ backgroundImage: 'https://example.com/shop-2.jpg' });
    expect(wrapper.find('.barber-cta__photo').exists()).toBe(true);
  });

  it('renders the hero gradient pattern layer', () => {
    const wrapper = mountCta();
    expect(wrapper.find('.barber-cta__gradient').exists()).toBe(true);
  });

  it('applies custom overlay color gradient from props', () => {
    const wrapper = mountCta({ overlayColor: '#059669' });
    const shade = wrapper.find('.barber-cta__shade');
    expect(shade.attributes('style')).toContain('radial-gradient');
    expect(shade.attributes('style')).toContain('5, 150, 105');
  });

  it('defaults --barber-cta-height CSS variable to 110 and clamps custom heroHeight', () => {
    const defaultWrapper = mountCta();
    expect(defaultWrapper.find('section').attributes('style')).toContain('--barber-cta-height: 110');

    const customWrapper = mountCta({ heroHeight: 80 });
    expect(customWrapper.find('section').attributes('style')).toContain('--barber-cta-height: 80');

    const lowWrapper = mountCta({ heroHeight: 10 });
    expect(lowWrapper.find('section').attributes('style')).toContain('--barber-cta-height: 25');

    const highWrapper = mountCta({ heroHeight: 200 });
    expect(highWrapper.find('section').attributes('style')).toContain('--barber-cta-height: 120');
  });

  it('adds short-height class and hides scroll indicator below 80vh to prevent button overlap', () => {
    const defaultWrapper = mountCta({ heroHeight: 110 });
    expect(defaultWrapper.find('section').classes()).not.toContain('barber-cta--short');
    expect(defaultWrapper.find('.barber-cta__scroll-indicator').exists()).toBe(true);

    const shortWrapper = mountCta({ heroHeight: 65 });
    expect(shortWrapper.find('section').classes()).toContain('barber-cta--short');
    expect(shortWrapper.find('.barber-cta__scroll-indicator').exists()).toBe(false);
  });

  it('uses immediate scrolling when reduced motion is requested', async () => {
    const originalMatchMedia = window.matchMedia;
    const scrollIntoView = vi.fn();
    window.matchMedia = vi.fn(() => ({ matches: true }));
    vi.spyOn(document, 'getElementById').mockReturnValue({ scrollIntoView });

    const wrapper = mountCta();
    await wrapper.find('.barber-cta__scroll-indicator').trigger('click');

    expect(scrollIntoView).toHaveBeenCalledWith({ behavior: 'auto' });

    vi.restoreAllMocks();
    window.matchMedia = originalMatchMedia;
  });
});