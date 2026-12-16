import { describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';
import { flushPromises, mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import PageHero from '../PageHero.vue';
import { publicApi } from '@/shared/api/old_publicApi';
import { usePublicContentStore } from '@/core/stores/publicContent.store';

vi.mock('@/shared/api/old_publicApi', () => ({
  publicApi: {
    settings: vi.fn().mockResolvedValue({ data: { data: {} } }),
  },
}));

describe('PageHero', () => {
  const mountHero = (props = {}) => mount(PageHero, {
    props: {
      pageKey: 'about',
      fallbackTitle: 'About Us',
      fallbackSubtitle: 'Our story and craft',
      loadSettings: false,
      ...props,
    },
  });

  it('renders title and subtitle', () => {
    const wrapper = mountHero({
      fallbackTitle: 'Signature Cuts',
      fallbackSubtitle: 'Precision grooming',
    });

    expect(wrapper.find('.page-hero__title').text()).toBe('Signature Cuts');
    expect(wrapper.find('.page-hero__subtitle').text()).toBe('Precision grooming');
  });

  it('renders the hero gradient pattern layer', () => {
    const wrapper = mountHero();
    expect(wrapper.find('.page-hero__gradient').exists()).toBe(true);
  });

  it('adds page-hero--has-image class and renders image when backgroundImage is provided', () => {
    const wrapper = mountHero({
      backgroundImage: 'https://example.com/hero.jpg',
    });

    expect(wrapper.classes()).toContain('page-hero--has-image');
    expect(wrapper.find('.page-hero__image').exists()).toBe(true);
    expect(wrapper.find('.page-hero__overlay').exists()).toBe(true);
    expect(wrapper.find('.page-hero__gradient').exists()).toBe(true);
  });

  it('defaults --page-hero-height to 100 and clamps explicit heroHeight prop', () => {
    const defaultWrapper = mountHero();
    expect(defaultWrapper.attributes('style')).toContain('--page-hero-height: 100');

    const customWrapper = mountHero({ heroHeight: 55 });
    expect(customWrapper.attributes('style')).toContain('--page-hero-height: 55');

    const lowWrapper = mountHero({ heroHeight: 10 });
    expect(lowWrapper.attributes('style')).toContain('--page-hero-height: 25');

    const highWrapper = mountHero({ heroHeight: 160 });
    expect(highWrapper.attributes('style')).toContain('--page-hero-height: 120');
  });

  it('loads page_hero_<pageKey>_height from public settings when loadSettings is enabled', async () => {
    publicApi.settings.mockResolvedValueOnce({
      data: {
        data: {
          page_hero_about_height: 60,
        },
      },
    });

    const wrapper = mountHero({ loadSettings: true });
    await flushPromises();

    expect(wrapper.attributes('style')).toContain('--page-hero-height: 60');
  });

  it('reacts to Pinia store settings updates and pageKey changes', async () => {
    setActivePinia(createPinia());
    try {
      const store = usePublicContentStore();
      const initialSettings = {
        page_hero_legal_height: 45,
        page_hero_security_height: 75,
      };
      store.settings = initialSettings;
      store.settingsLastFetched = Date.now();
      publicApi.settings
        .mockResolvedValueOnce({ data: { data: initialSettings } })
        .mockResolvedValueOnce({ data: { data: initialSettings } });

      const wrapper = mountHero({ pageKey: 'legal', loadSettings: true });
      await flushPromises();
      expect(wrapper.attributes('style')).toContain('--page-hero-height: 45');

      await wrapper.setProps({ pageKey: 'security' });
      await flushPromises();
      expect(wrapper.attributes('style')).toContain('--page-hero-height: 75');

      store.settings = {
        ...store.settings,
        page_hero_security_height: 90,
      };
      await nextTick();
      await flushPromises();
      expect(wrapper.attributes('style')).toContain('--page-hero-height: 90');
    } finally {
      window.sessionStorage.clear();
      setActivePinia(undefined);
    }
  });

  it('forces fresh public settings even when Pinia cache is still within TTL', async () => {
    setActivePinia(createPinia());
    try {
      const store = usePublicContentStore();
      store.settings = {
        page_hero_about_title: 'Old About Title',
        page_hero_about_height: 50,
      };
      store.settingsLastFetched = Date.now();

      publicApi.settings.mockResolvedValueOnce({
        data: {
          data: {
            page_hero_about_title: 'Updated About Title',
            page_hero_about_subtitle: 'Updated About Subtitle',
            page_hero_about_height: 68,
          },
        },
      });

      const wrapper = mountHero({ pageKey: 'about', loadSettings: true });
      await flushPromises();

      expect(wrapper.find('.page-hero__title').text()).toBe('Updated About Title');
      expect(wrapper.find('.page-hero__subtitle').text()).toBe('Updated About Subtitle');
      expect(wrapper.attributes('style')).toContain('--page-hero-height: 68');
    } finally {
      window.sessionStorage.clear();
      setActivePinia(undefined);
    }
  });
});

