import { describe, expect, it, vi, beforeEach } from 'vitest';
import { nextTick } from 'vue';

const { mockApi, mockToast } = vi.hoisted(() => ({
  mockApi: {
    get: vi.fn(),
    post: vi.fn(),
  },
  mockToast: {
    success: vi.fn(),
    error: vi.fn(),
  },
}));

vi.mock('@/shared/api/client', () => ({
  default: mockApi,
}));

vi.mock('@/core/composables/useToast', () => ({
  useToast: () => mockToast,
}));

import { useContactCms } from '../composables/useContactCms';

describe('useContactCms', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('extracts google maps iframe src and coordinates, persists them on save, and restores them on reload', async () => {
    const embedSrc = 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3941.5!2d7.891234!3d8.862345';
    const iframeHtml = `<iframe src="${embedSrc}" width="600" height="450"></iframe>`;

    mockApi.get.mockResolvedValueOnce({
      data: {
        data: {
          contact_address: 'Old Address',
          contact_map_iframe: '',
          latitude: '',
          longitude: '',
        },
      },
    });

    const cms = useContactCms();
    await cms.fetchContent();

    cms.content.value.contact_map_iframe = iframeHtml;
    await nextTick();

    expect(cms.extractedMapSrc.value).toBe(embedSrc);
    expect(cms.content.value.latitude).toBe('8.862345');
    expect(cms.content.value.longitude).toBe('7.891234');

    mockApi.post.mockResolvedValueOnce({
      data: {
        data: {
          contact_map_iframe: embedSrc,
          latitude: '8.862345',
          longitude: '7.891234',
        },
      },
    });

    await cms.saveContent(null);

    const [, postedFormData] = mockApi.post.mock.calls[0];
    expect(postedFormData.get('settings[contact_map_iframe]')).toBe(embedSrc);
    expect(postedFormData.get('settings[latitude]')).toBe('8.862345');
    expect(postedFormData.get('settings[longitude]')).toBe('7.891234');
    expect(cms.content.value.contact_map_iframe).toBe(embedSrc);
    expect(mockToast.success).toHaveBeenCalled();
  });

  it('loads, tracks dirty state for, and persists page_hero_contact_height', async () => {
    mockApi.get.mockResolvedValueOnce({
      data: {
        data: {
          page_hero_contact_height: 55,
        },
      },
    });

    const cms = useContactCms();
    await cms.fetchContent();

    expect(cms.heroHeight.value).toBe(55);
    expect(cms.isDirty.value).toBe(false);

    cms.heroHeight.value = 72;
    expect(cms.isDirty.value).toBe(true);

    mockApi.post.mockResolvedValueOnce({
      data: {
        data: {
          page_hero_contact_height: 72,
        },
      },
    });

    await cms.saveContent(null);

    const [, postedFormData] = mockApi.post.mock.calls[0];
    expect(postedFormData.get('settings[page_hero_contact_height]')).toBe('72');
    expect(cms.heroHeight.value).toBe(72);
    expect(cms.isDirty.value).toBe(false);
  });

  it('clamps out-of-range height before saving and ignores duplicate concurrent submits', async () => {
    mockApi.get.mockResolvedValueOnce({
      data: {
        data: { page_hero_contact_height: 80 },
      },
    });

    const cms = useContactCms();
    await cms.fetchContent();
    cms.heroHeight.value = 500;

    let resolvePost;
    mockApi.post.mockReturnValueOnce(
      new Promise((resolve) => {
        resolvePost = resolve;
      })
    );

    const firstSave = cms.saveContent(null);
    const secondSave = cms.saveContent(null);
    expect(mockApi.post).toHaveBeenCalledTimes(1);

    resolvePost({
      data: {
        data: { page_hero_contact_height: 120 },
      },
    });
    await Promise.all([firstSave, secondSave]);

    const [, postedFormData] = mockApi.post.mock.calls[0];
    expect(postedFormData.get('settings[page_hero_contact_height]')).toBe('120');
    expect(cms.heroHeight.value).toBe(120);
  });

  it('preserves explicit shop coordinates when pasting a viewport-only Google Maps embed iframe', async () => {
    mockApi.get.mockResolvedValueOnce({
      data: {
        data: {
          contact_address: 'Angwan Kare, BCG, Keffi',
          contact_map_iframe: '',
          latitude: '8.854541',
          longitude: '7.915391',
        },
      },
    });

    const cms = useContactCms();
    await cms.fetchContent();

    // Google embed pb URL only carries the camera-shifted viewport center (!2d7.912816!3d8.854541)
    cms.content.value.contact_map_iframe =
      'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3747.2!2d7.912816474778706!3d8.854541291200023!2m3!1f0!2f0!3f0!3m3!1m2!1s0x1051e54bcfbf10c1%3A0x27584741dd53f8e5!2sCandycutz';
    await nextTick();

    expect(cms.content.value.latitude).toBe('8.854541');
    expect(cms.content.value.longitude).toBe('7.915391');
  });
});
