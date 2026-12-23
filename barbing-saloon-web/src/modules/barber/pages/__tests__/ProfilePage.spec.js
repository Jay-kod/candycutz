import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { ref } from 'vue';
import BarberProfilePage from '../ProfilePage.vue';
import { useCookieConsent, CONSENT_COOKIE_NAME } from '@/shared/composables/useCookieConsent';

const mockHasUnsavedChanges = ref(false);
const mockSaving = ref(false);
const mockSaveProfile = vi.fn();
const mockDiscardChanges = vi.fn();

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
  default: {
    props: ['hasUnsavedChanges'],
    template: '<div data-testid="profile-header" :data-unsaved="hasUnsavedChanges" />',
  },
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
    saving: mockSaving,
    hasUnsavedChanges: mockHasUnsavedChanges,
    form: ref({ email: 'barber@candycutz.com', specialties: [] }),
    allStyles: ref([]),
    toggleSpecialty: vi.fn(),
    addSpecialty: vi.fn(),
    onAvatarSelected: vi.fn(),
    onCoverSelected: vi.fn(),
    discardChanges: mockDiscardChanges,
    saveProfile: mockSaveProfile,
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
    vi.clearAllMocks();
    mockHasUnsavedChanges.value = false;
    mockSaving.value = false;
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

  it('hides the floating save bar when there are no unsaved changes and shows it when dirty', async () => {
    const wrapper = mount(BarberProfilePage);
    await flushPromises();

    expect(wrapper.find('[data-test="floating-save-bar"]').exists()).toBe(false);
    expect(wrapper.find('[data-test="save-profile-btn"]').exists()).toBe(false);

    mockHasUnsavedChanges.value = true;
    await flushPromises();

    const saveBar = wrapper.find('[data-test="floating-save-bar"]');
    expect(saveBar.exists()).toBe(true);

    await wrapper.find('[data-test="save-profile-btn"]').trigger('click');
    expect(mockSaveProfile).toHaveBeenCalledTimes(1);

    await wrapper.find('[data-test="discard-profile-btn"]').trigger('click');
    expect(mockDiscardChanges).toHaveBeenCalledTimes(1);
  });
});
