import { beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { getStorageUrl } from '@/core/utils/url';
import BlogEditorPage from '../BlogEditorPage.vue';

const mocks = vi.hoisted(() => ({
  get: vi.fn(),
  post: vi.fn(),
  push: vi.fn(),
  toastSuccess: vi.fn(),
  toastError: vi.fn(),
  compressImageFile: vi.fn(),
}));

vi.mock('vue-router', () => ({
  useRoute: () => ({ params: { id: '42' } }),
  useRouter: () => ({ push: mocks.push }),
}));

vi.mock('@/shared/api/client', () => ({
  default: {
    get: mocks.get,
    post: mocks.post,
  },
}));

vi.mock('@/core/composables/useToast', () => ({
  useToast: () => ({
    success: mocks.toastSuccess,
    error: mocks.toastError,
  }),
}));

vi.mock('@/shared/utils/compressImage', () => ({
  compressImageFile: mocks.compressImageFile,
}));

describe('BlogEditorPage', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    vi.stubGlobal('URL', {
      createObjectURL: vi.fn(() => 'blob:cover-preview'),
    });
    mocks.get.mockResolvedValue({
      data: {
        data: [{ id: '42', title: 'Existing article', content: 'Article content' }],
      },
    });
    mocks.post.mockResolvedValue({ data: { success: true } });
  });

  async function mountEditor() {
    const wrapper = mount(BlogEditorPage, {
      global: {
        stubs: {
          AdminLayout: { template: '<div><slot /></div>' },
          BlogEditorHeader: true,
          BlogPublishingCard: true,
          BlogTitleExcerptCard: true,
        },
      },
    });
    await flushPromises();
    return wrapper;
  }

  async function selectCoverImage(wrapper, file) {
    const input = wrapper.find('input[type="file"]');
    Object.defineProperty(input.element, 'files', { configurable: true, value: [file] });
    await input.trigger('change');
    await flushPromises();
    const saveButton = wrapper.findAll('button').find((button) => button.text().includes('Update article'));
    await saveButton.trigger('click');
    await flushPromises();
  }

  it('resolves saved absolute cover URLs for both editor and live previews', async () => {
    const imageUrl = 'http://127.0.0.1:8000/storage/uploads/blog/cover.webp';
    mocks.get.mockResolvedValueOnce({
      data: {
        data: [{
          id: '42',
          title: 'Existing article',
          content: 'Article content',
          featured_image_url: imageUrl,
        }],
      },
    });

    const wrapper = await mountEditor();
    const resolvedUrl = getStorageUrl(imageUrl);

    expect(wrapper.get('img[alt="Cover preview"]').attributes('src')).toBe(resolvedUrl);
    expect(wrapper.findAll(`img[src="${resolvedUrl}"]`)).toHaveLength(2);
  });

  it('compresses a selected cover image before uploading it while editing', async () => {
    const original = new File([new Uint8Array(3 * 1024 * 1024)], 'camera.jpg', { type: 'image/jpeg' });
    const compressed = new File([new Uint8Array(300 * 1024)], 'camera.webp', { type: 'image/webp' });
    mocks.compressImageFile.mockResolvedValue(compressed);
    const wrapper = await mountEditor();

    await selectCoverImage(wrapper, original);

    expect(mocks.compressImageFile).toHaveBeenCalledWith(original, { maxDimension: 1920, quality: 0.82 });
    const [url, formData] = mocks.post.mock.calls[0];
    expect(url).toBe('/admin/blog/42');
    expect(formData.get('featured_image').name).toBe('camera.webp');
    expect(mocks.push).toHaveBeenCalledWith('/admin/blog');
  });

  it('does not submit a cover image that remains over the server limit after compression', async () => {
    const oversized = new File([new Uint8Array(3 * 1024 * 1024)], 'camera.jpg', { type: 'image/jpeg' });
    mocks.compressImageFile.mockResolvedValue(oversized);
    const wrapper = await mountEditor();

    await selectCoverImage(wrapper, oversized);

    expect(mocks.post).not.toHaveBeenCalled();
    expect(mocks.toastError).toHaveBeenCalledWith(
      'This image is still larger than 2 MB after compression. Choose a smaller image.'
    );
    expect(mocks.push).not.toHaveBeenCalled();
  });
});
