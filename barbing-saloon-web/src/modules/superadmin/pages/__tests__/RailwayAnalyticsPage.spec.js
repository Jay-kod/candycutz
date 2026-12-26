import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { defineComponent, h } from 'vue';
import superAdminRoutes from '@/portals/superadmin/routes';
import adminRoutes from '@/portals/admin/routes';

const mockOverview = vi.fn();
const mockLogs = vi.fn();
const mockTestConn = vi.fn();
const mockSaveSettings = vi.fn();
const mockToastSuccess = vi.fn();
const mockToastError = vi.fn();

vi.mock('@/shared/api/old_superadminApi', () => ({
  superadminApi: {
    railwayOverview: (...args) => mockOverview(...args),
    railwayDeploymentLogs: (...args) => mockLogs(...args),
    railwayTestConnection: (...args) => mockTestConn(...args),
    saveRailwaySettings: (...args) => mockSaveSettings(...args),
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

import RailwayAnalyticsPage from '../RailwayAnalyticsPage.vue';

function makeOverview(overrides = {}) {
  return {
    configured: true,
    connected: true,
    error: null,
    usage_notice: null,
    config: {
      token_configured: true,
      token_hint: '****7654',
      project_id: '8a9e0ab0-ab7d-46ee-9e3f-0e341ba4bc80',
      environment_id: 'env_prod',
      monthly_budget_usd: 5,
    },
    project: { id: '8a9e0ab0-ab7d-46ee-9e3f-0e341ba4bc80', name: 'candycutz' },
    environment: { id: 'env_prod', name: 'production' },
    summary: {
      total_services: 2,
      healthy_services: 1,
      deploying_services: 0,
      failed_services: 1,
      current_spend_usd: 4.1,
      estimated_monthly_usd: 4.85,
      monthly_budget_usd: 5,
      budget_used_percent: 97,
      quota_status: 'critical',
    },
    usage: {
      cpu_vcpu_min: 4200,
      memory_gb_min: 8400,
      network_tx_gb: 2.34,
      disk_gb_min: 120,
      current_spend_usd: 4.1,
      estimated_monthly_usd: 4.85,
    },
    services: [
      {
        id: 'svc_api',
        name: 'candycutz-api',
        status: 'SUCCESS',
        latest_deployment_id: 'dep_api_1001',
        deployed_at: '2026-12-26T14:00:00Z',
        url: 'candycutz-api.up.railway.app',
        commit_message: 'security hardening',
        commit_hash: 'ce6a7af',
      },
      {
        id: 'svc_web',
        name: 'candycutz-web',
        status: 'FAILED',
        latest_deployment_id: 'dep_web_1002',
        deployed_at: '2026-12-26T15:00:00Z',
        url: 'candycutz-web.up.railway.app',
        commit_message: 'walk-in redesign',
        commit_hash: '1e7ac1a',
      },
    ],
    recent_deployments: [
      {
        id: 'dep_web_1002',
        service_name: 'candycutz-web',
        status: 'FAILED',
        created_at: '2026-12-26T15:00:00Z',
      },
    ],
    checked_at: '2026-12-26T16:00:00Z',
    ...overrides,
  };
}

describe('Railway Monitor exclusivity & page', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('registers /superadmin/railway strictly inside superAdminRoutes', () => {
    const route = superAdminRoutes.find((r) => r.path === '/superadmin/railway');
    expect(route).toBeTruthy();
    expect(route.meta?.roles).toEqual(['super_admin']);
    expect(adminRoutes.find((r) => r.path.includes('railway'))).toBeUndefined();
  });

  it('renders inline setup panel when unconfigured and saves credentials', async () => {
    mockOverview
      .mockResolvedValueOnce({ data: { data: makeOverview({ configured: false, connected: false, services: [], recent_deployments: [] }) } })
      .mockResolvedValueOnce({ data: { data: makeOverview() } });
    mockSaveSettings.mockResolvedValueOnce({ data: { success: true } });

    const wrapper = mount(RailwayAnalyticsPage);
    await flushPromises();

    expect(wrapper.find('[data-test="railway-config-panel"]').exists()).toBe(true);
    await wrapper.find('[data-test="railway-token-input"]').setValue('rw_tok_live_abc');
    await wrapper.find('form').trigger('submit.prevent');
    await flushPromises();

    expect(mockSaveSettings).toHaveBeenCalledWith(
      expect.objectContaining({
        api_token: 'rw_tok_live_abc',
        project_id: '8a9e0ab0-ab7d-46ee-9e3f-0e341ba4bc80',
      })
    );
    expect(mockToastSuccess).toHaveBeenCalled();
  });

  it('renders quota warning, soft status-tinted service cards, refresh, and deployment log modal', async () => {
    mockOverview.mockResolvedValue({ data: { data: makeOverview() } });
    mockLogs
      .mockResolvedValueOnce({ data: { data: { logs: [{ timestamp: '2026-12-26T15:00:01Z', severity: 'info', message: 'Starting nginx...' }] } } })
      .mockResolvedValueOnce({ data: { data: { logs: [{ timestamp: '2026-12-26T14:59:00Z', severity: 'error', message: 'Quota exceeded' }] } } });

    const wrapper = mount(RailwayAnalyticsPage);
    await flushPromises();

    expect(wrapper.find('[data-test="railway-quota-banner"]').text()).toContain('97%');

    const serviceCards = wrapper.findAll('[data-test="railway-service-card"]');
    expect(serviceCards).toHaveLength(2);
    expect(serviceCards[0].classes()).toContain('bg-emerald-50/75');
    expect(serviceCards[1].classes()).toContain('bg-rose-50/80');
    expect(serviceCards[0].find('.w-1').exists()).toBe(false);

    await wrapper.find('[data-test="railway-refresh-btn"]').trigger('click');
    await flushPromises();
    expect(mockOverview).toHaveBeenLastCalledWith({ force: 1 });

    await wrapper.findAll('[data-test="view-service-logs"]')[0].trigger('click');
    await flushPromises();
    expect(wrapper.find('[data-test="railway-logs-modal"]').exists()).toBe(true);
    expect(wrapper.text()).toContain('Starting nginx...');

    await wrapper.find('[data-test="log-tab-build"]').trigger('click');
    await flushPromises();
    expect(wrapper.text()).toContain('Quota exceeded');
  });
});
