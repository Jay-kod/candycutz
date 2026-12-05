import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import HomePage from '../HomePage.vue';
import { publicApi } from '@/shared/api/old_publicApi';
import { usePublicContentStore } from '@/core/stores/publicContent.store';

vi.mock('vue-router', () => ({
  useRoute: () => ({ path: '/', fullPath: '/', hash: '' }),
  RouterLink: {
    name: 'RouterLink',
    props: ['to'],
    template: '<a><slot /></a>',
  },
}));

vi.mock('../../../core/layouts/PublicLayout.vue', () => ({
  default: {
    name: 'PublicLayout',
    template: '<div><slot /></div>',
  },
}));

vi.mock('@/shared/api/old_publicApi', () => ({
  publicApi: {
    settings: vi.fn(),
    testimonials: vi.fn().mockResolvedValue({ data: { data: [] } }),
  },
}));

describe('HomePage.vue', () => {
  beforeEach(() => {
    window.sessionStorage.clear();
    setActivePinia(createPinia());
    vi.clearAllMocks();
  });

  it('forces fresh settings so admin Portal Teaser edits reflect immediately and renders testimonials header', async () => {
    const store = usePublicContentStore();
    store.settings = {
      portal_teaser_title: 'Old Portal Title',
      portal_teaser_subtitle: 'Old Portal Subtitle',
      portal_teaser_text: 'Old description',
    };
    store.settingsLastFetched = Date.now();

    publicApi.settings.mockResolvedValueOnce({
      data: {
        data: {
          portal_teaser_title: 'VIP Members Club',
          portal_teaser_subtitle: 'Book Your Chair Online',
          portal_teaser_text: 'Updated portal CTA description from admin.',
        },
      },
    });

    const wrapper = mount(HomePage);
    await flushPromises();

    expect(publicApi.settings).toHaveBeenCalledTimes(1);
    expect(wrapper.find('#home-testimonials-title').text()).toBe('What our clients say');
    expect(wrapper.text()).toContain('Book Your Chair Online');
    expect(wrapper.text()).toContain('Updated portal CTA description from admin.');

    wrapper.unmount();
  });
});
