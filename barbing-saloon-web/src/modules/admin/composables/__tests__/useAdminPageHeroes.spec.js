import { describe, it, expect, vi, beforeEach } from 'vitest';
import { defineComponent } from 'vue';
import { mount, flushPromises } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import { useAdminPageHeroes } from '../useAdminPageHeroes';
import client from '@/shared/api/client';
import { usePublicContentStore } from '@/core/stores/publicContent.store';

vi.mock('@/shared/api/client', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
  },
}));

vi.mock('@/core/composables/useToast', () => ({
  useToast: () => ({
    success: vi.fn(),
    error: vi.fn(),
  }),
}));

const mountHarness = () => {
  let composable;
  const Harness = defineComponent({
    setup() {
      composable = useAdminPageHeroes();
      return {};
    },
    template: '<div />',
  });
  const wrapper = mount(Harness);
  return { wrapper, composable };
};

describe('useAdminPageHeroes', () => {
  beforeEach(() => {
    window.sessionStorage.clear();
    setActivePinia(createPinia());
    vi.clearAllMocks();
  });

  it('syncs split Home headline keys and clears public settings cache on save', async () => {
    client.get.mockResolvedValueOnce({
      data: {
        data: {
          cta_title: 'Fresh Cut. Zero Stress.',
          cta_title_part_one: 'Fresh Cut.',
          cta_title_part_two: 'Zero Stress.',
          cta_subtitle: 'Old subtitle',
          hero_overlay_opacity: '45',
          hero_overlay_color: '#D4AF37',
          hero_height: '110',
        },
      },
    });

    const store = usePublicContentStore();
    store.settings = { cta_title: 'Fresh Cut. Zero Stress.' };
    store.settingsLastFetched = Date.now();
    const clearSpy = vi.spyOn(store, 'clearSettingsCache');

    const { wrapper, composable } = mountHarness();
    await flushPromises();

    composable.form.title = 'Sharp Style. Always Ready.';
    composable.form.subtitle = 'Book your barber in seconds.';
    composable.form.opacity = 55;
    composable.form.color = '#112233';
    composable.form.height = 95;

    client.post.mockResolvedValueOnce({
      data: {
        data: {
          cta_title: 'Sharp Style. Always Ready.',
          cta_title_part_one: 'Sharp Style.',
          cta_title_part_two: 'Always Ready.',
          cta_subtitle: 'Book your barber in seconds.',
          hero_title: 'Sharp Style. Always Ready.',
          hero_subtitle: 'Book your barber in seconds.',
          hero_overlay_opacity: '55',
          hero_overlay_color: '#112233',
          hero_height: '95',
        },
      },
    });

    const saved = await composable.save();
    expect(saved).toBe(true);
    expect(client.post).toHaveBeenCalledTimes(1);

    const [, formData] = client.post.mock.calls[0];
    expect(formData.get('settings[cta_title]')).toBe('Sharp Style. Always Ready.');
    expect(formData.get('settings[cta_title_part_one]')).toBe('Sharp Style.');
    expect(formData.get('settings[cta_title_part_two]')).toBe('Always Ready.');
    expect(formData.get('settings[hero_title]')).toBe('Sharp Style. Always Ready.');
    expect(formData.get('settings[cta_subtitle]')).toBe('Book your barber in seconds.');
    expect(formData.get('settings[hero_subtitle]')).toBe('Book your barber in seconds.');
    expect(formData.get('settings[page_hero_home_height]')).toBe('95');
    expect(formData.get('settings[hero_height]')).toBe('95');
    expect(clearSpy).toHaveBeenCalledTimes(1);

    wrapper.unmount();
  });
});
