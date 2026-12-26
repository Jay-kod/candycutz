<template>
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3.5 w-full min-w-0">
    <!-- Next Ticket -->
    <button
      type="button"
      data-test="summary-next-ticket-btn"
      @click="$emit('select-intake')"
      class="text-left rounded-2xl border p-3 sm:p-4 transition-colors cursor-pointer min-w-0 flex items-center justify-between gap-2.5"
      :class="
        activeSection === 'intake'
          ? 'border-[var(--color-accent)] bg-[var(--color-accent)]/10 ring-1 ring-[var(--color-accent)]/30'
          : 'border-[var(--color-border)] bg-[var(--color-bg-secondary)] hover:border-[var(--color-accent)]/35'
      "
    >
      <div class="min-w-0">
        <p
          class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-muted)] truncate"
          style="text-align: left; hyphens: none;"
        >
          Next Ticket
        </p>
        <p
          class="mt-0.5 text-lg sm:text-2xl font-mono font-bold text-[var(--color-accent)] tabular-nums leading-tight"
          style="text-align: left; hyphens: none;"
        >
          {{ dailyCounter?.formatted_counter || '#001' }}
        </p>
      </div>
      <div class="h-9 w-9 sm:h-10 sm:w-10 rounded-xl bg-[var(--color-accent)]/12 border border-[var(--color-accent)]/25 text-[var(--color-accent)] flex items-center justify-center shrink-0">
        <TicketIcon class="w-4 h-4 sm:w-5 sm:h-5" />
      </div>
    </button>

    <!-- Logged Today -->
    <button
      type="button"
      data-test="summary-today-count-btn"
      @click="$emit('select-log', 'all')"
      class="text-left rounded-2xl border p-3 sm:p-4 transition-colors cursor-pointer min-w-0 flex items-center justify-between gap-2.5"
      :class="
        activeSection === 'log' && logFilter === 'all'
          ? 'border-sky-500/60 bg-sky-500/10 ring-1 ring-sky-500/25'
          : 'border-[var(--color-border)] bg-[var(--color-bg-secondary)] hover:border-sky-500/40'
      "
    >
      <div class="min-w-0">
        <p
          class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-muted)] truncate"
          style="text-align: left; hyphens: none;"
        >
          Walk-Ins Today
        </p>
        <p
          class="mt-0.5 text-lg sm:text-2xl font-display font-semibold text-[var(--color-text-primary)] tabular-nums leading-tight"
          style="text-align: left; hyphens: none;"
        >
          {{ dailyCounter?.today_count ?? 0 }}
        </p>
      </div>
      <div class="h-9 w-9 sm:h-10 sm:w-10 rounded-xl bg-sky-500/12 border border-sky-500/25 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
        <UserGroupIcon class="w-4 h-4 sm:w-5 sm:h-5" />
      </div>
    </button>

    <!-- Paid Today Revenue -->
    <div
      class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-3 sm:p-4 min-w-0 flex items-center justify-between gap-2.5"
      data-test="summary-paid-revenue"
    >
      <div class="min-w-0">
        <p
          class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-muted)] truncate"
          style="text-align: left; hyphens: none;"
        >
          Paid Today
        </p>
        <p
          class="mt-0.5 text-lg sm:text-2xl font-mono font-bold text-emerald-600 dark:text-emerald-400 tabular-nums leading-tight truncate"
          style="text-align: left; hyphens: none;"
        >
          ₦{{ Number(dailyCounter?.today_paid_revenue || 0).toLocaleString() }}
        </p>
      </div>
      <div class="h-9 w-9 sm:h-10 sm:w-10 rounded-xl bg-emerald-500/12 border border-emerald-500/25 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
        <BanknotesIcon class="w-4 h-4 sm:w-5 sm:h-5" />
      </div>
    </div>

    <!-- Unpaid Queue -->
    <button
      type="button"
      data-test="summary-unpaid-btn"
      @click="$emit('select-log', 'unpaid')"
      class="text-left rounded-2xl border p-3 sm:p-4 transition-colors cursor-pointer min-w-0 flex items-center justify-between gap-2.5"
      :class="
        activeSection === 'log' && logFilter === 'unpaid'
          ? 'border-amber-500/60 bg-amber-500/10 ring-1 ring-amber-500/25'
          : (dailyCounter?.today_unpaid_count ?? 0) > 0
            ? 'border-amber-300/70 dark:border-amber-500/35 bg-amber-50/75 dark:bg-amber-500/[0.08] hover:border-amber-500/60'
            : 'border-[var(--color-border)] bg-[var(--color-bg-secondary)] hover:border-amber-500/40'
      "
    >
      <div class="min-w-0">
        <p
          class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-muted)] truncate"
          style="text-align: left; hyphens: none;"
        >
          Unpaid
        </p>
        <p
          class="mt-0.5 text-lg sm:text-2xl font-display font-semibold tabular-nums leading-tight"
          :class="
            (dailyCounter?.today_unpaid_count ?? 0) > 0
              ? 'text-amber-700 dark:text-amber-400'
              : 'text-[var(--color-text-secondary)]'
          "
          style="text-align: left; hyphens: none;"
        >
          {{ dailyCounter?.today_unpaid_count ?? 0 }}
        </p>
      </div>
      <div
        class="h-9 w-9 sm:h-10 sm:w-10 rounded-xl border flex items-center justify-center shrink-0"
        :class="
          (dailyCounter?.today_unpaid_count ?? 0) > 0
            ? 'bg-amber-500/15 border-amber-500/30 text-amber-700 dark:text-amber-400'
            : 'bg-slate-500/12 border-slate-500/25 text-slate-600 dark:text-slate-400'
        "
      >
        <ClockIcon class="w-4 h-4 sm:w-5 sm:h-5" />
      </div>
    </button>
  </div>
</template>

<script setup>
import {
  TicketIcon,
  UserGroupIcon,
  BanknotesIcon,
  ClockIcon,
} from '@heroicons/vue/24/outline';

defineProps({
  dailyCounter: {
    type: Object,
    default: () => ({}),
  },
  activeSection: {
    type: String,
    default: 'all',
  },
  logFilter: {
    type: String,
    default: 'all',
  },
});

defineEmits(['select-intake', 'select-log']);
</script>
