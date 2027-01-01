<template>
  <SuperAdminLayout>
    <div class="space-y-4 sm:space-y-5 animate-fade-in pb-12 max-w-[1600px] mx-auto w-full min-w-0">
      <div v-if="loading && !overview" class="space-y-4 animate-pulse">
        <div class="h-36 rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)]"></div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
          <div v-for="i in 4" :key="i" class="h-24 rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)]"></div>
        </div>
        <div class="h-64 rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)]"></div>
      </div>

      <template v-else-if="overview">
        <RailwayHeader
          :configured="overview.configured"
          :connected="overview.connected"
          :project="overview.project"
          :environment="overview.environment"
          :checked-at="overview.checked_at"
          :refreshing="refreshing"
          :auto-refresh="autoRefresh"
          :show-config="showConfig || !overview.configured"
          @refresh="refreshAll"
          @toggle-auto-refresh="autoRefresh = !autoRefresh"
          @toggle-config="showConfig = !showConfig"
        />

        <RailwayConfigPanel
          v-if="showConfig || !overview.configured"
          :config="overview.config"
          :saving="savingConfig"
          :testing="testingConnection"
          @save="handleSaveConfig"
          @test-connection="handleTestConnection"
        />

        <div
          v-if="overview.error"
          role="alert"
          class="rounded-2xl border border-rose-400/60 bg-rose-50/85 dark:bg-rose-500/10 p-4 text-xs sm:text-sm text-rose-800 dark:text-rose-200"
        >
          <p class="font-bold" style="text-align: left; hyphens: none;">
            Railway Sync Warning
          </p>
          <p class="mt-0.5" style="text-align: left; hyphens: none;">
            {{ overview.error }}
          </p>
        </div>

        <div
          v-if="overview.usage_notice"
          role="status"
          class="rounded-2xl border border-amber-400/60 bg-amber-50/85 dark:bg-amber-500/10 p-3.5 text-xs text-amber-900 dark:text-amber-200"
        >
          {{ overview.usage_notice }}
        </div>

        <template v-if="overview.configured && overview.connected">
          <RailwayUsageSummary
            :summary="overview.summary || {}"
            :usage="overview.usage || {}"
          />

          <RailwayShippingCard :shipping-stats="overview.shipping_stats || {}" />

          <RailwayMetricsCharts
            :metrics="metricsData"
            :services="overview.services || []"
            :range="metricsRange"
            :service-id="metricsServiceId"
            :loading="loadingMetrics"
            @change-range="changeMetricsRange"
            @change-service="changeMetricsService"
          />

          <div class="grid grid-cols-1 xl:grid-cols-2 gap-4 sm:gap-5 items-start">
            <RailwayVolumesCard :volumes="overview.volumes || []" />
            <RailwayServiceCostBreakdown :service-usage="overview.service_usage || []" />
          </div>

          <RailwayServicesGrid
            :services="overview.services || []"
            :probes-by-service="probesByService"
            :probing="probingServices"
            :busy-service-key="busyServiceKey"
            @view-logs="openLogs"
            @probe-services="handleProbeServices"
            @restart-deployment="handleRestartDeployment"
            @redeploy-service="handleRedeployService"
          />

          <RailwayDeploymentsList
            :deployments="overview.recent_deployments || []"
            :shipping-stats="overview.shipping_stats || {}"
            @view-logs="openLogs"
          />
        </template>
      </template>

      <div
        v-else-if="loadError"
        role="alert"
        class="rounded-2xl border border-rose-500/35 bg-rose-500/5 p-6 text-center space-y-3"
      >
        <p class="text-sm font-bold text-rose-600 dark:text-rose-400" style="text-align: center; hyphens: none;">
          {{ loadError }}
        </p>
        <button
          type="button"
          @click="refreshAll"
          class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-500 cursor-pointer"
        >
          Retry Railway Sync
        </button>
      </div>

      <RailwayLogsModal
        :open="logsModal.open"
        :deployment-id="logsModal.deploymentId"
        :service-name="logsModal.serviceName"
        :log-type="logsModal.logType"
        :logs="logsModal.logs"
        :loading="logsModal.loading"
        :error="logsModal.error"
        @close="logsModal.open = false"
        @switch-type="switchLogType"
        @refresh="refreshCurrentLogs"
      />
    </div>
  </SuperAdminLayout>
</template>

<script setup>
import { onMounted, onUnmounted, reactive, ref } from 'vue';
import SuperAdminLayout from '@/portals/superadmin/layouts/SuperAdminLayout.vue';
import { superadminApi } from '@/shared/api/old_superadminApi';
import { useToast } from '@/core/composables/useToast';
import { useConfirm } from '@/core/composables/useConfirm';
import RailwayHeader from '../components/railway/RailwayHeader.vue';
import RailwayConfigPanel from '../components/railway/RailwayConfigPanel.vue';
import RailwayUsageSummary from '../components/railway/RailwayUsageSummary.vue';
import RailwayShippingCard from '../components/railway/RailwayShippingCard.vue';
import RailwayMetricsCharts from '../components/railway/RailwayMetricsCharts.vue';
import RailwayVolumesCard from '../components/railway/RailwayVolumesCard.vue';
import RailwayServiceCostBreakdown from '../components/railway/RailwayServiceCostBreakdown.vue';
import RailwayServicesGrid from '../components/railway/RailwayServicesGrid.vue';
import RailwayDeploymentsList from '../components/railway/RailwayDeploymentsList.vue';
import RailwayLogsModal from '../components/railway/RailwayLogsModal.vue';

const toast = useToast();
const { confirm } = useConfirm();

const overview = ref(null);
const loading = ref(true);
const refreshing = ref(false);
const loadError = ref('');
const showConfig = ref(false);
const autoRefresh = ref(true);
const savingConfig = ref(false);
const testingConnection = ref(false);

const metricsData = ref(null);
const metricsRange = ref('24h');
const metricsServiceId = ref(null);
const loadingMetrics = ref(false);

const probesByService = reactive({});
const probingServices = ref(false);
const busyServiceKey = ref('');

const logsModal = reactive({
  open: false,
  deploymentId: '',
  serviceName: '',
  logType: 'runtime',
  logs: [],
  loading: false,
  error: '',
});

let pollTimer = null;
let lastOverviewAt = 0;
let metricsRequestSeq = 0;
let logsRequestSeq = 0;

async function fetchOverview(force = false) {
  if (!force && (refreshing.value || (loading.value && overview.value))) return;
  if (overview.value) {
    refreshing.value = true;
  } else {
    loading.value = true;
  }
  loadError.value = '';

  try {
    const res = await superadminApi.railwayOverview(force ? { force: 1 } : {});
    overview.value = res.data?.data || res.data;
    lastOverviewAt = Date.now();
    if (overview.value?.configured && overview.value?.connected && !metricsData.value) {
      fetchMetrics(false);
    }
  } catch (err) {
    const msg = err?.response?.data?.message || 'Unable to load Railway telemetry.';
    loadError.value = msg;
    if (overview.value) {
      toast.error(msg);
    }
  } finally {
    loading.value = false;
    refreshing.value = false;
  }
}

async function fetchMetrics(force = false) {
  const reqId = ++metricsRequestSeq;
  loadingMetrics.value = true;
  try {
    const params = { range: metricsRange.value };
    if (metricsServiceId.value) params.service_id = metricsServiceId.value;
    if (force) params.force = 1;
    const res = await superadminApi.railwayMetrics(params);
    if (reqId !== metricsRequestSeq) return;
    metricsData.value = res.data?.data || res.data;
  } catch (err) {
    if (reqId === metricsRequestSeq && force) {
      toast.error(err?.response?.data?.message || 'Unable to refresh Railway time-series metrics.');
    }
  } finally {
    if (reqId === metricsRequestSeq) {
      loadingMetrics.value = false;
    }
  }
}

function refreshAll() {
  fetchOverview(true);
  if (overview.value?.configured && overview.value?.connected) {
    fetchMetrics(true);
  }
}

function changeMetricsRange(nextRange) {
  metricsRange.value = nextRange;
  fetchMetrics(false);
}

function changeMetricsService(nextServiceId) {
  metricsServiceId.value = nextServiceId || null;
  fetchMetrics(false);
}

async function handleSaveConfig(payload) {
  savingConfig.value = true;
  try {
    await superadminApi.saveRailwaySettings(payload);
    toast.success('Railway monitoring settings saved.');
    showConfig.value = false;
    metricsData.value = null;
    await fetchOverview(true);
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Failed to save Railway settings.');
  } finally {
    savingConfig.value = false;
  }
}

async function handleTestConnection() {
  testingConnection.value = true;
  try {
    const res = await superadminApi.railwayTestConnection();
    const data = res.data?.data || {};
    if (data.ok) {
      toast.success(`${data.message} (${data.latency_ms}ms)`);
    } else {
      toast.error(data.message || 'Railway connection check failed.');
    }
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Railway connection test failed.');
  } finally {
    testingConnection.value = false;
  }
}

async function handleProbeServices() {
  probingServices.value = true;
  try {
    const res = await superadminApi.railwayProbe();
    const probes = res.data?.data?.probes || [];
    for (const p of probes) {
      if (p.service_id) {
        probesByService[p.service_id] = p;
      }
    }
    toast.success(`Checked ${probes.length} public endpoint(s).`);
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Endpoint health probe failed.');
  } finally {
    probingServices.value = false;
  }
}

async function handleRestartDeployment({ id, serviceName }) {
  const accepted = await confirm({
    title: `Restart ${serviceName || 'deployment'}?`,
    message: 'This gracefully restarts the running container for this deployment.',
    confirmText: 'Restart Container',
    variant: 'warning',
  });
  if (!accepted) return;

  busyServiceKey.value = `restart:${id}`;
  try {
    await superadminApi.railwayRestartDeployment(id);
    toast.success(`Restart requested for ${serviceName || 'deployment'}.`);
    await fetchOverview(true);
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Failed to restart deployment.');
  } finally {
    busyServiceKey.value = '';
  }
}

async function handleRedeployService({ id, serviceName }) {
  const accepted = await confirm({
    title: `Redeploy ${serviceName || 'service'}?`,
    message: 'This triggers a fresh Railway deployment for this service.',
    confirmText: 'Trigger Redeploy',
    variant: 'danger',
  });
  if (!accepted) return;

  busyServiceKey.value = `redeploy:${id}`;
  try {
    await superadminApi.railwayRedeployService(id);
    toast.success(`Redeploy triggered for ${serviceName || 'service'}.`);
    await fetchOverview(true);
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Failed to redeploy service.');
  } finally {
    busyServiceKey.value = '';
  }
}

async function openLogs({ id, serviceName, type = 'runtime' }) {
  const reqId = ++logsRequestSeq;
  logsModal.open = true;
  logsModal.deploymentId = id;
  logsModal.serviceName = serviceName || '';
  logsModal.logType = type;
  logsModal.logs = [];
  logsModal.error = '';
  logsModal.loading = true;

  try {
    const res = await superadminApi.railwayDeploymentLogs(id, { type, limit: 150 });
    if (reqId !== logsRequestSeq) return;
    logsModal.logs = res.data?.data?.logs || [];
  } catch (err) {
    if (reqId !== logsRequestSeq) return;
    logsModal.error = err?.response?.data?.message || 'Unable to load logs for this deployment.';
  } finally {
    if (reqId === logsRequestSeq) {
      logsModal.loading = false;
    }
  }
}

function switchLogType(nextType) {
  if (!logsModal.deploymentId) return;
  openLogs({ id: logsModal.deploymentId, serviceName: logsModal.serviceName, type: nextType });
}

function refreshCurrentLogs() {
  if (!logsModal.deploymentId) return;
  openLogs({ id: logsModal.deploymentId, serviceName: logsModal.serviceName, type: logsModal.logType });
}

function handleVisibility() {
  if (typeof document === 'undefined' || document.visibilityState !== 'visible') return;
  if (!autoRefresh.value || refreshing.value) return;
  if (Date.now() - lastOverviewAt < 30000) return;
  fetchOverview(false);
}

onMounted(() => {
  fetchOverview(false);
  pollTimer = setInterval(() => {
    if (!autoRefresh.value || refreshing.value) return;
    if (typeof document !== 'undefined' && document.visibilityState !== 'visible') return;
    fetchOverview(false);
  }, 60000);
  if (typeof document !== 'undefined') {
    document.addEventListener('visibilitychange', handleVisibility);
  }
});

onUnmounted(() => {
  if (pollTimer) {
    clearInterval(pollTimer);
    pollTimer = null;
  }
  if (typeof document !== 'undefined') {
    document.removeEventListener('visibilitychange', handleVisibility);
  }
});
</script>
