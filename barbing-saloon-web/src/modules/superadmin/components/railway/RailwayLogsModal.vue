<template>
  <Teleport to="body">
    <div
      v-if="open"
      data-test="railway-logs-modal"
      class="fixed inset-0 z-[80] flex items-center justify-center bg-black/70 p-2.5 sm:p-6 backdrop-blur-xs"
      role="dialog"
      aria-modal="true"
      aria-label="Railway Deployment Logs"
    >
      <div class="w-full max-w-4xl max-h-[90dvh] flex flex-col rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] shadow-2xl overflow-hidden">
        <!-- Header -->
        <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-[var(--color-border)] px-4 sm:px-5 py-3.5">
          <div class="min-w-0 flex-1">
            <h3 class="font-display text-base font-bold text-[var(--color-text-primary)] truncate">
              {{ serviceName || 'Railway' }} Logs
            </h3>
            <p class="text-[11px] font-mono text-[var(--color-text-muted)] truncate" style="text-align: left; hyphens: none;">
              Deployment {{ deploymentId }}
            </p>
          </div>

          <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
            <div class="inline-flex rounded-xl bg-[var(--color-bg-tertiary)] p-1 border border-[var(--color-border)]">
              <button
                type="button"
                data-test="log-tab-runtime"
                @click="$emit('switch-type', 'runtime')"
                class="px-2.5 py-1 rounded-lg text-xs font-semibold cursor-pointer"
                :class="logType === 'runtime' ? 'bg-rose-600 text-white' : 'text-[var(--color-text-secondary)]'"
              >
                Runtime
              </button>
              <button
                type="button"
                data-test="log-tab-build"
                @click="$emit('switch-type', 'build')"
                class="px-2.5 py-1 rounded-lg text-xs font-semibold cursor-pointer"
                :class="logType === 'build' ? 'bg-rose-600 text-white' : 'text-[var(--color-text-secondary)]'"
              >
                Build
              </button>
            </div>

            <button
              type="button"
              data-test="logs-refresh-btn"
              :disabled="loading"
              @click="$emit('refresh')"
              class="min-h-[32px] px-2.5 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] text-xs font-semibold text-[var(--color-text-primary)] cursor-pointer disabled:opacity-50"
            >
              {{ loading ? 'Syncing...' : 'Refresh' }}
            </button>

            <button
              type="button"
              data-test="logs-auto-toggle"
              @click="autoPoll = !autoPoll"
              class="min-h-[32px] px-2.5 rounded-xl border text-xs font-semibold cursor-pointer"
              :class="autoPoll
                ? 'border-emerald-500/40 bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
                : 'border-[var(--color-border)] bg-[var(--color-bg-tertiary)] text-[var(--color-text-muted)]'"
            >
              Auto {{ autoPoll ? 'On' : 'Off' }}
            </button>

            <button
              type="button"
              @click="$emit('close')"
              data-test="close-logs-modal"
              class="min-h-[32px] px-3 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] text-xs font-bold text-[var(--color-text-primary)] hover:border-rose-500/40 cursor-pointer"
            >
              Close
            </button>
          </div>
        </div>

        <!-- Severity & Search Filter Bar -->
        <div class="px-4 sm:px-5 py-2.5 border-b border-[var(--color-border-subtle)] space-y-2 bg-[var(--color-bg-tertiary)]/40">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1.5">
              <button
                v-for="sev in severities"
                :key="sev.key"
                type="button"
                :data-test="`log-severity-${sev.key}`"
                @click="severityFilter = sev.key"
                class="px-2.5 py-1 rounded-lg text-[11px] font-bold uppercase border cursor-pointer transition-colors"
                :class="severityFilter === sev.key
                  ? 'bg-rose-600 text-white border-rose-600'
                  : 'bg-[var(--color-bg-secondary)] text-[var(--color-text-secondary)] border-[var(--color-border)]'"
              >
                {{ sev.label }} ({{ severityCounts[sev.key] || 0 }})
              </button>
            </div>

            <div class="flex items-center gap-1.5">
              <button
                type="button"
                data-test="logs-copy-btn"
                :disabled="filteredLogs.length === 0"
                @click="copyFilteredLogs"
                class="min-h-[30px] px-2.5 rounded-lg border border-[var(--color-border)] bg-[var(--color-bg-secondary)] text-[11px] font-bold text-[var(--color-text-primary)] cursor-pointer disabled:opacity-45"
              >
                {{ copied ? 'Copied' : 'Copy' }}
              </button>
              <button
                type="button"
                data-test="logs-download-btn"
                :disabled="filteredLogs.length === 0"
                @click="downloadFilteredLogs"
                class="min-h-[30px] px-2.5 rounded-lg border border-[var(--color-border)] bg-[var(--color-bg-secondary)] text-[11px] font-bold text-[var(--color-text-primary)] cursor-pointer disabled:opacity-45"
              >
                Download
              </button>
            </div>
          </div>

          <div class="flex items-center justify-between gap-2">
            <input
              v-model="filterText"
              type="search"
              placeholder="Filter logs by keyword..."
              class="flex-1 min-w-0 min-h-[36px] rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-input)] px-3 py-1 text-base sm:text-xs text-[var(--color-text-primary)] placeholder:text-[var(--color-text-muted)] outline-none focus:border-rose-500"
            />
            <span class="text-[11px] font-mono text-[var(--color-text-muted)] shrink-0">
              {{ filteredLogs.length }} lines
            </span>
          </div>
        </div>

        <!-- Log Stream Body -->
        <div class="flex-1 overflow-auto bg-[#0B0E14] p-3.5 sm:p-4 font-mono text-[11px] sm:text-xs leading-relaxed text-slate-200 space-y-1">
          <p v-if="loading && !logs.length" class="text-slate-400" style="text-align: left; hyphens: none;">
            Loading {{ logType }} logs from Railway...
          </p>
          <p v-else-if="error" class="text-rose-400" style="text-align: left; hyphens: none;">
            {{ error }}
          </p>
          <p v-else-if="filteredLogs.length === 0" class="text-slate-400" style="text-align: left; hyphens: none;">
            No log lines match the current filter.
          </p>
          <div
            v-else
            v-for="(line, idx) in filteredLogs"
            :key="idx"
            data-test="log-line-row"
            class="flex items-start gap-2 break-words"
          >
            <span class="text-slate-500 shrink-0 select-none">
              {{ formatTime(line.timestamp) }}
            </span>
            <span :class="getSeverityClass(line.severity)">
              {{ line.message }}
            </span>
          </div>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { computed, onUnmounted, ref, watch } from 'vue';

const props = defineProps({
  open: { type: Boolean, default: false },
  deploymentId: { type: String, default: '' },
  serviceName: { type: String, default: '' },
  logType: { type: String, default: 'runtime' },
  logs: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  error: { type: String, default: '' },
});

const emit = defineEmits(['close', 'switch-type', 'refresh']);

const filterText = ref('');
const severityFilter = ref('all');
const autoPoll = ref(false);
const copied = ref(false);
let logTimer = null
let copiedTimer = null

const severities = [
  { key: 'all', label: 'All' },
  { key: 'error', label: 'Error' },
  { key: 'warn', label: 'Warn' },
  { key: 'info', label: 'Info' },
];

function normalizeSeverity(sev) {
  const s = String(sev || '').toLowerCase();
  if (s === 'error' || s === 'err' || s === 'fatal') return 'error';
  if (s === 'warn' || s === 'warning') return 'warn';
  return 'info';
}

const severityCounts = computed(() => {
  const list = props.logs || [];
  const counts = { all: list.length, error: 0, warn: 0, info: 0 };
  for (const l of list) {
    counts[normalizeSeverity(l.severity)] += 1;
  }
  return counts;
});

const filteredLogs = computed(() => {
  const q = filterText.value.trim().toLowerCase();
  return (props.logs || []).filter((l) => {
    if (severityFilter.value !== 'all' && normalizeSeverity(l.severity) !== severityFilter.value) {
      return false;
    }
    if (q && !String(l.message || '').toLowerCase().includes(q)) {
      return false;
    }
    return true;
  });
});

function serializeLogs() {
  return filteredLogs.value
    .map((l) => `[${l.timestamp || '--'}] [${String(l.severity || 'info').toUpperCase()}] ${l.message || ''}`)
    .join('\n');
}

async function copyFilteredLogs() {
  const text = serializeLogs();
  if (!text) return;
  try {
    if (typeof navigator !== 'undefined' && navigator.clipboard?.writeText) {
      await navigator.clipboard.writeText(text);
    }
    copied.value = true;
    if (copiedTimer) clearTimeout(copiedTimer);
    copiedTimer = setTimeout(() => {
      copied.value = false;
      copiedTimer = null;
    }, 1800);
  } catch {
    // Ignore clipboard rejection in restricted contexts
  }
}

function downloadFilteredLogs() {
  const text = serializeLogs();
  if (!text || typeof document === 'undefined') return;
  const blob = new Blob([text], { type: 'text/plain;charset=utf-8' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  const slug = (props.serviceName || 'railway').toLowerCase().replace(/[^a-z0-9-]+/g, '-');
  a.href = url;
  a.download = `${slug}-${props.logType}-logs.log`;
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);
  URL.revokeObjectURL(url);
}

function clearLogTimer() {
  if (logTimer) {
    clearInterval(logTimer);
    logTimer = null;
  }
}

watch(
  () => [props.open, autoPoll.value],
  ([isOpen, shouldPoll]) => {
    clearLogTimer();
    if (!isOpen) {
      autoPoll.value = false;
      return;
    }
    if (isOpen && shouldPoll) {
      logTimer = setInterval(() => {
        if (typeof document !== 'undefined' && document.visibilityState !== 'visible') return;
        if (!props.loading) emit('refresh');
      }, 15000);
    }
  }
);

onUnmounted(() => {
  clearLogTimer();
  if (copiedTimer) {
    clearTimeout(copiedTimer);
    copiedTimer = null;
  }
});

function formatTime(raw) {
  if (!raw) return '--:--:--';
  const d = new Date(raw);
  return Number.isNaN(d.getTime()) ? String(raw).slice(11, 19) : d.toLocaleTimeString([], { hour12: false });
}

function getSeverityClass(sev) {
  const norm = normalizeSeverity(sev);
  if (norm === 'error') return 'text-rose-400';
  if (norm === 'warn') return 'text-amber-300';
  return 'text-slate-200';
}
</script>
