import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import { createMemoryHistory, createRouter } from 'vue-router';
import DashboardPrecisionBottomCards from '../DashboardPrecisionBottomCards.vue';

describe('DashboardPrecisionBottomCards', () => {
  it('displays barber profile photos and falls back to initials when a photo fails', async () => {
    const router = createRouter({
      history: createMemoryHistory(),
      routes: [],
    });
    const wrapper = mount(DashboardPrecisionBottomCards, {
      global: { plugins: [router] },
      props: {
        topBarbers: [{ id: 4, name: 'Ada Barber', avatar_url: '/storage/avatars/ada.webp' }],
      },
    });

    const image = wrapper.find('img[alt="Ada Barber profile"]');
    expect(image.exists()).toBe(true);
    expect(image.attributes('src')).toContain('/storage/avatars/ada.webp');

    await image.trigger('error');

    expect(wrapper.find('img').exists()).toBe(false);
    expect(wrapper.text()).toContain('AB');
  });
});
