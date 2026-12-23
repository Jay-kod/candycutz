<template>
  <div class="grid gap-3 sm:gap-5 grid-cols-2 xl:grid-cols-4 w-full min-w-0">
    <!-- Revenue -->
    <div class="group min-w-0 rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-6 shadow-sm transition-colors duration-300 hover:border-[var(--color-accent)]/40">
      <div class="flex items-center gap-2 sm:gap-3 mb-3 sm:mb-4 min-w-0">
        <BanknotesIcon class="h-4.5 w-4.5 sm:h-5 sm:w-5 text-emerald-500 shrink-0" />
        <p class="text-xs sm:text-sm text-[var(--color-text-secondary)] font-medium truncate" style="text-align: left; hyphens: none;">
          Total Revenue
        </p>
      </div>
      <p class="font-display text-2xl sm:text-3xl text-emerald-500 tabular-nums" style="text-align: left; hyphens: none;">
        ₦{{ formatCurrency(performanceMetrics.total_revenue) }}
      </p>
      <p class="mt-1.5 text-[11px] sm:text-xs text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
        From completed bookings
      </p>
    </div>

    <!-- Appointments -->
    <div class="group min-w-0 rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-6 shadow-sm transition-colors duration-300 hover:border-[var(--color-accent)]/40">
      <div class="flex items-center gap-2 sm:gap-3 mb-3 sm:mb-4 min-w-0">
        <CalendarDaysIcon class="h-4.5 w-4.5 sm:h-5 sm:w-5 text-[var(--color-accent)] shrink-0" />
        <p class="text-xs sm:text-sm text-[var(--color-text-secondary)] font-medium truncate" style="text-align: left; hyphens: none;">
          Appointments
        </p>
      </div>
      <p class="font-display text-2xl sm:text-3xl text-[var(--color-accent)] tabular-nums" style="text-align: left; hyphens: none;">
        {{ performanceMetrics.clients_served || 0 }}
      </p>
      <p class="mt-1.5 text-[11px] sm:text-xs text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
        Successfully completed
      </p>
    </div>

    <!-- Completion Rate -->
    <div class="group min-w-0 rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-6 shadow-sm transition-colors duration-300 hover:border-[var(--color-accent)]/40">
      <div class="flex items-center gap-2 sm:gap-3 mb-3 sm:mb-4 min-w-0">
        <UsersIcon class="h-4.5 w-4.5 sm:h-5 sm:w-5 text-blue-500 shrink-0" />
        <p class="text-xs sm:text-sm text-[var(--color-text-secondary)] font-medium truncate" style="text-align: left; hyphens: none;">
          Completion Rate (%)
        </p>
      </div>
      <p class="font-display text-2xl sm:text-3xl text-blue-500 tabular-nums" style="text-align: left; hyphens: none;">
        {{ performanceMetrics.completion_rate || 0 }}
      </p>
      <p class="mt-1.5 text-[11px] sm:text-xs text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
        Appointments completed
      </p>
    </div>

    <!-- Avg Rating -->
    <div class="group min-w-0 rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-6 shadow-sm transition-colors duration-300 hover:border-[var(--color-accent)]/40">
      <div class="flex items-center gap-2 sm:gap-3 mb-3 sm:mb-4 min-w-0">
        <UserGroupIcon class="h-4.5 w-4.5 sm:h-5 sm:w-5 text-sky-500 shrink-0" />
        <p class="text-xs sm:text-sm text-[var(--color-text-secondary)] font-medium truncate" style="text-align: left; hyphens: none;">
          Average Rating
        </p>
      </div>
      <p class="font-display text-2xl sm:text-3xl text-sky-500 tabular-nums" style="text-align: left; hyphens: none;">
        ⭐ {{ formattedRating }}
      </p>
      <p class="mt-1.5 text-[11px] sm:text-xs text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
        From customer reviews
      </p>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { BanknotesIcon, CalendarDaysIcon, UsersIcon, UserGroupIcon } from '@heroicons/vue/24/outline';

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
