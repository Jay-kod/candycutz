<template>
  <div class="space-y-6 pb-10">
    <div v-if="loading && !report" class="space-y-4">
      <div class="h-44 animate-pulse rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)]" />
      <div class="grid gap-4 md:grid-cols-2">
        <div class="h-36 animate-pulse rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)]" />
        <div class="h-36 animate-pulse rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)]" />
      </div>
    </div>

    <div
      v-else-if="loadError && !report"
      class="rounded-2xl border border-rose-500/35 bg-rose-500/5 p-6 text-center space-y-3"
    >
      <p class="text-sm font-bold text-rose-600 dark:text-rose-400">
        {{ loadError }}
      </p>
      <button
        type="button"
        class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-500 cursor-pointer"
        @click="fetchReport"
      >
        Retry Operations Check
      </button>
    </div>

    <template v-else-if="report">
      <OperationsEffectivenessHero
        :score="report.overall_effectiveness_score"
        :overall-status="report.overall_status"
        :summary="report.summary"
        :checked-at="report.checked_at"
        :refreshing="refreshing"
        :auto-refresh="autoRefresh"
        @refresh="fetchReport"
        @toggle-auto-refresh="autoRefresh = !autoRefresh"
      />

      <OperationsIssuesBanner
        :issues="report.actionable_issues || []"
        :busy-key="busyKey"
        @remediate="handleRemediate"
      />

      <OperationsPillarMatrix
        :pillars="report.pillars || []"
        @focus-component="focusComponent"
      />

      <OperationsComponentGrid
        :components="report.components || []"
        :busy-key="busyKey"
        :highlighted-id="highlightedId"
        @remediate="handleRemediate"
      />

      <OperationsIncidentsAndQueue
        :open-errors="report.open_errors || []"
        :failed-jobs="report.failed_jobs || []"
        :busy-key="busyKey"
        @remediate="handleRemediate"
      />
    </template>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { superadminApi } from '@/shared/api/old_superadminApi';
import { useToast } from '@/core/composables/useToast';
import OperationsEffectivenessHero from '../components/operations/OperationsEffectivenessHero.vue';
import OperationsIssuesBanner from '../components/operations/OperationsIssuesBanner.vue';
import OperationsPillarMatrix from '../components/operations/OperationsPillarMatrix.vue';
import OperationsComponentGrid from '../components/operations/OperationsComponentGrid.vue';
import OperationsIncidentsAndQueue from '../components/operations/OperationsIncidentsAndQueue.vue';

const toast = useToast();

const report = ref(null);
const loading = ref(true);
const refreshing = ref(false);
const loadError = ref('');
const autoRefresh = ref(true);
const busyKey = ref('');
const highlightedId = ref('');

let pollTimer = null;
let highlightTimer = null;

function buildKey(payload) {
  return `${payload.action}:${payload.target || payload.job_id || payload.error_group_id || ''}`;
}

async function fetchReport() {
  if (report.value) {
    refreshing.value = true;
  } else {
    loading.value = true;
  }
  loadError.value = '';

  try {
    const res = await superadminApi.operations();
    report.value = res.data?.data || res.data;
  } catch (err) {
    const msg = err?.response?.data?.message || 'Unable to load system operations diagnostics.';
    loadError.value = msg;
    if (report.value) {
      toast.error(msg);
    }
  } finally {
    loading.value = false;
    refreshing.value = false;
  }
}

async function handleRemediate(payload) {
  const key = buildKey(payload);
  busyKey.value = key;
  try {
    const res = await superadminApi.remediateOperation(payload);
    const data = res.data?.data || {};
    if (data.report) {
      report.value = data.report;
    } else {
      await fetchReport();
    }
    toast.success(data.message || res.data?.message || 'Remediation completed.');
  } catch (err) {
    const msg = err?.response?.data?.message || 'Remediation action failed.';
    toast.error(msg);
  } finally {
    busyKey.value = '';
  }
}

function focusComponent(componentId) {
  highlightedId.value = componentId;
  clearTimeout(highlightTimer);
  highlightTimer = setTimeout(() => {
    highlightedId.value = '';
  }, 2400);

  if (typeof document !== 'undefined') {
    const el = document.getElementById(`ops-comp-${componentId}`);
    if (el && typeof el.scrollIntoView === 'function') {
      el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  }
}

function startPolling() {
  stopPolling();
  pollTimer = setInterval(() => {
    if (!autoRefresh.value || refreshing.value || busyKey.value) return;
    if (typeof document !== 'undefined' && document.visibilityState !== 'visible') return;
    fetchReport();
  }, 30000);
}

function stopPolling() {
  if (pollTimer) {
    clearInterval(pollTimer);
    pollTimer = null;
  }
}

onMounted(() => {
  fetchReport();
  startPolling();
});

onUnmounted(() => {
  stopPolling();
  clearTimeout(highlightTimer);
});
</script>
