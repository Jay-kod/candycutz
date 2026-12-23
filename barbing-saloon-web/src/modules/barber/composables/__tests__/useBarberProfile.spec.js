import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { defineComponent } from 'vue';
import { mount, flushPromises } from '@vue/test-utils';
import { useBarberProfile } from '../useBarberProfile';
import api from '@/shared/api/client';

const mockSetUser = vi.fn();
const mockFetchUser = vi.fn().mockResolvedValue({});
const mockToast = {
  success: vi.fn(),
  error: vi.fn(),
};

vi.mock('@/shared/api/client', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
  },
}));

vi.mock('@/modules/auth/store/auth.store', () => ({
  useAuthStore: () => ({
    user: { id: 2, name: 'Obo Barber', username: 'obo_cuts', email: 'obo@candycutz.com' },
    setUser: mockSetUser,
    fetchUser: mockFetchUser,
  }),
}));

vi.mock('@/core/composables/useToast', () => ({
  useToast: () => mockToast,
}));

function mountComposable() {
  let state;
  const Harness = defineComponent({
    setup() {
      state = useBarberProfile();
      return () => null;
    },
  });
  const wrapper = mount(Harness);
  return { wrapper, state };
}

describe('useBarberProfile', () => {
  const originalCreateObjectUrl = URL.createObjectURL;
  const originalRevokeObjectUrl = URL.revokeObjectURL;

  beforeEach(() => {
    vi.clearAllMocks();
    URL.createObjectURL = vi.fn(() => 'blob:mock-preview-url');
    URL.revokeObjectURL = vi.fn();

    api.get.mockResolvedValue({
      data: {
        data: {
          user: {
            id: 2,
            name: 'Obo Barber',
            username: 'obo_cuts',
            email: 'obo@candycutz.com',
            phone: '+2348012345678',
            avatar_url: 'https://example.com/avatar.jpg',
            cover_image_url: 'https://example.com/cover.jpg',
          },
          barber: {
            bio: 'Sharp fades.',
            instagram_url: 'obo_cuts',
            specialties: ['Classic Fade', 'Full Beard Trim'],
          },
        },
      },
    });
  });

  afterEach(() => {
    URL.createObjectURL = originalCreateObjectUrl;
    URL.revokeObjectURL = originalRevokeObjectUrl;
  });

  it('tracks dirty state accurately across text edits, specialty toggles, and reverts', async () => {
    const { state } = mountComposable();
    await flushPromises();

    expect(state.loading.value).toBe(false);
    expect(state.hasUnsavedChanges.value).toBe(false);

    state.form.name = 'Obo Master';
    expect(state.hasUnsavedChanges.value).toBe(true);

    state.form.name = 'Obo Barber';
    expect(state.hasUnsavedChanges.value).toBe(false);

    state.toggleSpecialty('High Fade');
    expect(state.hasUnsavedChanges.value).toBe(true);

    state.toggleSpecialty('High Fade');
    expect(state.hasUnsavedChanges.value).toBe(false);
  });

  it('marks dirty when avatar or cover file is selected and restores baseline on discardChanges', async () => {
    const { state } = mountComposable();
    await flushPromises();

    state.form.name = 'Edited Name';
    const file = new File(['img'], 'new-avatar.png', { type: 'image/png' });
    state.onAvatarSelected(file);

    expect(state.hasUnsavedChanges.value).toBe(true);
    expect(state.form.profile_image).toBe('blob:mock-preview-url');

    state.discardChanges();

    expect(state.hasUnsavedChanges.value).toBe(false);
    expect(state.form.name).toBe('Obo Barber');
    expect(state.form.profile_image).toBe('https://example.com/avatar.jpg');
    expect(URL.revokeObjectURL).toHaveBeenCalledWith('blob:mock-preview-url');
  });

  it('resets dirty state after saveProfile succeeds', async () => {
    api.post.mockResolvedValue({
      data: {
        data: {
          user: {
            id: 2,
            name: 'Obo Updated',
            email: 'obo@candycutz.com',
            avatar_url: 'https://example.com/avatar.jpg',
            cover_image_url: 'https://example.com/cover.jpg',
          },
          barber: {},
        },
      },
    });

    const { state } = mountComposable();
    await flushPromises();

    state.form.name = 'Obo Updated';
    expect(state.hasUnsavedChanges.value).toBe(true);

    await state.saveProfile();
    await flushPromises();

    expect(state.hasUnsavedChanges.value).toBe(false);
    expect(mockToast.success).toHaveBeenCalled();
  });
});
