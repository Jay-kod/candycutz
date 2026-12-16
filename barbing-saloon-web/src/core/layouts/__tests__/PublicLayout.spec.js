import { describe, it, expect, vi } from 'vitest';
import { defineComponent, inject } from 'vue';
import { mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import PublicLayout from '../PublicLayout.vue';

vi.mock('vue-router', () => ({
  useRoute: () => ({ path: '/', fullPath: '/', hash: '' }),
  RouterLink: {
    name: 'RouterLink',
    props: ['to'],
    template: '<a><slot /></a>',
  },
}));

vi.mock('@/components/ThemeToggleSwitch.vue', () => ({
  default: { template: '<div class="theme-toggle-stub" />' },
}));

vi.mock('@/components/SocialIcon.vue', () => ({
  default: { template: '<span class="social-icon-stub" />' },
}));

vi.mock('@/shared/ui/BrandWordmark.vue', () => ({
  default: { template: '<span>CandyCutz</span>' },
}));

vi.mock('@/shared/api/old_publicApi', () => ({
  publicApi: {
    settings: vi.fn().mockResolvedValue({ data: { data: {} } }),
    services: vi.fn().mockResolvedValue({ data: { data: [] } }),
    categories: vi.fn().mockResolvedValue({ data: { data: [] } }),
    testimonials: vi.fn().mockResolvedValue({ data: { data: [] } }),
  },
}));

describe('PublicLayout.vue', () => {
  it('omits the header scroll progress bar, renders line-revealed footer dividers, and provides public scroll context', () => {
    setActivePinia(createPinia());

    let receivedPublicFlag = false;
    let receivedScroll = null;

    const ProbeChild = defineComponent({
      setup() {
        receivedPublicFlag = inject('isPublicLayout', false);
        receivedScroll = inject('publicScroll', null);
        return {};
      },
      template: '<div class="probe-child" />',
    });

    const wrapper = mount(PublicLayout, {
      slots: {
        default: ProbeChild,
      },
    });

    expect(wrapper.find('.public-nav-progress').exists()).toBe(false);
    expect(wrapper.findAll('[data-reveal="line"]').length).toBe(2);
    expect(receivedPublicFlag).toBe(true);
    expect(receivedScroll).toBeTruthy();
    expect(typeof receivedScroll.pause).toBe('function');
    expect(typeof receivedScroll.resume).toBe('function');

    wrapper.unmount();
    setActivePinia(undefined);
  });
});
