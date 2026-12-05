import { beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import BlogPostPage from '../BlogPostPage.vue';

const mocks = vi.hoisted(() => ({
  get: vi.fn(),
  post: vi.fn(),
  delete: vi.fn(),
  toastError: vi.fn(),
}));

vi.mock('vue-router', () => ({
  useRoute: () => ({ params: { slug: 'article-slug' } }),
  RouterLink: { template: '<a><slot /></a>' },
}));

vi.mock('@/shared/api/client', () => ({
  client: {
    get: mocks.get,
    post: mocks.post,
    delete: mocks.delete,
  },
}));

vi.mock('@/shared/api/getApiCollection', () => ({
  getApiCollection: () => [],
}));

vi.mock('@/core/composables/useToast', () => ({
  useToast: () => ({ error: mocks.toastError }),
}));

describe('BlogPostPage reactions', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    mocks.get.mockResolvedValueOnce({
      data: {
        data: {
          id: 7,
          slug: 'article-slug',
          title: 'Grooming Guide',
          content: '<p>Article body</p>',
          loves_count: 1,
          dislikes_count: 0,
          user_reaction: 'love',
        },
      },
    });
    mocks.get.mockResolvedValueOnce({ data: { data: [] } });
    mocks.post.mockResolvedValue({
      data: {
        data: {
          user_reaction: 'dislike',
          loves_count: 0,
          dislikes_count: 1,
        },
      },
    });
  });

  it('prevents repeating the current reaction and lets the user switch reactions', async () => {
    const wrapper = mount(BlogPostPage, {
      global: {
        stubs: {
          CustomerLayout: { template: '<div><slot /></div>' },
        },
      },
    });
    await flushPromises();

    const loveButton = wrapper.get('button[title="Choose Dislike to change your reaction"]');
    const dislikeButton = wrapper.get('button[title="React with Dislike"]');

    expect(loveButton.attributes('disabled')).toBeDefined();
    await loveButton.trigger('click');
    expect(mocks.post).not.toHaveBeenCalled();

    await dislikeButton.trigger('click');
    await flushPromises();

    expect(mocks.post).toHaveBeenCalledOnce();
    expect(mocks.post).toHaveBeenCalledWith('/customer/blog/7/react', { type: 'dislike' });
    expect(wrapper.get('button[title="Choose Love to change your reaction"]').attributes('disabled')).toBeDefined();
    expect(mocks.delete).not.toHaveBeenCalled();
  });
});
