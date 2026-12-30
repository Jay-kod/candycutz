import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { defineComponent, h } from 'vue';
import superAdminRoutes from '@/portals/superadmin/routes';
import adminRoutes from '@/portals/admin/routes';

const mockOverview = vi.fn();
const mockMetrics = vi.fn();
const mockProbe = vi.fn();
const mockRestart = vi.fn();
const mockRedeploy = vi.fn();
const mockLogs = vi.fn();
const mockTestConn = vi.fn();
const mockSaveSettings = vi.fn();
const mockToastSuccess = vi.fn();
const mockToastError = vi.fn();
const mockConfirm = vi.fn();

vi.mock('@/shared/api/old_superadminApi', () => ({
  superadminApi: {
    railwayOverview: (...args) => mockOverview(...args),
    railwayMetrics: (...args) => mockMetrics(...args),
    railwayProbe: (...args) => mockProbe(...args),
    railwayRestartDeployment: (...args) => mockRestart(...args),
    railwayRedeployService: (...args) => mockRedeploy(...args),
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

vi.mock('@/core/composables/useConfirm', () => ({
  useConfirm: () => ({
    confirm: mockConfirm,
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
      days_until_budget_cap: 5,
    },
    usage: {
      cpu_vcpu_min: 4200,
      memory_gb_min: 8400,
      network_tx_gb: 2.34,
      disk_gb_min: 120,
      current_spend_usd: 4.1,
      estimated_monthly_usd: 4.85,
    },
    volumes: [
      {
        id: 'vi_1',
        name: 'candycutz-api-volume',
        mount_path: '/app/storage/app',
        service_id: 'svc_api',
        service_name: 'candycutz-api',
        used_mb: 104.5,
        size_mb: 500,
        used_percent: 20.9,
        status: 'healthy',
        state: 'READY',
        region: 'ams',
      },
    ],
    service_usage: [
      {
        service_id: 'svc_api',
        service_name: 'candycutz-api',
        cpu_vcpu_min: 3000,
        memory_gb_min: 6000,
        network_tx_gb: 1.8,
        disk_gb_min: 90,
        current_spend_usd: 2.86,
        share_percent: 69.8,
      },
    ],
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
        usage: {
          service_id: 'svc_api',
          service_name: 'candycutz-api',
          cpu_vcpu_min: 3000,
          memory_gb_min: 6000,
          network_tx_gb: 1.8,
          disk_gb_min: 90,
          current_spend_usd: 2.86,
          share_percent: 69.8,
        },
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

function makeMetrics(range = '24h') {
  return {
    configured: true,
    range,
    service_id: null,
    series: {
      cpu: {
        unit: 'vCPU',
        current: 0.42,
        peak: 0.88,
        avg: 0.35,
        points: [
          { ts: 1798300000, value: 0.21 },
          { ts: 1798300900, value: 0.88 },
          { ts: 1798301800, value: 0.42 },
        ],
      },
      memory: {
        unit: 'GB',
        current: 0.31,
        peak: 0.4,
        avg: 0.29,
        points: [
          { ts: 1798300000, value: 0.25 },
          { ts: 1798301800, value: 0.31 },
        ],
      },
      network_tx: {
        unit: 'GB',
        current: 0.02,
        peak: 0.05,
        avg: 0.02,
        points: [
          { ts: 1798300000, value: 0.01 },
          { ts: 1798301800, value: 0.02 },
        ],
      },
    },
    checked_at: '2026-12-26T16:00:00Z',
  };
}

describe('Railway Monitor exclusivity & upgraded dashboard', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    document.body.innerHTML = '';
    mockMetrics.mockResolvedValue({ data: { data: makeMetrics('24h') } });
  });

  it('registers /superadmin/railway strictly inside superAdminRoutes', () => {
    const route = superAdminRoutes.find((r) => r.path === '/superadmin/railway');
    expect(route).toBeTruthy();
    expect(route.meta?.roles).toEqual(['super_admin']);
    expect(adminRoutes.find((r) => r.path.includes('railway'))).toBeUndefined();
  });

  it('renders inline setup panel when unconfigured and saves credentials', async () => {
    mockOverview
      .mockResolvedValueOnce({ data: { data: makeOverview({ configured: false, connected: false, services: [], volumes: [], service_usage: [], recent_deployments: [] }) } })
      .mockResolvedValueOnce({ data: { data: makeOverview() } });
    mockSaveSettings.mockResolvedValueOnce({ data: { success: true } });

    const wrapper = mount(RailwayAnalyticsPage, { attachTo: document.body });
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
    wrapper.unmount();
  });

  it('renders volumes, per-service cost breakdown, time-series charts, probes, confirmed actions, and smart log filters', async () => {
    mockOverview.mockResolvedValue({ data: { data: makeOverview() } });
    mockProbe.mockResolvedValueOnce({
      data: {
        data: {
          probes: [{ service_id: 'svc_api', service_name: 'candycutz-api', ok: true, status_code: 200, latency_ms: 41.2 }],
        },
      },
    });
    mockConfirm.mockResolvedValue(true);
    mockRestart.mockResolvedValueOnce({ data: { data: { ok: true } } });
    mockRedeploy.mockResolvedValueOnce({ data: { data: { ok: true } } });
    mockLogs
      .mockResolvedValueOnce({
        data: {
          data: {
            logs: [
              { timestamp: '2026-12-26T15:00:01Z', severity: 'info', message: 'Starting nginx...' },
              { timestamp: '2026-12-26T15:00:05Z', severity: 'error', message: 'Upstream timeout' },
            ],
          },
        },
      })
      .mockResolvedValueOnce({
        data: {
          data: { logs: [{ timestamp: '2026-12-26T14:59:00Z', severity: 'error', message: 'Quota exceeded' }] },
        },
      });

    const wrapper = mount(RailwayAnalyticsPage, { attachTo: document.body });
    await flushPromises();

    // KPI & mobile formatting + budget cap days
    expect(wrapper.find('[data-test="railway-quota-banner"]').text()).toContain('97%');
    expect(wrapper.find('[data-test="railway-kpi-spend"]').text()).toContain('~5d left');
    expect(wrapper.find('[data-test="railway-kpi-compute"]').text()).toContain('GBm RAM');

    // Volumes & Cost Breakdown
    expect(wrapper.find('[data-test="railway-volumes-section"]').text()).toContain('candycutz-api-volume');
    expect(wrapper.find('[data-test="railway-volumes-section"]').text()).toContain('104.5 MB / 500 MB');
    expect(wrapper.find('[data-test="railway-cost-breakdown"]').text()).toContain('$2.86');

    // Metrics Charts & range switch
    expect(wrapper.find('[data-test="metrics-chart-cpu"]').exists()).toBe(true);
    await wrapper.find('[data-test="metrics-range-1h"]').trigger('click');
    await flushPromises();
    expect(mockMetrics).toHaveBeenLastCalledWith({ range: '1h' });

    // Service Cards + Probe + Confirmed Restart & Redeploy
    const serviceCards = wrapper.findAll('[data-test="railway-service-card"]');
    expect(serviceCards).toHaveLength(2);
    expect(serviceCards[0].classes()).toContain('bg-emerald-50/75');
    expect(serviceCards[1].classes()).toContain('bg-rose-50/80');

    await wrapper.find('[data-test="railway-probe-btn"]').trigger('click');
    await flushPromises();
    expect(wrapper.find('[data-test="service-probe-badge"]').text()).toContain('200 · 41.2ms');

    await wrapper.findAll('[data-test="restart-service-btn"]')[0].trigger('click');
    await flushPromises();
    expect(mockConfirm).toHaveBeenCalled();
    expect(mockRestart).toHaveBeenCalledWith('dep_api_1001');

    await wrapper.findAll('[data-test="redeploy-service-btn"]')[0].trigger('click');
    await flushPromises();
    expect(mockRedeploy).toHaveBeenCalledWith('svc_api');

    // Smart Log Viewer (Teleported to body, severity filtering, tab switch)
    await wrapper.findAll('[data-test="view-service-logs"]')[0].trigger('click');
    await flushPromises();
    const modal = document.body.querySelector('[data-test="railway-logs-modal"]');
    expect(modal).not.toBeNull();
    expect(modal.textContent).toContain('Starting nginx...');
    expect(modal.textContent).toContain('Upstream timeout');

    modal.querySelector('[data-test="log-severity-error"]').click();
    await flushPromises();
    expect(modal.textContent).not.toContain('Starting nginx...');
    expect(modal.textContent).toContain('Upstream timeout');

    modal.querySelector('[data-test="log-tab-build"]').click();
    await flushPromises();
    expect(modal.textContent).toContain('Quota exceeded');

    wrapper.unmount();
  });
});
