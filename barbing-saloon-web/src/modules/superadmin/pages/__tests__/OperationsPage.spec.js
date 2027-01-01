import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { defineComponent, h } from 'vue';
import superAdminRoutes from '@/portals/superadmin/routes';
import adminRoutes from '@/portals/admin/routes';

const mockOperations = vi.fn();
const mockRemediate = vi.fn();
const mockToastSuccess = vi.fn();
const mockToastError = vi.fn();
const mockClientGet = vi.fn();
const mockRouteQuery = { value: {} };

vi.mock('@/shared/api/old_superadminApi', () => ({
  superadminApi: {
    operations: (...args) => mockOperations(...args),
    remediateOperation: (...args) => mockRemediate(...args),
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

vi.mock('@/shared/api/client', () => ({
  default: {
    get: (...args) => mockClientGet(...args),
    patch: vi.fn(),
  },
}));

vi.mock('vue-router', async (importOriginal) => {
  const actual = await importOriginal();
  return {
    ...actual,
    useRoute: () => ({ query: mockRouteQuery.value }),
    RouterLink: defineComponent({
      props: ['to'],
      setup(props, { slots }) {
        return () => h('a', { href: typeof props.to === 'string' ? props.to : '' }, slots.default?.());
      },
    }),
  };
});

import OperationsPage from '../OperationsPage.vue';
import { useAdminSystemErrors } from '@/modules/admin/composables/useAdminSystemErrors';

function makeSampleReport(overrides = {}) {
  return {
    checked_at: '2026-12-18T12:00:00Z',
    overall_effectiveness_score: 68,
    overall_status: 'degraded',
    summary: {
      total_components: 15,
      healthy_count: 13,
      warning_count: 1,
      critical_count: 1,
      open_issues_count: 2,
      open_errors_count: 1,
      failed_jobs_count: 1,
    },
    pillars: [
      {
        id: 'booking_flow',
        name: 'Customer Booking Flow',
        description: 'Service discovery and bookings.',
        score: 72,
        status: 'attention',
        components: [{ id: 'database', name: 'Core Database Engine', status: 'healthy', score: 100 }],
        bottleneck: 'Payments, Paystack & Refunds (45%) — Breaker open',
      },
      {
        id: 'revenue_payments',
        name: 'Revenue, Payments & Refunds',
        description: 'Paystack checkout and refunds.',
        score: 55,
        status: 'degraded',
        components: [{ id: 'payments', name: 'Payments, Paystack & Refunds', status: 'critical', score: 45 }],
        bottleneck: 'Payments, Paystack & Refunds (45%) — Breaker open',
      },
      {
        id: 'security_access',
        name: 'Security, Encryption & Audit',
        description: 'Auth and encryption.',
        score: 100,
        status: 'optimal',
        components: [{ id: 'security_auth', name: 'Security, Encryption & OAuth', status: 'healthy', score: 100 }],
        bottleneck: null,
      },
      {
        id: 'storefront_cms',
        name: 'Public Storefront & Media',
        description: 'CMS speed and media.',
        score: 95,
        status: 'optimal',
        components: [{ id: 'cache_performance', name: 'Cache & Storefront Speed', status: 'healthy', score: 100 }],
        bottleneck: null,
      },
    ],
    components: [
      { id: 'database', name: 'Core Database Engine', weight: 12, status: 'healthy', effectiveness_score: 100, impact_summary: 'DB backbone', metrics: { driver: 'sqlite' }, performance: { effectiveness_band: 'Optimal', weighted_contribution: 12, max_contribution: 12, points_lost: 0, check_duration_ms: 1.4, efficiency_summary: 'Database responding in 1.4ms.', breakdown: [{ label: 'DB Ping', value: '1.4ms', status: 'ok', note: 'Primary link healthy' }], affected_pillars: ['Customer Booking Flow'] }, issues: [], fix_route: '/superadmin/health', fix_label: 'Open Health Checker', remediation_actions: [] },
      { id: 'booking_engine', name: 'Booking & Slot Engine', weight: 10, status: 'healthy', effectiveness_score: 100, impact_summary: 'Slots', metrics: { active_services: 5 }, performance: { effectiveness_band: 'Optimal', weighted_contribution: 10, max_contribution: 10, points_lost: 0, check_duration_ms: 2.1, efficiency_summary: 'Slots operational.', breakdown: [], affected_pillars: [] }, issues: [], fix_route: '/superadmin/appointments', fix_label: 'Open Appointments', remediation_actions: [] },
      {
        id: 'payments',
        name: 'Payments, Paystack & Refunds',
        weight: 10,
        status: 'critical',
        effectiveness_score: 45,
        impact_summary: 'Revenue',
        metrics: { circuit_breaker: 'open' },
        performance: {
          effectiveness_band: 'Critical',
          weighted_contribution: 4.5,
          max_contribution: 10,
          points_lost: 5.5,
          check_duration_ms: 2.8,
          efficiency_summary: 'Paystack breaker open, reducing effectiveness by 5.5 weighted pts.',
          breakdown: [{ label: 'Paystack Breaker', value: 'OPEN', status: 'fail', note: '5 consecutive failures' }],
          affected_pillars: ['Revenue, Payments & Refunds'],
        },
        issues: [{ id: 'payments:breaker_open', severity: 'critical', title: 'Paystack circuit breaker is OPEN', specific_error: 'State: open (5 failures)', effectiveness_impact: 'Card checkouts paused.', how_to_fix: ['Verify Paystack credentials.', 'Reset circuit breaker.'] }],
        fix_route: '/superadmin/payments',
        fix_label: 'Open Live Payments',
        remediation_actions: [{ action: 'reset_breaker', label: 'Reset Breaker', params: { target: 'paystack' } }],
      },
      { id: 'security_auth', name: 'Security, Encryption & OAuth', weight: 9, status: 'healthy', effectiveness_score: 100, impact_summary: 'Security', metrics: {}, performance: { effectiveness_band: 'Optimal', weighted_contribution: 9, max_contribution: 9, points_lost: 0, check_duration_ms: 1.8, efficiency_summary: 'Security clean.', breakdown: [], affected_pillars: [] }, issues: [], fix_route: '/superadmin/audit-logs', fix_label: 'Open Audit Trail', remediation_actions: [] },
      { id: 'email_delivery', name: 'Email & Customer Notifications', weight: 8, status: 'warning', effectiveness_score: 70, impact_summary: 'Email', metrics: { brevo_api_ready: 'No' }, performance: { effectiveness_band: 'Degraded', weighted_contribution: 5.6, max_contribution: 8, points_lost: 2.4, check_duration_ms: 1.5, efficiency_summary: 'Brevo key missing.', breakdown: [], affected_pillars: [] }, issues: [], fix_route: '/superadmin/brevo', fix_label: 'Open Brevo Email Setup', remediation_actions: [] },
      { id: 'cache_performance', name: 'Cache & Storefront Speed', weight: 6, status: 'healthy', effectiveness_score: 100, impact_summary: 'Cache', metrics: {}, performance: { effectiveness_band: 'Optimal', weighted_contribution: 6, max_contribution: 6, points_lost: 0, check_duration_ms: 0.9, efficiency_summary: 'Cache fast.', breakdown: [], affected_pillars: [] }, issues: [], fix_route: '/superadmin/health', fix_label: 'Open Health Checker', remediation_actions: [] },
      { id: 'background_queue', name: 'Background Jobs & Dead-Letter Queue', weight: 6, status: 'healthy', effectiveness_score: 100, impact_summary: 'Queue', metrics: {}, performance: { effectiveness_band: 'Optimal', weighted_contribution: 6, max_contribution: 6, points_lost: 0, check_duration_ms: 0.8, efficiency_summary: 'Queue clear.', breakdown: [], affected_pillars: [] }, issues: [], fix_route: '/superadmin/system-errors', fix_label: 'Open System Errors', remediation_actions: [] },
      { id: 'incident_monitor', name: 'Live Application Errors & Incidents', weight: 6, status: 'healthy', effectiveness_score: 100, impact_summary: 'Errors', metrics: {}, performance: { effectiveness_band: 'Optimal', weighted_contribution: 6, max_contribution: 6, points_lost: 0, check_duration_ms: 1.1, efficiency_summary: 'No unacknowledged errors.', breakdown: [], affected_pillars: [] }, issues: [], fix_route: '/superadmin/system-errors?error_id=42', fix_label: 'Inspect Error #42', remediation_actions: [] },
      { id: 'api_gate_traffic', name: 'API Gate, Rate Limiting & Traffic Shield', weight: 6, status: 'healthy', effectiveness_score: 100, impact_summary: 'Traffic shield', metrics: { requests_24h: 420 }, performance: { effectiveness_band: 'Optimal', weighted_contribution: 6, max_contribution: 6, points_lost: 0, check_duration_ms: 1.3, efficiency_summary: '420 requests in 24h.', breakdown: [], affected_pillars: [] }, issues: [], fix_route: '/superadmin/system-errors?group_type=rate_limit', fix_label: 'Inspect Traffic & Spikes', remediation_actions: [] },
      { id: 'cloud_infrastructure', name: 'Cloud Hosting & Railway Infrastructure', weight: 6, status: 'healthy', effectiveness_score: 100, impact_summary: 'Railway runtime', metrics: { environment: 'production' }, performance: { effectiveness_band: 'Optimal', weighted_contribution: 6, max_contribution: 6, points_lost: 0, check_duration_ms: 0.7, efficiency_summary: 'Railway healthy.', breakdown: [], affected_pillars: [] }, issues: [], fix_route: '/superadmin/railway', fix_label: 'Open Railway Monitor', remediation_actions: [] },
      { id: 'storage_backups', name: 'Storage & Disaster Recovery Backups', weight: 5, status: 'healthy', effectiveness_score: 100, impact_summary: 'Backups', metrics: {}, performance: { effectiveness_band: 'Optimal', weighted_contribution: 5, max_contribution: 5, points_lost: 0, check_duration_ms: 1.2, efficiency_summary: 'Backups current.', breakdown: [], affected_pillars: [] }, issues: [], fix_route: '/superadmin/backups', fix_label: 'Open Backup & Restore', remediation_actions: [] },
      { id: 'media_pipeline', name: 'Media & Image Processing Pipeline', weight: 4, status: 'healthy', effectiveness_score: 100, impact_summary: 'Media', metrics: { webp_encoder: 'Ready' }, performance: { effectiveness_band: 'Optimal', weighted_contribution: 4, max_contribution: 4, points_lost: 0, check_duration_ms: 0.6, efficiency_summary: 'WebP ready.', breakdown: [], affected_pillars: [] }, issues: [], fix_route: '/superadmin/gallery', fix_label: 'Open Media & Gallery', remediation_actions: [] },
      { id: 'catalogue_barbers', name: 'Catalogue, Barbers & Chair Operations', weight: 4, status: 'healthy', effectiveness_score: 100, impact_summary: 'Catalogue', metrics: { active_barbers: 3 }, performance: { effectiveness_band: 'Optimal', weighted_contribution: 4, max_contribution: 4, points_lost: 0, check_duration_ms: 1.0, efficiency_summary: '3 active barbers.', breakdown: [], affected_pillars: [] }, issues: [], fix_route: '/superadmin/barbers', fix_label: 'Manage Barbers & Chairs', remediation_actions: [] },
      { id: 'storefront_cms', name: 'Website CMS, Gallery, Blog & Reviews', weight: 4, status: 'healthy', effectiveness_score: 100, impact_summary: 'CMS', metrics: { gallery_items: 12 }, performance: { effectiveness_band: 'Optimal', weighted_contribution: 4, max_contribution: 4, points_lost: 0, check_duration_ms: 0.9, efficiency_summary: 'Storefront active.', breakdown: [], affected_pillars: [] }, issues: [], fix_route: '/superadmin/websites/home', fix_label: 'Open Website CMS', remediation_actions: [] },
      { id: 'governance_docs', name: 'Governance, Feature Flags, Consent & Docs Vault', weight: 4, status: 'healthy', effectiveness_score: 100, impact_summary: 'Governance', metrics: { docs_vault: 'Synced' }, performance: { effectiveness_band: 'Optimal', weighted_contribution: 4, max_contribution: 4, points_lost: 0, check_duration_ms: 0.5, efficiency_summary: 'Docs synced.', breakdown: [], affected_pillars: [] }, issues: [], fix_route: '/superadmin/feature-flags', fix_label: 'Manage Feature Flags', remediation_actions: [] },
    ],
    actionable_issues: [
      {
        id: 'payments:breaker_open',
        component_id: 'payments',
        component_name: 'Payments, Paystack & Refunds',
        severity: 'critical',
        title: 'Paystack circuit breaker is OPEN',
        specific_error: 'State: open (5 failures). Last error: Paystack timeout 504',
        effectiveness_impact: 'Online card checkouts are paused.',
        how_to_fix: ['Verify Paystack credentials.', 'Reset the circuit breaker.'],
        redirect_to: '/superadmin/brevo',
        redirect_label: 'Open Brevo Email Setup',
        quick_fix: { action: 'reset_breaker', label: 'Reset Paystack Breaker', params: { target: 'paystack' } },
      },
    ],
    open_errors: [
      {
        id: 42,
        error_code: 'ERR_PAY_TIMEOUT',
        severity: 'critical',
        sample_message: 'Paystack verify timed out',
        occurrences: 3,
        redirect_to: '/superadmin/system-errors?error_id=42',
        how_to_fix: ['Inspect error #42 trace.'],
      },
    ],
    failed_jobs: [
      { id: 7, command_name: 'SendBrevoEmail', queue: 'default', error_summary: 'SMTP timeout', failed_at: '2026-12-18 11:00:00' },
    ],
    ...overrides,
  };
}

describe('Super Admin Operations route exclusivity', () => {
  it('exists only in superadmin routes with super_admin role', () => {
    const saRoute = superAdminRoutes.find((r) => r.path === '/superadmin/operations');
    expect(saRoute).toBeTruthy();
    expect(saRoute.name).toBe('superadmin-operations');
    expect(saRoute.meta?.roles).toEqual(['super_admin']);

    const adminOps = adminRoutes.find((r) => r.path.includes('operations'));
    expect(adminOps).toBeUndefined();
  });
});

describe('OperationsPage', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    mockRouteQuery.value = {};
  });

  it('renders effectiveness score, pillars, 15 components, exact errors, redirect links, and runs 1-click fix', async () => {
    mockOperations.mockResolvedValue({ data: { data: makeSampleReport() } });
    mockRemediate.mockResolvedValue({
      data: {
        message: 'Circuit breaker reset.',
        data: {
          message: 'Circuit breaker reset.',
          report: makeSampleReport({
            overall_effectiveness_score: 96,
            overall_status: 'optimal',
            actionable_issues: [],
          }),
        },
      },
    });

    const wrapper = mount(OperationsPage);
    await flushPromises();

    expect(wrapper.find('[data-testid="superadmin-layout"]').exists()).toBe(true);
    expect(wrapper.text()).toContain('68%');
    expect(wrapper.text()).toContain('Customer Booking Flow');
    expect(wrapper.text()).toContain('Revenue, Payments & Refunds');
    expect(wrapper.text()).toContain('System Components (15)');
    expect(wrapper.text()).toContain('Paystack timeout 504');
    expect(wrapper.text()).toContain('Verify Paystack credentials.');
    expect(wrapper.html()).toContain('href="/superadmin/system-errors?error_id=42"');
    expect(wrapper.html()).toContain('href="/superadmin/brevo"');

    const fixBtn = wrapper.findAll('button').find((b) => b.text().includes('Reset Paystack Breaker'));
    expect(fixBtn).toBeTruthy();
    await fixBtn.trigger('click');
    await flushPromises();

    expect(mockRemediate).toHaveBeenCalledWith({ action: 'reset_breaker', target: 'paystack' });
    expect(mockToastSuccess).toHaveBeenCalledWith('Circuit breaker reset.');
    expect(wrapper.text()).toContain('96%');
  });

  it('calls operations with force=1 on manual Run Full Check', async () => {
    mockOperations.mockResolvedValue({ data: { data: makeSampleReport() } });
    const wrapper = mount(OperationsPage);
    await flushPromises();

    expect(mockOperations).toHaveBeenCalledWith({});
    const refreshBtn = wrapper.findAll('button').find((b) => b.text().includes('Run Full Check'));
    expect(refreshBtn).toBeTruthy();
    await refreshBtn.trigger('click');
    await flushPromises();

    expect(mockOperations).toHaveBeenLastCalledWith({ force: 1 });
  });

  it('surfaces ok=false remediation as error toast and output banner', async () => {
    mockOperations.mockResolvedValue({ data: { data: makeSampleReport() } });
    mockRemediate.mockResolvedValue({
      data: {
        message: 'Paystack check warning.',
        data: {
          ok: false,
          action: 'run_diagnostic',
          message: 'Paystack check warning.',
          output: 'key_present=false, breaker=open',
          report: makeSampleReport(),
        },
      },
    });

    const wrapper = mount(OperationsPage);
    await flushPromises();

    const fixBtn = wrapper.findAll('button').find((b) => b.text().includes('Reset Paystack Breaker'));
    await fixBtn.trigger('click');
    await flushPromises();

    expect(mockToastError).toHaveBeenCalledWith('Paystack check warning.');
    expect(mockToastSuccess).not.toHaveBeenCalled();
    expect(wrapper.text()).toContain('Action Completed With Warning');
    expect(wrapper.text()).toContain('key_present=false, breaker=open');
  });

  it('requires two clicks to dismiss a failed background job', async () => {
    mockOperations.mockResolvedValue({ data: { data: makeSampleReport() } });
    mockRemediate.mockResolvedValue({
      data: {
        data: {
          ok: true,
          action: 'dismiss_failed_job',
          message: 'Removed.',
          report: makeSampleReport({ failed_jobs: [] }),
        },
      },
    });

    const wrapper = mount(OperationsPage);
    await flushPromises();

    const dismissBtn = wrapper.findAll('button').find((b) => b.text().trim() === 'Dismiss');
    expect(dismissBtn).toBeTruthy();
    await dismissBtn.trigger('click');
    expect(mockRemediate).not.toHaveBeenCalled();
    expect(dismissBtn.text()).toContain('Confirm Dismiss?');

    await dismissBtn.trigger('click');
    await flushPromises();
    expect(mockRemediate).toHaveBeenCalledWith({ action: 'dismiss_failed_job', job_id: 7 });
  });

  it('ignores stale poll responses that resolve after a newer remediation', async () => {
    let resolveStalePoll;
    mockOperations
      .mockResolvedValueOnce({ data: { data: makeSampleReport({ overall_effectiveness_score: 68 }) } })
      .mockImplementationOnce(() => new Promise((resolve) => { resolveStalePoll = resolve; }));

    mockRemediate.mockResolvedValueOnce({
      data: {
        data: {
          ok: true,
          action: 'reset_breaker',
          message: 'Fixed.',
          report: makeSampleReport({ overall_effectiveness_score: 99, overall_status: 'optimal' }),
        },
      },
    });

    const wrapper = mount(OperationsPage);
    await flushPromises();

    // Trigger an in-flight manual poll that will resolve slowly
    const refreshBtn = wrapper.findAll('button').find((b) => b.text().includes('Run Full Check'));
    await refreshBtn.trigger('click');

    // Before the slow poll returns, execute a remediation that yields 99%
    const fixBtn = wrapper.findAll('button').find((b) => b.text().includes('Reset Paystack Breaker'));
    await fixBtn.trigger('click');
    await flushPromises();
    expect(wrapper.text()).toContain('99%');

    // Now the stale poll finally resolves with 50% — must be ignored
    resolveStalePoll({ data: { data: makeSampleReport({ overall_effectiveness_score: 50 }) } });
    await flushPromises();
    expect(wrapper.text()).toContain('99%');
    expect(wrapper.text()).not.toContain('50%');
  });

  it('supports Fix All Auto-Fixable batch remediation button', async () => {
    mockOperations.mockResolvedValue({ data: { data: makeSampleReport() } });
    mockRemediate.mockResolvedValue({
      data: {
        message: 'Auto-fix completed cleanly across 1 action(s).',
        data: {
          ok: true,
          action: 'auto_fix_all',
          message: 'Auto-fix completed cleanly across 1 action(s).',
          output: '[OK] Reset Paystack Breaker: Reset paystack breaker to closed.',
          report: makeSampleReport({ overall_effectiveness_score: 100, overall_status: 'optimal', actionable_issues: [] }),
        },
      },
    });

    const wrapper = mount(OperationsPage);
    await flushPromises();

    const batchBtn = wrapper.findAll('button').find((b) => b.text().includes('Fix All Auto-Fixable'));
    expect(batchBtn).toBeTruthy();
    await batchBtn.trigger('click');
    await flushPromises();

    expect(mockRemediate).toHaveBeenCalledWith({ action: 'auto_fix_all' });
    expect(wrapper.text()).toContain('100%');
  });

  it('expands individual components on click to reveal performance metrics, efficiency verdict, and sub-checks', async () => {
    mockOperations.mockResolvedValue({ data: { data: makeSampleReport() } });
    const wrapper = mount(OperationsPage);
    await flushPromises();

    // All 15 cards start collapsed cleanly
    expect(wrapper.findAll('[data-test="ops-comp-details"]')).toHaveLength(0);

    // Click the Payments component toggle (index 2) to expand performance details
    const toggles = wrapper.findAll('[data-test="ops-comp-toggle"]');
    expect(toggles).toHaveLength(15);
    await toggles[2].trigger('click');

    expect(wrapper.findAll('[data-test="ops-comp-details"]')).toHaveLength(1);
    const detailsText = wrapper.find('[data-test="ops-comp-details"]').text();
    expect(detailsText).toContain('Score Contribution: 4.5 / 10 pts');
    expect(detailsText).toContain('-5.5 pts drag');
    expect(detailsText).toContain('Check latency: 2.8 ms');
    expect(detailsText).toContain('Paystack breaker open, reducing effectiveness by 5.5 weighted pts.');
    expect(detailsText).toContain('Paystack Breaker');

    // Click again to collapse
    await toggles[2].trigger('click');
    expect(wrapper.findAll('[data-test="ops-comp-details"]')).toHaveLength(0);

    // Expand All / Collapse All button toggles all 15 cards
    const expandAllBtn = wrapper.find('[data-test="ops-expand-all-btn"]');
    expect(expandAllBtn.text()).toContain('Expand All');
    await expandAllBtn.trigger('click');
    expect(wrapper.findAll('[data-test="ops-comp-details"]')).toHaveLength(15);
    expect(expandAllBtn.text()).toContain('Collapse All');
    await expandAllBtn.trigger('click');
    expect(wrapper.findAll('[data-test="ops-comp-details"]')).toHaveLength(0);
  });
});

describe('useAdminSystemErrors deep linking', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    mockRouteQuery.value = { error_id: '42' };
  });

  it('auto-opens error detail drawer when error_id query parameter is present', async () => {
    mockClientGet
      .mockResolvedValueOnce({ data: { data: { data: [], last_page: 1, total: 0 } } })
      .mockResolvedValueOnce({ data: { data: { group: { id: 42, error_code: 'ERR_42' }, events: [] } } });

    const Host = defineComponent({
      setup() {
        const state = useAdminSystemErrors();
        return () => h('div', state.selectedGroup.value?.error_code || 'none');
      },
    });

    const wrapper = mount(Host);
    await flushPromises();

    expect(mockClientGet).toHaveBeenCalledWith('/admin/system/errors/42');
    expect(wrapper.text()).toContain('ERR_42');
  });
});
