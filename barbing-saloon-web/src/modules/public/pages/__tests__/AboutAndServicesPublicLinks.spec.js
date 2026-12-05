import { mount, flushPromises } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import AboutPage from '../AboutPage.vue';
import ServicesPage from '../ServicesPage.vue';
import { publicApi } from '@/shared/api/old_publicApi';
import { usePublicContentStore } from '@/core/stores/publicContent.store';

vi.mock('@/shared/api/old_publicApi', () => ({
  publicApi: {
    settings: vi.fn(),
    barbers: vi.fn(),
  },
}));

vi.mock('@/core/layouts/PublicLayout.vue', () => ({
  default: {
    name: 'PublicLayout',
    template: '<div><slot /></div>',
  },
}));

vi.mock('@/shared/ui/PageHero.vue', () => ({
  default: {
    name: 'PageHero',
    template: '<div data-test="page-hero"></div>',
  },
}));

vi.mock('vue-router', () => ({
  useRoute: () => ({ path: '/about', fullPath: '/about', hash: '', query: {} }),
  useRouter: () => ({ push: vi.fn() }),
  RouterLink: {
    name: 'RouterLink',
    props: ['to'],
    template: '<a :href="typeof to === \'string\' ? to : to.path"><slot /></a>',
  },
}));

describe('Public About & Services card navigation targets', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    vi.clearAllMocks();
    window.IntersectionObserver = class {
      observe() {}
      unobserve() {}
      disconnect() {}
    };
  });

  it('links AboutPage barber cards to public /barbers/:id rather than customer or admin dashboards', async () => {
    publicApi.settings.mockResolvedValue({ data: { data: {} } });
    publicApi.barbers.mockResolvedValue({
      data: {
        data: [
          {
            id: 7,
            name: 'Marcus Vance',
            status: 'active',
            experience_years: 6,
            rating: 4.9,
            specialties: ['Fade', 'Beard'],
          },
        ],
      },
    });

    const wrapper = mount(AboutPage);
    await flushPromises();

    const links = wrapper.findAll('a').map((a) => ({
      href: a.attributes('href'),
      text: a.text().trim(),
    }));

    expect(links).toContainEqual(expect.objectContaining({ href: '/barbers/7', text: 'View Profile' }));
    expect(links.some((l) => l.href?.includes('/customer/dashboard'))).toBe(false);
    expect(links.some((l) => l.href?.includes('/admin'))).toBe(false);
  });

  it('shows only View Details linking to public /services/:id on ServicesPage cards', async () => {
    const publicStore = usePublicContentStore();
    vi.spyOn(publicStore, 'getServices').mockImplementation(async () => {
      publicStore.services = [
        {
          id: 14,
          name: 'Executive Skin Fade',
          description: 'Precision fade.',
          price: 8000,
          duration_minutes: 45,
          category: { name: 'Haircuts' },
        },
      ];
      return publicStore.services;
    });

    const wrapper = mount(ServicesPage);
    await flushPromises();

    const links = wrapper.findAll('a').map((a) => ({
      href: a.attributes('href'),
      text: a.text().trim(),
    }));

    expect(links).toContainEqual(expect.objectContaining({ href: '/services/14', text: 'View Details' }));
    expect(links.some((l) => l.text.includes('Book Cut'))).toBe(false);
    expect(links.some((l) => l.href?.includes('/customer/dashboard/book'))).toBe(false);
  });
});
