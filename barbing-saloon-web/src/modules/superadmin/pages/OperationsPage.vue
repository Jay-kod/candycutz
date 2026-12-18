<template>
  <SuperAdminLayout>
    <section class="space-y-6 animate-fade-in pb-10 max-w-[1600px] mx-auto">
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
          @click="fetchReport(true)"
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
          @refresh="fetchReport(true)"
          @toggle-auto-refresh="autoRefresh = !autoRefresh"
        />

        <div
          v-if="lastActionResult"
          role="status"
          class="rounded-2xl border p-4 text-xs"
          :class="lastActionResult.ok
            ? 'border-emerald-500/35 bg-emerald-500/[0.06] text-emerald-800 dark:text-emerald-300'
            : 'border-rose-500/40 bg-rose-500/[0.06] text-rose-800 dark:text-rose-300'"
        >
          <div class="flex items-start justify-between gap-3">
            <div class="min-w-0 flex-1 space-y-1">
              <p class="font-bold">
                {{ lastActionResult.ok ? 'Action Completed' : 'Action Completed With Warning' }}
                <span class="ml-1 font-mono font-normal opacity-80">({{ lastActionResult.action }})</span>
              </p>
              <p>{{ lastActionResult.message }}</p>
              <pre
                v-if="lastActionResult.output"
                class="mt-2 max-h-40 overflow-auto whitespace-pre-wrap break-words rounded-lg border border-[var(--color-border)] bg-[var(--color-bg-primary)] p-2.5 font-mono text-[11px] text-[var(--color-text-secondary)]"
              >{{ lastActionResult.output }}</pre>
            </div>
            <button
              type="button"
              class="shrink-0 rounded-lg border border-[var(--color-border)] px-2.5 py-1 text-[11px] font-semibold text-[var(--color-text-primary)] hover:bg-[var(--color-bg-secondary)] cursor-pointer"
              @click="lastActionResult = null"
            >
              Dismiss
            </button>
          </div>
        </div>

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
    </section>
  </SuperAdminLayout>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import SuperAdminLayout from '@/portals/superadmin/layouts/SuperAdminLayout.vue';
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
const lastActionResult = ref(null);

let pollTimer = null;
let highlightTimer = null;
let latestVersion = 0;

function buildKey(payload) {
  return `${payload.action}:${payload.target || payload.job_id || payload.error_group_id || ''}`;
}

async function fetchReport(force = false) {
  const seq = ++latestVersion;
  if (report.value) {
    refreshing.value = true;
  } else {
    loading.value = true;
  }
  loadError.value = '';

  try {
    const params = force ? { force: 1 } : {};
    const res = await superadminApi.operations(params);
    if (seq !== latestVersion) return;
    report.value = res.data?.data || res.data;
  } catch (err) {
    if (seq !== latestVersion) return;
    const msg = err?.response?.data?.message || 'Unable to load system operations diagnostics.';
    loadError.value = msg;
    if (report.value) {
      toast.error(msg);
    }
  } finally {
    if (seq === latestVersion) {
      loading.value = false;
      refreshing.value = false;
    }
  }
}

async function handleRemediate(payload) {
  const key = buildKey(payload);
  busyKey.value = key;
  try {
    const res = await superadminApi.remediateOperation(payload);
    const data = res.data?.data || {};
    const ok = data.ok !== false;
    const msg = data.message || res.data?.message || 'Remediation completed.';

    lastActionResult.value = {
      ok,
      action: data.action || payload.action,
      message: msg,
      output: data.output || '',
      at: new Date().toISOString(),
    };

    if (data.report) {
      latestVersion += 1;
      report.value = data.report;
      loading.value = false;
      refreshing.value = false;
    } else {
      await fetchReport(true);
    }

    if (ok) {
      toast.success(msg);
    } else {
      toast.error(msg);
    }
  } catch (err) {
    const msg = err?.response?.data?.message || 'Remediation action failed.';
    lastActionResult.value = {
      ok: false,
      action: payload.action,
      message: msg,
      output: '',
      at: new Date().toISOString(),
    };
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

function onVisibilityChange() {
  if (typeof document === 'undefined') return;
  if (document.visibilityState === 'visible' && autoRefresh.value && !refreshing.value && !busyKey.value) {
    fetchReport(false);
  }
}

function startPolling() {
  stopPolling();
  pollTimer = setInterval(() => {
    if (!autoRefresh.value || refreshing.value || busyKey.value) return;
    if (typeof document !== 'undefined' && document.visibilityState !== 'visible') return;
    fetchReport(false);
  }, 30000);
}

function stopPolling() {
  if (pollTimer) {
    clearInterval(pollTimer);
    pollTimer = null;
  }
}

onMounted(() => {
  fetchReport(false);
  startPolling();
  if (typeof document !== 'undefined') {
    document.addEventListener('visibilitychange', onVisibilityChange);
  }
});

onUnmounted(() => {
  stopPolling();
  clearTimeout(highlightTimer);
  if (typeof document !== 'undefined') {
    document.removeEventListener('visibilitychange', onVisibilityChange);
  }
});
</script>
