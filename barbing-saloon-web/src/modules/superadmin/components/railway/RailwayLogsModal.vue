<template>
  <div
    v-if="open"
    data-test="railway-logs-modal"
    class="fixed inset-0 z-[80] flex items-center justify-center bg-black/70 p-3 sm:p-6 backdrop-blur-xs"
    role="dialog"
    aria-modal="true"
    aria-label="Railway Deployment Logs"
  >
    <div class="w-full max-w-4xl max-h-[88vh] flex flex-col rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] shadow-2xl overflow-hidden">
      <!-- Header -->
      <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-[var(--color-border)] px-4 sm:px-5 py-3.5">
        <div class="min-w-0">
          <h3 class="font-display text-base font-bold text-[var(--color-text-primary)] truncate">
            {{ serviceName || 'Railway' }} Logs
          </h3>
          <p class="text-[11px] font-mono text-[var(--color-text-muted)] truncate" style="text-align: left; hyphens: none;">
            Deployment {{ deploymentId }}
          </p>
        </div>

        <div class="flex items-center gap-2">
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
            @click="$emit('close')"
            data-test="close-logs-modal"
            class="min-h-[34px] px-3 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] text-xs font-bold text-[var(--color-text-primary)] hover:border-rose-500/40 cursor-pointer"
          >
            Close
          </button>
        </div>
      </div>

      <!-- Filter Bar -->
      <div class="px-4 sm:px-5 py-2.5 border-b border-[var(--color-border-subtle)] flex items-center justify-between gap-2 bg-[var(--color-bg-tertiary)]/40">
        <input
          v-model="filterText"
          type="search"
          placeholder="Filter logs..."
          class="flex-1 min-w-0 min-h-[36px] rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-input)] px-3 py-1 text-base sm:text-xs text-[var(--color-text-primary)] placeholder:text-[var(--color-text-muted)] outline-none focus:border-rose-500"
        />
        <span class="text-[11px] font-mono text-[var(--color-text-muted)] shrink-0">
          {{ filteredLogs.length }} lines
        </span>
      </div>

      <!-- Log Stream Body -->
      <div class="flex-1 overflow-auto bg-[#0B0E14] p-3.5 sm:p-4 font-mono text-[11px] sm:text-xs leading-relaxed text-slate-200 space-y-1">
        <p v-if="loading" class="text-slate-400" style="text-align: left; hyphens: none;">
          Loading {{ logType }} logs from Railway...
        </p>
        <p v-else-if="error" class="text-rose-400" style="text-align: left; hyphens: none;">
          {{ error }}
        </p>
        <p v-else-if="filteredLogs.length === 0" class="text-slate-400" style="text-align: left; hyphens: none;">
          No log lines available for this view.
        </p>
        <div
          v-else
          v-for="(line, idx) in filteredLogs"
          :key="idx"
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
</template>

<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
  open: { type: Boolean, default: false },
  deploymentId: { type: String, default: '' },
  serviceName: { type: String, default: '' },
  logType: { type: String, default: 'runtime' },
  logs: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  error: { type: String, default: '' },
});

defineEmits(['close', 'switch-type']);

const filterText = ref('');

const filteredLogs = computed(() => {
  const q = filterText.value.trim().toLowerCase();
  if (!q) return props.logs || [];
  return (props.logs || []).filter((l) => String(l.message || '').toLowerCase().includes(q));
});

function formatTime(raw) {
  if (!raw) return '--:--:--';
  const d = new Date(raw);
  return Number.isNaN(d.getTime()) ? String(raw).slice(11, 19) : d.toLocaleTimeString([], { hour12: false });
}

function getSeverityClass(sev) {
  const s = String(sev || '').toLowerCase();
  if (s === 'error' || s === 'err' || s === 'fatal') return 'text-rose-400';
  if (s === 'warn' || s === 'warning') return 'text-amber-300';
  return 'text-slate-200';
}
</script>
