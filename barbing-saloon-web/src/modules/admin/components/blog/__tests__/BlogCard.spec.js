import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import { API_ROOT } from '@/core/utils/url';
import BlogCard from '../BlogCard.vue';

describe('BlogCard', () => {
  it('resolves an API-hosted cover image against the configured API root', () => {
    const wrapper = mount(BlogCard, {
      props: {
        post: {
          id: 1,
          title: 'Featured article',
          created_at: '2026-11-20T00:00:00Z',
          featured_image_url: 'https://old-api.example.com/storage/uploads/blog/cover.webp',
        },
      },
    });

    expect(wrapper.find('img[alt="Featured article"]').attributes('src'))
      .toBe(`${API_ROOT}/storage/uploads/blog/cover.webp`);
    expect(wrapper.text()).not.toContain('No cover image uploaded');
  });
});
