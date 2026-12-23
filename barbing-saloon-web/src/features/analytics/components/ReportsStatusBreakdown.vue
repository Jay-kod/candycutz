<template>
  <div class="relative w-full min-w-0 overflow-hidden rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-6 shadow-sm">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 mb-4 sm:mb-5">
      <div class="min-w-0">
        <h2 class="font-display text-base sm:text-lg font-semibold text-[var(--color-text-primary)]">
          Appointment <span class="text-[var(--color-accent)]">Status Breakdown</span>
        </h2>
        <p
          class="text-xs text-[var(--color-text-muted)] mt-0.5"
          style="text-align: left; hyphens: none;"
        >
          Comprehensive distribution across all booking lifecycle states.
        </p>
      </div>

      <div class="flex items-center gap-2 shrink-0">
        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/25 bg-emerald-500/10 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 tabular-nums">
          {{ completionRate }}% Completed
        </span>
        <span class="text-xs font-semibold text-[var(--color-text-muted)] tabular-nums">
          {{ totalAppointments }} total
        </span>
      </div>
    </div>

    <!-- Status Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5 sm:gap-3.5" v-if="statusBreakdown.length > 0">
      <div
        v-for="status in statusBreakdown"
        :key="status.status"
        class="group relative min-w-0 overflow-hidden rounded-xl border p-3.5 sm:p-4 transition-colors duration-200"
        :class="getStatusCardClass(status.status)"
      >
        <div class="flex items-center justify-between gap-1.5">
          <span class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-[var(--color-text-muted)] capitalize truncate">
            {{ formatStatusLabel(status.status) }}
          </span>
          <span class="h-2 w-2 rounded-full shrink-0" :class="getStatusDotClass(status.status)"></span>
        </div>

        <div class="mt-2.5 flex items-baseline justify-between gap-1">
          <p class="font-display text-xl sm:text-2xl font-bold text-[var(--color-text-primary)] tabular-nums" style="text-align: left; hyphens: none;">
            {{ status.count }}
          </p>
          <span class="text-[11px] font-semibold text-[var(--color-text-muted)] tabular-nums">
            {{ computePercentage(status.count) }}%
          </span>
        </div>

        <!-- Progress Bar -->
        <div class="mt-2.5 h-1.5 w-full overflow-hidden rounded-full bg-[var(--color-bg-tertiary)]">
          <div
            class="h-full rounded-full transition-all duration-700"
            :class="getStatusBarClass(status.status)"
            :style="{ width: `${computePercentage(status.count)}%` }"
          ></div>
        </div>
      </div>
    </div>

    <div v-else class="py-8 text-center text-xs text-[var(--color-text-muted)]">
      No status breakdown records available for this selected period.
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  statusBreakdown: { type: Array, required: true },
});

const totalAppointments = computed(() => {
  return props.statusBreakdown.reduce((sum, s) => sum + Number(s.count || 0), 0);
});

const completionRate = computed(() => {
  const tot = totalAppointments.value;
  if (tot === 0) return 0;
  const completedItem = props.statusBreakdown.find((s) => s.status === 'completed');
  const count = Number(completedItem?.count || 0);
  return Math.round((count / tot) * 100);
});

const computePercentage = (count) => {
  const tot = totalAppointments.value;
  if (tot === 0) return 0;
  return Math.round((Number(count || 0) / tot) * 100);
};

const formatStatusLabel = (status) => {
  return String(status || '').replace(/_/g, ' ');
};

const getStatusCardClass = (status) => {
  switch (status) {
    case 'completed':
      return 'border-emerald-500/25 bg-emerald-500/8 hover:border-emerald-500/45';
    case 'confirmed':
    case 'approved':
      return 'border-sky-500/25 bg-sky-500/8 hover:border-sky-500/45';
    case 'pending':
      return 'border-amber-500/25 bg-amber-500/8 hover:border-amber-500/45';
    case 'cancelled':
      return 'border-rose-500/25 bg-rose-500/8 hover:border-rose-500/45';
    case 'no_show':
      return 'border-purple-500/25 bg-purple-500/8 hover:border-purple-500/45';
    default:
      return 'border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/50 hover:border-[var(--color-accent)]/40';
  }
};

const getStatusDotClass = (status) => {
  switch (status) {
    case 'completed':
      return 'bg-emerald-500';
    case 'confirmed':
    case 'approved':
      return 'bg-sky-500';
    case 'pending':
      return 'bg-amber-500';
    case 'cancelled':
      return 'bg-rose-500';
    case 'no_show':
      return 'bg-purple-500';
    default:
      return 'bg-[var(--color-border)]';
  }
};

const getStatusBarClass = (status) => {
  switch (status) {
    case 'completed':
      return 'bg-emerald-500';
    case 'confirmed':
    case 'approved':
      return 'bg-sky-500';
    case 'pending':
      return 'bg-amber-500';
    case 'cancelled':
      return 'bg-rose-500';
    case 'no_show':
      return 'bg-purple-500';
    default:
      return 'bg-[var(--color-border)]';
  }
};
</script>
