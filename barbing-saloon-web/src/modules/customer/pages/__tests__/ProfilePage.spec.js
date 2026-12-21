import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import ProfilePage from '../ProfilePage.vue';
import { client } from '@/shared/api/client';
import { useAuthStore } from '@/modules/auth/store/auth.store';
import { useCookieConsent } from '@/shared/composables/useCookieConsent';

const mockToastSuccess = vi.fn();
const mockToastError = vi.fn();

vi.mock('@/shared/api/client', () => {
  const mocked = {
    get: vi.fn(),
    post: vi.fn(),
    delete: vi.fn(),
  };
  return {
    default: mocked,
    client: mocked,
  };
});

vi.mock('@/portals/customer/layouts/CustomerLayout.vue', () => ({
  default: {
    name: 'CustomerLayout',
    template: '<div><slot /></div>',
  },
}));

vi.mock('vue-router', () => ({
  useRouter: () => ({ push: vi.fn() }),
  useRoute: () => ({ path: '/customer/dashboard/profile' }),
  RouterLink: {
    name: 'RouterLink',
    props: ['to'],
    template: '<a :href="typeof to === \'string\' ? to : to.path"><slot /></a>',
  },
}));

vi.mock('@/core/composables/useToast', () => ({
  useToast: () => ({
    success: mockToastSuccess,
    error: mockToastError,
    info: vi.fn(),
    warning: vi.fn(),
  }),
}));

describe('Customer ProfilePage.vue', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    localStorage.clear();
    const consent = useCookieConsent();
    consent.syncCookieConsentUser(null);
    consent.resetConsent();
    setActivePinia(createPinia());
    const authStore = useAuthStore();
    authStore.user = {
      id: 10,
      name: 'Damilola Client',
      email: 'damilola@example.com',
      role: 'customer',
      is_email_verified: true,
      email_verified_at: '2026-11-20T10:00:00Z',
    };
    authStore.fetchUser = vi.fn().mockResolvedValue(undefined);

    client.get.mockImplementation((url) => {
      if (url === '/customer/profile') {
        return Promise.resolve({
          data: {
            success: true,
            data: {
              profile: {
                name: 'Damilola Client',
                username: 'damilola_c',
                email: 'damilola@example.com',
                phone: '+2348012345678',
                gender: 'female',
                bio: 'Low skin fade with crisp lineup.',
                avatar_url: null,
                created_at: '2026-01-15T10:00:00Z',
                appointments_count: 3,
              },
              history: {
                appointments: [
                  {
                    id: 77,
                    service: { name: 'Executive Skin Fade' },
                    appointment_date: '2026-11-25',
                    appointment_time: '12:00 PM',
                    status: 'completed',
                  },
                ],
                account_activities: [
                  {
                    id: 8,
                    action: 'auth.login',
                    title: 'Signed in',
                    message: 'You signed in to your account.',
                    created_at: '2026-11-25T10:00:00Z',
                  },
                  {
                    id: 9,
                    action: 'auth.change_password',
                    title: 'Password changed',
                    message: 'Your account password was changed.',
                    created_at: '2026-11-25T11:00:00Z',
                  },
                ],
              },
            },
          },
        });
      }
      if (url === '/auth/email/status') {
        return Promise.resolve({
          data: { success: true, data: { is_email_verified: true, email_verified_at: '2026-11-20T10:00:00Z' } },
        });
      }
      return Promise.resolve({ data: { success: true, data: {} } });
    });

    client.post.mockResolvedValue({
      data: { success: true, message: 'Profile updated successfully!' },
    });
  });

  it('loads and renders profile summary card without duplicate form, showing saved values and Edit toggle', async () => {
    const wrapper = mount(ProfilePage, {
      global: {
        stubs: {
          'router-link': true,
        },
      },
    });
    await flushPromises();

    expect(wrapper.text()).toContain('Profile');
    expect(wrapper.text()).toContain('Personal Information');
    expect(wrapper.text()).toContain('Member since 2026-01-15');
    expect(wrapper.text()).toContain('@damilola_c');
    expect(wrapper.text()).toContain('Female');
    expect(wrapper.text()).toContain('+2348012345678');
    expect(wrapper.text()).toContain('Low skin fade with crisp lineup.');
    expect(wrapper.text()).toContain('3 visits');
    expect(wrapper.text()).toContain('Email Verification & Security');
    expect(wrapper.text()).toContain('Cookie & Tracking Preferences');
    expect(wrapper.text()).toContain('Executive Skin Fade');
    expect(wrapper.text()).toContain('Signed in');
    expect(wrapper.text()).toContain('Password changed');

    // Old duplicate Personal Details form is hidden until Edit is clicked
    expect(wrapper.find('#profile-name').exists()).toBe(false);
    expect(wrapper.find('[data-testid="customer-profile-container"]').classes()).toContain('max-w-4xl');
    expect(wrapper.find('[data-testid="customer-profile-avatar"]').classes()).toContain('h-44');
    expect(wrapper.find('[data-testid="customer-profile-avatar"]').classes()).toContain('rounded-3xl');

    // Email & Privacy cards start collapsed as dropdowns and expand on click
    expect(wrapper.find('[data-testid="profile-email-panel"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="profile-privacy-panel"]').exists()).toBe(false);

    await wrapper.find('[data-testid="toggle-email-card-btn"]').trigger('click');
    await flushPromises();
    expect(wrapper.find('[data-testid="profile-email-panel"]').exists()).toBe(true);

    await wrapper.find('[data-testid="toggle-privacy-card-btn"]').trigger('click');
    await flushPromises();
    expect(wrapper.find('[data-testid="profile-privacy-panel"]').exists()).toBe(true);

    // Clicking Edit opens the inline form populated with existing saved details
    await wrapper.find('[data-testid="profile-summary-edit-btn"]').trigger('click');
    await flushPromises();
    expect(wrapper.find('#profile-name').element.value).toBe('Damilola Client');
    expect(wrapper.find('#profile-username').element.value).toBe('@damilola_c');
    expect(wrapper.find('#profile-bio').element.value).toBe('Low skin fade with crisp lineup.');
  });

  it('submits updated profile form details cleanly with @username and gender and closes editor', async () => {
    const wrapper = mount(ProfilePage, {
      global: {
        stubs: {
          'router-link': true,
        },
      },
    });
    await flushPromises();

    await wrapper.find('[data-testid="profile-summary-edit-btn"]').trigger('click');
    await flushPromises();

    await wrapper.find('#profile-name').setValue('Damilola Updated');
    await wrapper.find('#profile-username').setValue('@damilola_vip');
    await wrapper.find('[data-testid="gender-option-male"]').trigger('click');
    await wrapper.find('form').trigger('submit');
    await flushPromises();

    expect(client.post).toHaveBeenCalledWith('/customer/profile', expect.any(FormData));
    const submittedFormData = client.post.mock.calls[0][1];
    expect(submittedFormData.get('username')).toBe('@damilola_vip');
    expect(submittedFormData.get('gender')).toBe('male');
    expect(mockToastSuccess).toHaveBeenCalledWith('Profile updated');
    // Returns cleanly to summary view after saving
    expect(wrapper.find('#profile-name').exists()).toBe(false);
  });

  it('shows Not set yet for missing fields and keeps @ in username input by default when editing', async () => {
    client.get.mockImplementation((url) => {
      if (url === '/customer/profile') {
        return Promise.resolve({
          data: {
            success: true,
            data: {
              profile: {
                name: 'Fresh Client',
                username: null,
                email: 'fresh@example.com',
                phone: '',
                gender: null,
                bio: '',
                avatar_url: null,
              },
              history: { appointments: [], account_activities: [] },
            },
          },
        });
      }
      return Promise.resolve({ data: { success: true, data: {} } });
    });

    const wrapper = mount(ProfilePage, {
      global: { stubs: { 'router-link': true } },
    });
    await flushPromises();

    expect(wrapper.text()).toContain('Fresh Client');
    expect(wrapper.text()).toContain('Not set yet');

    await wrapper.find('[data-testid="profile-summary-edit-btn"]').trigger('click');
    await flushPromises();

    const input = wrapper.find('#profile-username');
    expect(input.element.value).toBe('@');

    await input.setValue('');
    expect(input.element.value).toBe('@');

    await input.setValue('fresh_client');
    expect(input.element.value).toBe('@fresh_client');
  });

  it('blocks profile submission and shows an error when username after @ is invalid', async () => {
    const wrapper = mount(ProfilePage, {
      global: {
        stubs: {
          'router-link': true,
        },
      },
    });
    await flushPromises();

    await wrapper.find('[data-testid="profile-summary-edit-btn"]').trigger('click');
    await flushPromises();

    await wrapper.find('#profile-username').setValue('@ab');
    await wrapper.find('form').trigger('submit');
    await flushPromises();

    expect(client.post).not.toHaveBeenCalled();
    expect(wrapper.find('[data-test="username-error"]').text()).toContain('3-30');
    expect(mockToastError).toHaveBeenCalledWith(
      'Username must start with @ followed by 3-30 letters, numbers, underscores, or hyphens.'
    );
  });

  it('hides the cookie preferences card after user selects preferences and reappears on reset', async () => {
    const consent = useCookieConsent();
    const wrapper = mount(ProfilePage, {
      global: {
        stubs: {
          'router-link': true,
        },
      },
    });
    await flushPromises();

    expect(wrapper.find('[data-testid="customer-cookie-preferences-section"]').exists()).toBe(true);

    // Expand privacy panel and click Allow All
    await wrapper.find('[data-testid="toggle-privacy-card-btn"]').trigger('click');
    await flushPromises();
    const allowAllBtn = wrapper.findAll('button').find((b) => b.text().includes('Allow All'));
    expect(allowAllBtn).toBeDefined();
    await allowAllBtn.trigger('click');
    await flushPromises();

    expect(consent.hasConsented.value).toBe(true);
    expect(wrapper.find('[data-testid="customer-cookie-preferences-section"]').exists()).toBe(false);

    // Resetting cookies brings the card back
    consent.resetConsent();
    await flushPromises();
    expect(wrapper.find('[data-testid="customer-cookie-preferences-section"]').exists()).toBe(true);
  });
});
