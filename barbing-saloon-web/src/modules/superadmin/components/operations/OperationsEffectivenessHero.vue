<template>
  <section class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-5 sm:p-7">
    <div class="flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
      <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:gap-6">
        <div
          class="relative flex h-24 w-24 shrink-0 items-center justify-center rounded-full border-4"
          :class="scoreRingClass"
          role="img"
          :aria-label="`System effectiveness score ${score}%`"
        >
          <div class="text-center">
            <span class="block font-display text-2xl font-bold tabular-nums text-[var(--color-text-primary)]">
              {{ score }}%
            </span>
            <span class="block text-[10px] font-semibold uppercase tracking-wider text-[var(--color-text-muted)]">
              Effective
            </span>
          </div>
        </div>

        <div class="space-y-1.5">
          <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-rose-500">
            Super Admin Exclusive · Operations Command
          </p>
          <h1 class="font-display text-2xl font-bold text-[var(--color-text-primary)] sm:text-3xl">
            System Operations Center
          </h1>
          <p class="max-w-xl text-xs text-[var(--color-text-muted)] sm:text-sm">
            Live component health, business effectiveness mapping, exact error redirects, and audited 1-click fixes.
          </p>
          <div class="flex flex-wrap items-center gap-2 pt-1">
            <span
              class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold"
              :class="statusMeta.classes"
            >
              <span class="h-1.5 w-1.5 rounded-full" :class="statusMeta.dot" />
              {{ statusMeta.label }}
            </span>
            <span class="text-[11px] text-[var(--color-text-muted)] tabular-nums">
              Last checked: {{ checkedAtLabel }}
            </span>
          </div>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2.5">
        <button
          type="button"
          class="inline-flex items-center gap-2 rounded-xl border px-3 py-2 text-xs font-semibold transition-colors cursor-pointer"
          :class="autoRefresh
            ? 'border-emerald-500/40 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'
            : 'border-[var(--color-border)] bg-[var(--color-bg-primary)] text-[var(--color-text-muted)] hover:text-[var(--color-text-primary)]'"
          @click="$emit('toggle-auto-refresh')"
        >
          <span
            class="h-2 w-2 rounded-full"
            :class="autoRefresh ? 'bg-emerald-500 animate-pulse' : 'bg-zinc-400'"
          />
          <span>Auto-Refresh (30s): {{ autoRefresh ? 'ON' : 'OFF' }}</span>
        </button>

        <button
          type="button"
          :disabled="refreshing"
          class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-rose-500 disabled:opacity-60 cursor-pointer"
          @click="$emit('refresh')"
        >
          <ArrowPathIcon :class="['h-4 w-4', refreshing ? 'animate-spin' : '']" />
          <span>{{ refreshing ? 'Checking…' : 'Run Full Check' }}</span>
        </button>
      </div>
    </div>

    <div class="mt-6 grid grid-cols-2 gap-3 border-t border-[var(--color-border)] pt-5 sm:grid-cols-3 lg:grid-cols-5">
      <div class="rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-primary)] p-3">
        <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-text-muted)]">Healthy</p>
        <p class="mt-1 font-display text-xl font-bold tabular-nums text-emerald-600 dark:text-emerald-400">
          {{ summary.healthy_count ?? 0 }} / {{ summary.total_components ?? 0 }}
        </p>
      </div>
      <div class="rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-primary)] p-3">
        <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-text-muted)]">Warnings</p>
        <p class="mt-1 font-display text-xl font-bold tabular-nums text-amber-600 dark:text-amber-400">
          {{ summary.warning_count ?? 0 }}
        </p>
      </div>
      <div class="rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-primary)] p-3">
        <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-text-muted)]">Critical</p>
        <p class="mt-1 font-display text-xl font-bold tabular-nums text-rose-600 dark:text-rose-400">
          {{ summary.critical_count ?? 0 }}
        </p>
      </div>
      <div class="rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-primary)] p-3">
        <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-text-muted)]">Actionable Issues</p>
        <p class="mt-1 font-display text-xl font-bold tabular-nums text-[var(--color-text-primary)]">
          {{ summary.open_issues_count ?? 0 }}
        </p>
      </div>
      <div class="rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-primary)] p-3 col-span-2 sm:col-span-1">
        <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-text-muted)]">Failed Jobs</p>
        <p class="mt-1 font-display text-xl font-bold tabular-nums text-[var(--color-text-primary)]">
          {{ summary.failed_jobs_count ?? 0 }}
        </p>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed } from 'vue';
import { ArrowPathIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
  score: { type: Number, default: 0 },
  overallStatus: { type: String, default: 'attention' },
  summary: { type: Object, default: () => ({}) },
  checkedAt: { type: String, default: '' },
  refreshing: { type: Boolean, default: false },
  autoRefresh: { type: Boolean, default: true },
});

defineEmits(['refresh', 'toggle-auto-refresh']);

const scoreRingClass = computed(() => {
  if (props.overallStatus === 'optimal') return 'border-emerald-500 bg-emerald-500/10';
  if (props.overallStatus === 'degraded') return 'border-rose-500 bg-rose-500/10';
  return 'border-amber-500 bg-amber-500/10';
});

const statusMeta = computed(() => {
  if (props.overallStatus === 'optimal') {
    return {
      label: 'Optimal Effectiveness',
      classes: 'border-emerald-500/30 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
      dot: 'bg-emerald-500',
    };
  }
  if (props.overallStatus === 'degraded') {
    return {
      label: 'Degraded — Action Required',
      classes: 'border-rose-500/30 bg-rose-500/10 text-rose-600 dark:text-rose-400',
      dot: 'bg-rose-500',
    };
  }
  return {
    label: 'Needs Attention',
    classes: 'border-amber-500/30 bg-amber-500/10 text-amber-600 dark:text-amber-400',
    dot: 'bg-amber-500',
  };
});

const checkedAtLabel = computed(() => {
  if (!props.checkedAt) return 'Not checked yet';
  return new Date(props.checkedAt).toLocaleString('en-NG', {
    dateStyle: 'medium',
    timeStyle: 'medium',
  });
});
</script>
