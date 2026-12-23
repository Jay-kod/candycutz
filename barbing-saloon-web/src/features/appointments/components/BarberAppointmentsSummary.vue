<template>
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3.5 w-full min-w-0">
    <!-- Today -->
    <button
      type="button"
      data-test="summary-today-btn"
      @click="$emit('toggle-today')"
      class="text-left rounded-2xl border p-3 sm:p-4 transition-colors cursor-pointer min-w-0 flex items-center justify-between gap-2.5"
      :class="
        todayOnly
          ? 'border-[var(--color-accent)] bg-[var(--color-accent)]/10 ring-1 ring-[var(--color-accent)]/30'
          : 'border-[var(--color-border)] bg-[var(--color-bg-secondary)] hover:border-[var(--color-accent)]/35'
      "
    >
      <div class="min-w-0">
        <p
          class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-muted)] truncate"
          style="text-align: left; hyphens: none;"
        >
          Today's Queue
        </p>
        <p
          class="mt-0.5 text-lg sm:text-2xl font-display font-semibold text-[var(--color-text-primary)] tabular-nums leading-tight"
          style="text-align: left; hyphens: none;"
        >
          {{ stats.today }}
        </p>
      </div>
      <div class="h-9 w-9 sm:h-10 sm:w-10 rounded-xl bg-[var(--color-accent)]/12 border border-[var(--color-accent)]/25 text-[var(--color-accent)] flex items-center justify-center shrink-0">
        <CalendarDaysIcon class="w-4 h-4 sm:w-5 sm:h-5" />
      </div>
    </button>

    <!-- Pending -->
    <button
      type="button"
      data-test="summary-pending-btn"
      @click="$emit('select-status', currentFilter === 'pending' ? 'all' : 'pending')"
      class="text-left rounded-2xl border p-3 sm:p-4 transition-colors cursor-pointer min-w-0 flex items-center justify-between gap-2.5"
      :class="
        currentFilter === 'pending'
          ? 'border-amber-500/60 bg-amber-500/10 ring-1 ring-amber-500/25'
          : 'border-[var(--color-border)] bg-[var(--color-bg-secondary)] hover:border-amber-500/40'
      "
    >
      <div class="min-w-0">
        <p
          class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-muted)] truncate"
          style="text-align: left; hyphens: none;"
        >
          Pending
        </p>
        <p
          class="mt-0.5 text-lg sm:text-2xl font-display font-semibold text-amber-600 dark:text-amber-400 tabular-nums leading-tight"
          style="text-align: left; hyphens: none;"
        >
          {{ stats.pending }}
        </p>
      </div>
      <div class="h-9 w-9 sm:h-10 sm:w-10 rounded-xl bg-amber-500/12 border border-amber-500/25 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
        <ClockIcon class="w-4 h-4 sm:w-5 sm:h-5" />
      </div>
    </button>

    <!-- Active -->
    <button
      type="button"
      data-test="summary-active-btn"
      @click="$emit('select-status', currentFilter === 'confirmed' ? 'all' : 'confirmed')"
      class="text-left rounded-2xl border p-3 sm:p-4 transition-colors cursor-pointer min-w-0 flex items-center justify-between gap-2.5"
      :class="
        currentFilter === 'confirmed'
          ? 'border-sky-500/60 bg-sky-500/10 ring-1 ring-sky-500/25'
          : 'border-[var(--color-border)] bg-[var(--color-bg-secondary)] hover:border-sky-500/40'
      "
    >
      <div class="min-w-0">
        <p
          class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-muted)] truncate"
          style="text-align: left; hyphens: none;"
        >
          Active
        </p>
        <p
          class="mt-0.5 text-lg sm:text-2xl font-display font-semibold text-sky-600 dark:text-sky-400 tabular-nums leading-tight"
          style="text-align: left; hyphens: none;"
        >
          {{ stats.active }}
        </p>
      </div>
      <div class="h-9 w-9 sm:h-10 sm:w-10 rounded-xl bg-sky-500/12 border border-sky-500/25 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
        <SparklesIcon class="w-4 h-4 sm:w-5 sm:h-5" />
      </div>
    </button>

    <!-- Completed -->
    <button
      type="button"
      data-test="summary-completed-btn"
      @click="$emit('select-status', currentFilter === 'completed' ? 'all' : 'completed')"
      class="text-left rounded-2xl border p-3 sm:p-4 transition-colors cursor-pointer min-w-0 flex items-center justify-between gap-2.5"
      :class="
        currentFilter === 'completed'
          ? 'border-emerald-500/60 bg-emerald-500/10 ring-1 ring-emerald-500/25'
          : 'border-[var(--color-border)] bg-[var(--color-bg-secondary)] hover:border-emerald-500/40'
      "
    >
      <div class="min-w-0">
        <p
          class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-muted)] truncate"
          style="text-align: left; hyphens: none;"
        >
          Completed
        </p>
        <p
          class="mt-0.5 text-lg sm:text-2xl font-display font-semibold text-emerald-600 dark:text-emerald-400 tabular-nums leading-tight"
          style="text-align: left; hyphens: none;"
        >
          {{ stats.completed }}
        </p>
      </div>
      <div class="h-9 w-9 sm:h-10 sm:w-10 rounded-xl bg-emerald-500/12 border border-emerald-500/25 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
        <CheckBadgeIcon class="w-4 h-4 sm:w-5 sm:h-5" />
      </div>
    </button>
  </div>
</template>

<script setup>
import {
  CalendarDaysIcon,
  CheckBadgeIcon,
  ClockIcon,
  SparklesIcon,
} from '@heroicons/vue/24/outline';

defineProps({
  stats: {
    type: Object,
    default: () => ({ today: 0, pending: 0, active: 0, completed: 0 }),
  },
  todayOnly: {
    type: Boolean,
    default: false,
  },
  currentFilter: {
    type: String,
    default: 'all',
  },
});

defineEmits(['toggle-today', 'select-status']);
</script>
