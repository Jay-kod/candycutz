import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { ref } from 'vue';
import BarberProfilePage from '../ProfilePage.vue';
import { useCookieConsent, CONSENT_COOKIE_NAME } from '@/shared/composables/useCookieConsent';

vi.mock('@/portals/barber/layouts/BarberLayout.vue', () => ({
  default: {
    name: 'BarberLayout',
    template: '<div><slot /></div>',
  },
}));

vi.mock('@/core/composables/useTheme', () => ({
  useTheme: () => ({ isDark: ref(false) }),
}));

vi.mock('@/components/ThemeToggleSwitch.vue', () => ({
  default: { template: '<div data-testid="theme-toggle" />' },
}));

vi.mock('@/shared/components/EmailVerificationCard.vue', () => ({
  default: { template: '<div data-testid="email-card" />' },
}));

vi.mock('../../components/profile/ProfileHeader.vue', () => ({
  default: { template: '<div data-testid="profile-header" />' },
}));

vi.mock('../../components/profile/ProfilePersonalCard.vue', () => ({
  default: { template: '<div data-testid="profile-personal" />' },
}));

vi.mock('../../components/profile/BarberSpecialtiesCard.vue', () => ({
  default: { template: '<div data-testid="barber-specialties" />' },
}));

vi.mock('../../components/profile/ProfileSkeleton.vue', () => ({
  default: { template: '<div data-testid="profile-skeleton" />' },
}));

vi.mock('../../composables/useBarberProfile', () => ({
  useBarberProfile: () => ({
    loading: ref(false),
    saving: ref(false),
    form: ref({ email: 'barber@candycutz.com', specialties: [] }),
    allStyles: ref([]),
    toggleSpecialty: vi.fn(),
    addSpecialty: vi.fn(),
    onAvatarSelected: vi.fn(),
    onCoverSelected: vi.fn(),
    saveProfile: vi.fn(),
  }),
}));

vi.mock('@/core/composables/useToast', () => ({
  useToast: () => ({
    success: vi.fn(),
    error: vi.fn(),
    info: vi.fn(),
    warning: vi.fn(),
  }),
}));

describe('Barber ProfilePage.vue', () => {
  beforeEach(() => {
    localStorage.clear();
    document.cookie = `${CONSENT_COOKIE_NAME}=; Path=/; Max-Age=0`;
    const consent = useCookieConsent();
    consent.syncCookieConsentUser(null);
    consent.resetConsent();
  });

  it('shows cookie preferences card before selection, hides it after selection, and shows it again on reset', async () => {
    const consent = useCookieConsent();
    const wrapper = mount(BarberProfilePage);
    await flushPromises();

    expect(wrapper.find('[data-testid="user-profile-cookie-card"]').exists()).toBe(true);

    const essentialBtn = wrapper.findAll('button').find((b) => b.text().includes('Essential Only'));
    expect(essentialBtn).toBeDefined();
    await essentialBtn.trigger('click');
    await flushPromises();

    expect(consent.hasConsented.value).toBe(true);
    expect(wrapper.find('[data-testid="user-profile-cookie-card"]').exists()).toBe(false);

    consent.resetConsent();
    await flushPromises();

    expect(wrapper.find('[data-testid="user-profile-cookie-card"]').exists()).toBe(true);
  });
});
