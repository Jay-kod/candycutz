import { mount, flushPromises } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import PublicBarberProfilePage from '../PublicBarberProfilePage.vue';
import PublicServiceDetailsPage from '../PublicServiceDetailsPage.vue';
import { useAuthStore } from '@/modules/auth/store/auth.store';
import { client } from '@/shared/api/client';

const pushMock = vi.fn();
const routeState = {
  params: { id: '5' },
  query: {},
  fullPath: '/barbers/5',
};

vi.mock('vue-router', () => ({
  useRouter: () => ({
    push: pushMock,
    back: vi.fn(),
  }),
  useRoute: () => routeState,
  RouterLink: {
    name: 'RouterLink',
    props: ['to'],
    template: '<a :href="typeof to === \'string\' ? to : to.path"><slot /></a>',
  },
}));

vi.mock('@/core/layouts/PublicLayout.vue', () => ({
  default: {
    name: 'PublicLayout',
    template: '<div><slot /></div>',
  },
}));

vi.mock('@/shared/api/client', () => {
  const get = vi.fn();
  return {
    default: { get },
    client: { get },
  };
});

describe('PublicBarberProfilePage & PublicServiceDetailsPage booking gates', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    sessionStorage.clear();
    localStorage.clear();
    vi.clearAllMocks();
    pushMock.mockResolvedValue(undefined);
  });

  it('redirects guests clicking Book on PublicBarberProfilePage to customer login with booking redirect', async () => {
    routeState.params.id = '5';
    client.get.mockResolvedValueOnce({
      data: {
        data: {
          id: 5,
          name: 'Dante Styles',
          is_available: true,
          working_hours: [],
          testimonials: [],
        },
      },
    });

    const authStore = useAuthStore();
    authStore.status = 'guest';

    const wrapper = mount(PublicBarberProfilePage);
    await flushPromises();

    await wrapper.find('[data-test="book-barber-btn"]').trigger('click');
    await flushPromises();

    expect(pushMock).toHaveBeenCalledWith({
      path: '/customer/login',
      query: { redirect: '/customer/dashboard/services?barber_id=5' },
    });
  });

  it('redirects non-customer (admin) sessions on PublicBarberProfilePage to customer login rather than admin dashboard', async () => {
    routeState.params.id = '5';
    client.get.mockResolvedValueOnce({
      data: {
        data: {
          id: 5,
          name: 'Dante Styles',
          is_available: true,
          working_hours: [],
          testimonials: [],
        },
      },
    });

    const authStore = useAuthStore();
    authStore.status = 'authenticated';
    authStore.token = 'admin-token';
    authStore.user = { id: 1, role: 'admin', is_email_verified: true };

    const wrapper = mount(PublicBarberProfilePage);
    await flushPromises();

    await wrapper.find('[data-test="book-barber-btn"]').trigger('click');
    await flushPromises();

    expect(pushMock).toHaveBeenCalledWith({
      path: '/customer/login',
      query: { redirect: '/customer/dashboard/services?barber_id=5' },
    });
  });

  it('redirects unverified customers on PublicBarberProfilePage to verify-email before booking', async () => {
    routeState.params.id = '5';
    client.get.mockResolvedValueOnce({
      data: {
        data: {
          id: 5,
          name: 'Dante Styles',
          is_available: true,
          working_hours: [],
          testimonials: [],
        },
      },
    });

    const authStore = useAuthStore();
    authStore.status = 'authenticated';
    authStore.token = 'cust-token';
    authStore.user = { id: 9, role: 'customer', is_email_verified: false, email_verified_at: null };

    const wrapper = mount(PublicBarberProfilePage);
    await flushPromises();

    await wrapper.find('[data-test="book-barber-btn"]').trigger('click');
    await flushPromises();

    expect(pushMock).toHaveBeenCalledWith({
      path: '/customer/dashboard/verify-email',
      query: {
        redirect: '/customer/dashboard/services?barber_id=5',
        reason: 'verification_required',
      },
    });
  });

  it('routes guests from PublicServiceDetailsPage Book button to customer login and links provider publicly', async () => {
    routeState.params.id = '14';
    client.get
      .mockResolvedValueOnce({
        data: {
          data: {
            id: 14,
            name: 'Executive Skin Fade',
            price: 8000,
            duration_minutes: 45,
            description: 'Sharp fade',
            barber: { id: 5, name: 'Dante Styles' },
          },
        },
      })
      .mockResolvedValueOnce({ data: { data: [] } });

    const authStore = useAuthStore();
    authStore.status = 'guest';

    const wrapper = mount(PublicServiceDetailsPage);
    await flushPromises();

    expect(wrapper.find('[data-test="provider-profile-link"]').attributes('href')).toBe('/barbers/5');

    await wrapper.find('[data-test="service-book-btn"]').trigger('click');
    await flushPromises();

    expect(pushMock).toHaveBeenCalledWith({
      path: '/customer/login',
      query: { redirect: '/customer/dashboard/book/14' },
    });
  });

  it('allows verified customers from PublicServiceDetailsPage Book button directly into booking', async () => {
    routeState.params.id = '14';
    client.get
      .mockResolvedValueOnce({
        data: {
          data: {
            id: 14,
            name: 'Executive Skin Fade',
            price: 8000,
            duration_minutes: 45,
            description: 'Sharp fade',
            barber: { id: 5, name: 'Dante Styles' },
          },
        },
      })
      .mockResolvedValueOnce({ data: { data: [] } });

    const authStore = useAuthStore();
    authStore.status = 'authenticated';
    authStore.token = 'verified-token';
    authStore.user = {
      id: 10,
      role: 'customer',
      is_email_verified: true,
      email_verified_at: '2026-11-27T10:00:00Z',
    };

    const wrapper = mount(PublicServiceDetailsPage);
    await flushPromises();

    await wrapper.find('[data-test="service-book-btn"]').trigger('click');
    await flushPromises();

    expect(pushMock).toHaveBeenCalledWith('/customer/dashboard/book/14');
  });
});
