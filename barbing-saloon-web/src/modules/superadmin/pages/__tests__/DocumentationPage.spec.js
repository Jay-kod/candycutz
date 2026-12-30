import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { defineComponent, h } from 'vue';
import superAdminRoutes from '@/portals/superadmin/routes';
import adminRoutes from '@/portals/admin/routes';

const mockDocsList = vi.fn();
const mockDocBySlug = vi.fn();
const mockDocsOpenApi = vi.fn();
const mockPush = vi.fn();
const mockToastSuccess = vi.fn();
const mockToastError = vi.fn();

const routeState = {
  params: {},
};

vi.mock('vue-router', () => ({
  useRoute: () => routeState,
  useRouter: () => ({ push: mockPush }),
}));

vi.mock('@/shared/api/old_superadminApi', () => ({
  superadminApi: {
    docsList: (...args) => mockDocsList(...args),
    docBySlug: (...args) => mockDocBySlug(...args),
    docsOpenApi: (...args) => mockDocsOpenApi(...args),
  },
}));

vi.mock('@/portals/superadmin/layouts/SuperAdminLayout.vue', () => ({
  default: defineComponent({
    name: 'SuperAdminLayout',
    setup(_, { slots }) {
      return () => h('div', { 'data-testid': 'superadmin-layout' }, slots.default?.());
    },
  }),
}));

vi.mock('@/core/composables/useToast', () => ({
  useToast: () => ({
    success: mockToastSuccess,
    error: mockToastError,
  }),
}));

import DocumentationPage from '../DocumentationPage.vue';

function makeCatalog(docs) {
  return {
    data: {
      data: {
        documents: docs || [
          {
            slug: 'readme',
            title: 'Platform Overview (README)',
            category: 'Overview',
            summary: 'Top-level architecture and quality gates.',
            reading_time_minutes: 4,
          },
          {
            slug: 'security',
            title: 'Security & Compliance Manual',
            category: 'Security & Access',
            summary: 'Seven-layer security controls.',
            reading_time_minutes: 5,
          },
        ],
        categories: ['Overview', 'Security & Access'],
        total: (docs || []).length || 2,
        catalog_total: 14,
        openapi_available: true,
      },
    },
  };
}

describe('DocumentationPage.vue (Super Admin Secure Vault)', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    routeState.params = {};
    mockDocsList.mockResolvedValue(makeCatalog());
    mockDocBySlug.mockResolvedValue({
      data: {
        data: {
          slug: 'readme',
          title: 'Platform Overview (README)',
          category: 'Overview',
          source_path: 'README.md',
          size_bytes: 2048,
          reading_time_minutes: 4,
          updated_at: '2026-12-30T15:00:00+00:00',
          markdown: '# CandyCutz\n\nOverview paragraph.',
          html: '<h1 id="candycutz">CandyCutz</h1><p>Overview paragraph.</p><script>window.__xss=true</script>',
          headings: [{ level: 1, text: 'CandyCutz', id: 'candycutz' }],
          slug_map: { 'SECURITY.md': 'security', 'docs/SECURITY.md': 'security' },
        },
      },
    });
    mockDocsOpenApi.mockResolvedValue({
      data: {
        data: {
          openapi: '3.0.3',
          info: { title: 'CandyCutz API' },
          paths: {},
        },
      },
    });
  });

  it('registers /superadmin/docs strictly on the Super Admin portal without exposing Admin routes', () => {
    const docsRoute = superAdminRoutes.find((r) => r.path === '/superadmin/docs');
    expect(docsRoute).toBeTruthy();
    expect(docsRoute.meta.requiresAuth).toBe(true);
    expect(docsRoute.meta.roles).toEqual(['super_admin']);

    const adminDocs = adminRoutes.find((r) => r.path.includes('docs'));
    expect(adminDocs).toBeUndefined();
  });

  it('loads catalog and renders DOMPurify-sanitized HTML while stripping script tags', async () => {
    const wrapper = mount(DocumentationPage);
    await flushPromises();

    expect(mockDocsList).toHaveBeenCalledTimes(1);
    expect(mockDocBySlug).toHaveBeenCalledWith('readme');
    expect(wrapper.text()).toContain('System Documentation Vault');
    expect(wrapper.text()).toContain('Platform Overview (README)');
    expect(wrapper.find('article script').exists()).toBe(false);
  });

  it('navigates when selecting another document and supports OpenAPI download', async () => {
    globalThis.URL.createObjectURL = vi.fn(() => 'blob:mock-url');
    globalThis.URL.revokeObjectURL = vi.fn();

    const wrapper = mount(DocumentationPage);
    await flushPromises();

    const securityBtn = wrapper.findAll('nav button').find((btn) => btn.text().includes('Security & Compliance Manual'));
    expect(securityBtn).toBeTruthy();
    await securityBtn.trigger('click');
    expect(mockPush).toHaveBeenCalledWith('/superadmin/docs/security');

    const downloadBtn = wrapper.findAll('button').find((btn) => btn.text().includes('Download OpenAPI JSON'));
    await downloadBtn.trigger('click');
    await flushPromises();

    expect(mockDocsOpenApi).toHaveBeenCalledTimes(1);
    expect(mockToastSuccess).toHaveBeenCalled();
  });

  it('searches the catalog cleanly', async () => {
    vi.useFakeTimers();
    const wrapper = mount(DocumentationPage);
    await flushPromises();

    const input = wrapper.find('input[type="search"]');
    await input.setValue('Paystack');
    vi.advanceTimersByTime(260);
    await flushPromises();

    expect(mockDocsList).toHaveBeenLastCalledWith({ search: 'Paystack' });
    vi.useRealTimers();
  });
});
