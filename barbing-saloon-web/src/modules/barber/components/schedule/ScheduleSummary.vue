<template>
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3.5 w-full min-w-0">
    <!-- Open Days -->
    <button
      type="button"
      data-test="summary-open-days-btn"
      @click="$emit('select-section', activeSection === 'roster' ? 'all' : 'roster')"
      class="text-left rounded-2xl border p-3 sm:p-4 transition-colors cursor-pointer min-w-0 flex items-center justify-between gap-2.5"
      :class="
        activeSection === 'roster'
          ? 'border-[var(--color-accent)] bg-[var(--color-accent)]/10 ring-1 ring-[var(--color-accent)]/30'
          : 'border-[var(--color-border)] bg-[var(--color-bg-secondary)] hover:border-[var(--color-accent)]/35'
      "
    >
      <div class="min-w-0">
        <p
          class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-muted)] truncate"
          style="text-align: left; hyphens: none;"
        >
          Open Days
        </p>
        <p
          class="mt-0.5 text-lg sm:text-2xl font-display font-semibold text-[var(--color-text-primary)] tabular-nums leading-tight"
          style="text-align: left; hyphens: none;"
        >
          {{ stats.openDays }} <span class="text-xs font-sans text-[var(--color-text-muted)]">/ 7</span>
        </p>
      </div>
      <div class="h-9 w-9 sm:h-10 sm:w-10 rounded-xl bg-[var(--color-accent)]/12 border border-[var(--color-accent)]/25 text-[var(--color-accent)] flex items-center justify-center shrink-0">
        <CalendarDaysIcon class="w-4 h-4 sm:w-5 sm:h-5" />
      </div>
    </button>

    <!-- Weekly Hours -->
    <div
      class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-3 sm:p-4 min-w-0 flex items-center justify-between gap-2.5"
      data-test="summary-weekly-hours"
    >
      <div class="min-w-0">
        <p
          class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-muted)] truncate"
          style="text-align: left; hyphens: none;"
        >
          Weekly Hours
        </p>
        <p
          class="mt-0.5 text-lg sm:text-2xl font-display font-semibold text-sky-600 dark:text-sky-400 tabular-nums leading-tight"
          style="text-align: left; hyphens: none;"
        >
          {{ stats.weeklyHours }}h
        </p>
      </div>
      <div class="h-9 w-9 sm:h-10 sm:w-10 rounded-xl bg-sky-500/12 border border-sky-500/25 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
        <ClockIcon class="w-4 h-4 sm:w-5 sm:h-5" />
      </div>
    </div>

    <!-- Days Off -->
    <div
      class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-3 sm:p-4 min-w-0 flex items-center justify-between gap-2.5"
      data-test="summary-days-off"
    >
      <div class="min-w-0">
        <p
          class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-muted)] truncate"
          style="text-align: left; hyphens: none;"
        >
          Days Off
        </p>
        <p
          class="mt-0.5 text-lg sm:text-2xl font-display font-semibold text-[var(--color-text-secondary)] tabular-nums leading-tight"
          style="text-align: left; hyphens: none;"
        >
          {{ stats.closedDays }}
        </p>
      </div>
      <div class="h-9 w-9 sm:h-10 sm:w-10 rounded-xl bg-slate-500/12 border border-slate-500/25 text-slate-600 dark:text-slate-400 flex items-center justify-center shrink-0">
        <NoSymbolIcon class="w-4 h-4 sm:w-5 sm:h-5" />
      </div>
    </div>

    <!-- Upcoming Bookings -->
    <button
      type="button"
      data-test="summary-upcoming-btn"
      @click="$emit('select-section', activeSection === 'upcoming' ? 'all' : 'upcoming')"
      class="text-left rounded-2xl border p-3 sm:p-4 transition-colors cursor-pointer min-w-0 flex items-center justify-between gap-2.5"
      :class="
        activeSection === 'upcoming'
          ? 'border-emerald-500/60 bg-emerald-500/10 ring-1 ring-emerald-500/25'
          : 'border-[var(--color-border)] bg-[var(--color-bg-secondary)] hover:border-emerald-500/40'
      "
    >
      <div class="min-w-0">
        <p
          class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-muted)] truncate"
          style="text-align: left; hyphens: none;"
        >
          Upcoming
        </p>
        <p
          class="mt-0.5 text-lg sm:text-2xl font-display font-semibold text-emerald-600 dark:text-emerald-400 tabular-nums leading-tight"
          style="text-align: left; hyphens: none;"
        >
          {{ stats.upcomingCount }}
        </p>
      </div>
      <div class="h-9 w-9 sm:h-10 sm:w-10 rounded-xl bg-emerald-500/12 border border-emerald-500/25 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
        <SparklesIcon class="w-4 h-4 sm:w-5 sm:h-5" />
      </div>
    </button>
  </div>
</template>

<script setup>
import {
  CalendarDaysIcon,
  ClockIcon,
  NoSymbolIcon,
  SparklesIcon,
} from '@heroicons/vue/24/outline';

defineProps({
  stats: {
    type: Object,
    default: () => ({ openDays: 0, closedDays: 0, weeklyHours: 0, upcomingCount: 0 }),
  },
  activeSection: {
    type: String,
    default: 'all',
  },
});

defineEmits(['select-section']);
</script>
