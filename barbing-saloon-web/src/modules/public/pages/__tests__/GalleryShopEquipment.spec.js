import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import PublicGalleryPage from '../GalleryPage.vue';
import CustomerGalleryPage from '@/modules/customer/pages/GalleryPage.vue';

vi.mock('@/shared/api/client', () => ({
  client: {
    get: vi.fn(),
  },
}));

vi.mock('@/core/layouts/PublicLayout.vue', () => ({
  default: { template: '<div><slot /></div>' },
}));

vi.mock('@/portals/customer/layouts/CustomerLayout.vue', () => ({
  default: { template: '<div><slot /></div>' },
}));

vi.mock('@/shared/ui/PageHero.vue', () => ({
  default: { template: '<header><slot /></header>' },
}));

vi.mock('@/shared/ui/CategoryIcon.vue', () => ({
  default: { template: '<span />' },
}));

vi.mock('@/core/composables/useScrollReveal', () => ({
  useScrollReveal: () => ({ init: vi.fn() }),
}));

vi.mock('@/core/stores/publicContent.store', () => ({
  usePublicContentStore: () => ({
    gallery: [{
      id: 21,
      title: 'Professional Clipper Set',
      description: 'Cordless tools for precision fades.',
      category: 'shop-equipment',
      image_path: '/storage/uploads/gallery/clippers.webp',
      image_url: '/storage/uploads/gallery/clippers.webp',
      thumbnail_url: '/storage/uploads/gallery/clippers.webp',
    }],
    galleryCategories: [{
      id: 6,
      name: 'Shop Equipment',
      slug: 'shop-equipment',
      icon: 'camera',
    }],
    getGallery: vi.fn().mockResolvedValue([]),
    getGalleryCategories: vi.fn().mockResolvedValue([]),
  }),
}));

vi.mock('vue-router', () => ({
  RouterLink: {
    name: 'RouterLink',
    props: ['to'],
    template: '<a><slot /></a>',
  },
}));

const selectShopEquipment = async (wrapper) => {
  const categoryButton = wrapper.findAll('button')
    .find((button) => button.text().includes('Shop Equipment'));

  expect(categoryButton).toBeTruthy();
  await categoryButton.trigger('click');
};

const expectEquipmentCaption = (wrapper) => {
  const article = wrapper.find('article');
  const caption = article.find('figcaption');

  expect(caption.exists()).toBe(true);
  expect(caption.find('h2').text()).toBe('Professional Clipper Set');
  expect(caption.text()).toContain('Cordless tools for precision fades.');
  expect(article.find('.absolute h2').exists()).toBe(false);
};

describe('Shop Equipment gallery display', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('filters public Gallery and displays the title below the photo', async () => {
    const wrapper = mount(PublicGalleryPage);
    await flushPromises();
    await selectShopEquipment(wrapper);

    expectEquipmentCaption(wrapper);
  });

  it('filters customer Gallery and displays the title below the photo', async () => {
    const { client } = await import('@/shared/api/client');
    client.get.mockImplementation((path) => {
      if (path === '/settings') {
        return Promise.resolve({ data: { data: {} } });
      }

      if (path === '/gallery-categories') {
        return Promise.resolve({
          data: { data: [{ id: 6, name: 'Shop Equipment', slug: 'shop-equipment' }] },
        });
      }

      return Promise.resolve({
        data: {
          data: [{
            id: 21,
            title: 'Professional Clipper Set',
            description: 'Cordless tools for precision fades.',
            category: 'shop-equipment',
            image_path: '/storage/uploads/gallery/clippers.webp',
            image_url: '/storage/uploads/gallery/clippers.webp',
          }],
        },
      });
    });

    const wrapper = mount(CustomerGalleryPage);
    await flushPromises();
    await selectShopEquipment(wrapper);

    expectEquipmentCaption(wrapper);
  });
});
