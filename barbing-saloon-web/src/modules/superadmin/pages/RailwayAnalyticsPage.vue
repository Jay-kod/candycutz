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
          @refresh="fetchOverview(true)"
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

          <RailwayServicesGrid
            :services="overview.services || []"
            @view-logs="openLogs"
          />

          <RailwayDeploymentsList
            :deployments="overview.recent_deployments || []"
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
          @click="fetchOverview(true)"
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
      />
    </div>
  </SuperAdminLayout>
</template>

<script setup>
import { onMounted, onUnmounted, reactive, ref } from 'vue';
import SuperAdminLayout from '@/portals/superadmin/layouts/SuperAdminLayout.vue';
import { superadminApi } from '@/shared/api/old_superadminApi';
import { useToast } from '@/core/composables/useToast';
import RailwayHeader from '../components/railway/RailwayHeader.vue';
import RailwayConfigPanel from '../components/railway/RailwayConfigPanel.vue';
import RailwayUsageSummary from '../components/railway/RailwayUsageSummary.vue';
import RailwayServicesGrid from '../components/railway/RailwayServicesGrid.vue';
import RailwayDeploymentsList from '../components/railway/RailwayDeploymentsList.vue';
import RailwayLogsModal from '../components/railway/RailwayLogsModal.vue';

const toast = useToast();

const overview = ref(null);
const loading = ref(true);
const refreshing = ref(false);
const loadError = ref('');
const showConfig = ref(false);
const autoRefresh = ref(true);
const savingConfig = ref(false);
const testingConnection = ref(false);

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

async function fetchOverview(force = false) {
  if (overview.value) {
    refreshing.value = true;
  } else {
    loading.value = true;
  }
  loadError.value = '';

  try {
    const res = await superadminApi.railwayOverview(force ? { force: 1 } : {});
    overview.value = res.data?.data || res.data;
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

async function handleSaveConfig(payload) {
  savingConfig.value = true;
  try {
    await superadminApi.saveRailwaySettings(payload);
    toast.success('Railway monitoring settings saved.');
    showConfig.value = false;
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

async function openLogs({ id, serviceName, type = 'runtime' }) {
  logsModal.open = true;
  logsModal.deploymentId = id;
  logsModal.serviceName = serviceName || '';
  logsModal.logType = type;
  logsModal.logs = [];
  logsModal.error = '';
  logsModal.loading = true;

  try {
    const res = await superadminApi.railwayDeploymentLogs(id, { type, limit: 150 });
    logsModal.logs = res.data?.data?.logs || [];
  } catch (err) {
    logsModal.error = err?.response?.data?.message || 'Unable to load logs for this deployment.';
  } finally {
    logsModal.loading = false;
  }
}

function switchLogType(nextType) {
  if (!logsModal.deploymentId) return;
  openLogs({ id: logsModal.deploymentId, serviceName: logsModal.serviceName, type: nextType });
}

function handleVisibility() {
  if (typeof document !== 'undefined' && document.visibilityState === 'visible' && autoRefresh.value && !refreshing.value) {
    fetchOverview(false);
  }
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
