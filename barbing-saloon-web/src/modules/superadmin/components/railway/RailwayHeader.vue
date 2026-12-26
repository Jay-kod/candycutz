<template>
  <header
    class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-6 shadow-sm space-y-3.5 w-full min-w-0"
    style="background-image: radial-gradient(circle at 96% 4%, rgba(244, 63, 94, 0.08), transparent 52%);"
  >
    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 min-w-0">
      <div class="min-w-0 flex-1">
        <div class="flex items-center gap-2 mb-1 flex-wrap">
          <span
            class="inline-flex h-2 w-2 rounded-full shrink-0"
            :class="connected ? 'bg-emerald-500 animate-pulse' : configured ? 'bg-rose-500' : 'bg-amber-500'"
            aria-hidden="true"
          ></span>
          <p
            class="text-[11px] font-bold uppercase tracking-[0.18em] text-rose-500 whitespace-nowrap"
            style="text-align: left; hyphens: none;"
          >
            Cloud Infrastructure
          </p>
          <span
            v-if="project?.name"
            class="inline-flex items-center rounded-md border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] px-2 py-0.5 text-[10px] font-semibold text-[var(--color-text-secondary)]"
          >
            {{ project.name }}
          </span>
          <span
            v-if="environment?.name"
            class="inline-flex items-center rounded-md border border-emerald-500/30 bg-emerald-500/10 px-2 py-0.5 text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-400"
          >
            {{ environment.name }}
          </span>
        </div>

        <h1 class="font-display text-xl sm:text-2xl lg:text-3xl font-semibold tracking-tight text-[var(--color-text-primary)] leading-tight">
          Railway <span class="text-rose-500">Monitor</span>
        </h1>

        <p
          class="mt-1 text-xs sm:text-sm text-[var(--color-text-secondary)] leading-snug"
          style="text-align: left; hyphens: none;"
        >
          Track live service deployments, monthly resource usage, quota warnings, and logs without leaving CandyCutz.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <button
          type="button"
          data-test="railway-auto-refresh-btn"
          @click="$emit('toggle-auto-refresh')"
          class="min-h-[38px] px-3 rounded-xl border text-xs font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap"
          :class="
            autoRefresh
              ? 'border-emerald-500/35 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400'
              : 'border-[var(--color-border)] bg-[var(--color-bg-tertiary)] text-[var(--color-text-secondary)]'
          "
        >
          <span class="h-1.5 w-1.5 rounded-full" :class="autoRefresh ? 'bg-emerald-500' : 'bg-slate-400'"></span>
          <span>Auto: {{ autoRefresh ? '60s' : 'Off' }}</span>
        </button>

        <button
          type="button"
          data-test="railway-config-btn"
          @click="$emit('toggle-config')"
          class="min-h-[38px] px-3 rounded-xl border text-xs font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap"
          :class="
            showConfig
              ? 'border-rose-500 bg-rose-500 text-white'
              : 'border-[var(--color-border)] bg-[var(--color-bg-tertiary)] text-[var(--color-text-primary)] hover:border-rose-500/40'
          "
        >
          <Cog6ToothIcon class="h-4 w-4 shrink-0" />
          <span>Configure</span>
        </button>

        <button
          type="button"
          data-test="railway-refresh-btn"
          :disabled="refreshing"
          @click="$emit('refresh')"
          class="min-h-[38px] px-3.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold inline-flex items-center gap-1.5 transition-colors disabled:opacity-50 cursor-pointer whitespace-nowrap"
        >
          <ArrowPathIcon class="h-4 w-4 shrink-0" :class="{ 'animate-spin': refreshing }" />
          <span>{{ refreshing ? 'Syncing...' : 'Refresh' }}</span>
        </button>
      </div>
    </div>

    <div
      v-if="checkedAt"
      class="pt-3 border-t border-[var(--color-border)] flex flex-wrap items-center justify-between gap-2 text-[11px] text-[var(--color-text-muted)]"
    >
      <span>Project ID: <code class="font-mono text-[var(--color-text-secondary)]">{{ project?.id || 'Not linked' }}</code></span>
      <span>Last synced: {{ formattedCheckedAt }}</span>
    </div>
  </header>
</template>

<script setup>
import { computed } from 'vue';
import { ArrowPathIcon, Cog6ToothIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
  configured: { type: Boolean, default: false },
  connected: { type: Boolean, default: false },
  project: { type: Object, default: null },
  environment: { type: Object, default: null },
  checkedAt: { type: String, default: '' },
  refreshing: { type: Boolean, default: false },
  autoRefresh: { type: Boolean, default: true },
  showConfig: { type: Boolean, default: false },
});

defineEmits(['refresh', 'toggle-auto-refresh', 'toggle-config']);

const formattedCheckedAt = computed(() => {
  if (!props.checkedAt) return '—';
  const d = new Date(props.checkedAt);
  return Number.isNaN(d.getTime()) ? props.checkedAt : d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
});
</script>
