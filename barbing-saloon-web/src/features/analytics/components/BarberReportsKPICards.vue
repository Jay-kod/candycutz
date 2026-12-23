<template>
  <div class="grid w-full grid-cols-2 gap-2.5 sm:gap-4 xl:grid-cols-4 min-w-0">
    <!-- Revenue -->
    <div class="group h-full min-w-0 rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-3 sm:p-5 shadow-sm transition-colors duration-200 hover:border-[var(--color-accent)]/40 flex flex-col justify-between gap-2.5 sm:gap-4">
      <div class="flex items-start justify-between gap-2 min-w-0">
        <p
          class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-[var(--color-text-muted)] leading-tight"
          style="text-align: left; hyphens: none;"
        >
          Total Revenue
        </p>
        <div class="flex h-7 w-7 sm:h-9 sm:w-9 shrink-0 items-center justify-center rounded-lg sm:rounded-xl bg-emerald-500/10 border border-emerald-500/20">
          <BanknotesIcon class="h-4 w-4 sm:h-4.5 sm:w-4.5 text-emerald-500" aria-hidden="true" />
        </div>
      </div>
      <div>
        <p class="font-display text-xl xs:text-2xl sm:text-3xl font-bold text-emerald-600 dark:text-emerald-400 tabular-nums leading-none truncate" style="text-align: left; hyphens: none;">
          ₦{{ formatCurrency(performanceMetrics.total_revenue) }}
        </p>
        <p class="mt-1.5 text-[10px] sm:text-xs text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
          From completed bookings
        </p>
      </div>
    </div>

    <!-- Appointments -->
    <div class="group h-full min-w-0 rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-3 sm:p-5 shadow-sm transition-colors duration-200 hover:border-[var(--color-accent)]/40 flex flex-col justify-between gap-2.5 sm:gap-4">
      <div class="flex items-start justify-between gap-2 min-w-0">
        <p
          class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-[var(--color-text-muted)] leading-tight"
          style="text-align: left; hyphens: none;"
        >
          Appointments
        </p>
        <div class="flex h-7 w-7 sm:h-9 sm:w-9 shrink-0 items-center justify-center rounded-lg sm:rounded-xl bg-[var(--color-accent)]/12 border border-[var(--color-accent)]/25">
          <CalendarDaysIcon class="h-4 w-4 sm:h-4.5 sm:w-4.5 text-[var(--color-accent)]" aria-hidden="true" />
        </div>
      </div>
      <div>
        <p class="font-display text-xl xs:text-2xl sm:text-3xl font-bold text-[var(--color-accent)] tabular-nums leading-none" style="text-align: left; hyphens: none;">
          {{ performanceMetrics.clients_served || 0 }}
        </p>
        <p class="mt-1.5 text-[10px] sm:text-xs text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
          Successfully completed
        </p>
      </div>
    </div>

    <!-- Completion Rate -->
    <div class="group h-full min-w-0 rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-3 sm:p-5 shadow-sm transition-colors duration-200 hover:border-[var(--color-accent)]/40 flex flex-col justify-between gap-2.5 sm:gap-4">
      <div class="flex items-start justify-between gap-2 min-w-0">
        <p
          class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-[var(--color-text-muted)] leading-tight"
          style="text-align: left; hyphens: none;"
        >
          Completion Rate (%)
        </p>
        <div class="flex h-7 w-7 sm:h-9 sm:w-9 shrink-0 items-center justify-center rounded-lg sm:rounded-xl bg-blue-500/10 border border-blue-500/20">
          <UsersIcon class="h-4 w-4 sm:h-4.5 sm:w-4.5 text-blue-500" aria-hidden="true" />
        </div>
      </div>
      <div>
        <p class="font-display text-xl xs:text-2xl sm:text-3xl font-bold text-blue-600 dark:text-blue-400 tabular-nums leading-none" style="text-align: left; hyphens: none;">
          {{ performanceMetrics.completion_rate || 0 }}
        </p>
        <p class="mt-1.5 text-[10px] sm:text-xs text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
          Appointments completed
        </p>
      </div>
    </div>

    <!-- Avg Rating -->
    <div class="group h-full min-w-0 rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-3 sm:p-5 shadow-sm transition-colors duration-200 hover:border-[var(--color-accent)]/40 flex flex-col justify-between gap-2.5 sm:gap-4">
      <div class="flex items-start justify-between gap-2 min-w-0">
        <p
          class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-[var(--color-text-muted)] leading-tight"
          style="text-align: left; hyphens: none;"
        >
          Average Rating
        </p>
        <div class="flex h-7 w-7 sm:h-9 sm:w-9 shrink-0 items-center justify-center rounded-lg sm:rounded-xl bg-amber-500/10 border border-amber-500/20">
          <StarIcon class="h-4 w-4 sm:h-4.5 sm:w-4.5 text-amber-500 fill-current" aria-hidden="true" />
        </div>
      </div>
      <div>
        <p class="font-display text-xl xs:text-2xl sm:text-3xl font-bold text-[var(--color-text-primary)] tabular-nums leading-none inline-flex items-center gap-1.5" style="text-align: left; hyphens: none;">
          <span>{{ formattedRating }}</span>
          <StarIcon class="h-4 w-4 sm:h-5 sm:w-5 text-amber-500 fill-current shrink-0" aria-hidden="true" />
        </p>
        <p class="mt-1.5 text-[10px] sm:text-xs text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
          From customer reviews
        </p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { BanknotesIcon, CalendarDaysIcon, UsersIcon } from '@heroicons/vue/24/outline';
import { StarIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
  performanceMetrics: { type: Object, required: true },
});

const formattedRating = computed(() => {
  const raw = props.performanceMetrics?.average_rating ?? props.performanceMetrics?.avg_rating ?? 0;
  return Number(raw || 0).toFixed(1);
});

const formatCurrency = (value) => {
  return new Intl.NumberFormat('en-NG', { maximumFractionDigits: 0 }).format(Number(value || 0));
};
</script>
