<template>
  <div class="space-y-3.5 sm:space-y-5 min-w-0 w-full">
    <!-- Today's Progress Card -->
    <article class="min-w-0 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-5 shadow-sm">
      <div class="flex items-center justify-between gap-2 pb-3 border-b border-[var(--color-border-subtle)]">
        <h3 class="font-display text-base sm:text-lg font-semibold text-[var(--color-text-primary)] flex items-center gap-2 min-w-0">
          <ClockIcon class="h-5 w-5 text-[var(--color-accent)] shrink-0" aria-hidden="true" />
          <span class="truncate">Today's Progress</span>
        </h3>
        <span class="text-[11px] font-medium text-[var(--color-text-muted)] shrink-0">{{ currentDate }}</span>
      </div>

      <div class="mt-3.5 space-y-2">
        <div class="flex items-baseline justify-between gap-2">
          <span class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-text-muted)]">
            Completed today
          </span>
          <span class="text-lg font-bold tabular-nums text-[var(--color-text-primary)]">
            {{ stats?.completed_bookings ?? 0 }}<span class="text-xs font-medium text-[var(--color-text-muted)]">/{{ stats?.today_bookings ?? 0 }}</span>
          </span>
        </div>
        <div
          class="h-2 w-full overflow-hidden rounded-full bg-[var(--color-border)]/70"
          role="progressbar"
          :aria-valuenow="progressWidth"
          aria-valuemin="0"
          aria-valuemax="100"
          aria-label="Daily appointment completion progress"
        >
          <div
            class="h-full rounded-full bg-[var(--color-accent)] transition-all duration-500 ease-out"
            :style="{ width: `${progressWidth}%` }"
          />
        </div>
      </div>
    </article>

    <!-- Quick Actions -->
    <article class="min-w-0 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-5 shadow-sm">
      <div class="pb-3 border-b border-[var(--color-border-subtle)]">
        <h2 class="font-display text-base sm:text-lg font-semibold text-[var(--color-text-primary)] flex items-center gap-2">
          <BoltIcon class="h-5 w-5 text-[var(--color-accent)] shrink-0" aria-hidden="true" />
          <span>Quick Actions</span>
        </h2>
      </div>

      <div class="mt-3.5 sm:mt-4 grid grid-cols-2 gap-2.5 lg:grid-cols-1">
        <RouterLink
          v-for="action in quickActions"
          :key="action.to"
          :to="action.to"
          class="group min-w-0 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/50 p-2.5 sm:p-3 transition-all duration-200 hover:border-[var(--color-accent)]/40 hover:bg-[var(--color-bg-tertiary)] active:scale-[0.98]"
        >
          <div class="flex flex-col lg:flex-row lg:items-center gap-2 lg:gap-3 min-w-0">
            <div class="flex items-center justify-between">
              <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-[var(--color-border)] bg-[var(--color-bg-secondary)] text-[var(--color-accent)]">
                <component :is="action.icon" class="h-4 w-4" aria-hidden="true" />
              </div>
              <ChevronRightIcon class="h-4 w-4 text-[var(--color-text-muted)] group-hover:text-[var(--color-accent)] transition-colors lg:hidden" aria-hidden="true" />
            </div>
            <div class="min-w-0">
              <p class="text-xs sm:text-sm font-semibold text-[var(--color-text-primary)] group-hover:text-[var(--color-accent)] transition-colors truncate">
                {{ action.label }}
              </p>
              <p
                class="mt-0.5 text-[11px] text-[var(--color-text-muted)] truncate"
                style="text-align: left; hyphens: none;"
              >
                {{ action.description }}
              </p>
            </div>
          </div>
          <ChevronRightIcon class="hidden lg:block h-4 w-4 text-[var(--color-text-muted)] group-hover:text-[var(--color-accent)] shrink-0" aria-hidden="true" />
        </RouterLink>

        <button
          type="button"
          @click="$emit('open-notification')"
          class="group min-w-0 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/50 p-2.5 sm:p-3 text-left transition-all duration-200 hover:border-[var(--color-accent)]/40 hover:bg-[var(--color-bg-tertiary)] active:scale-[0.98] cursor-pointer"
        >
          <div class="flex flex-col lg:flex-row lg:items-center gap-2 lg:gap-3 min-w-0 w-full">
            <div class="flex items-center justify-between">
              <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-amber-500/30 bg-amber-500/12 text-amber-600 dark:text-amber-400">
                <MegaphoneIcon class="h-4 w-4" aria-hidden="true" />
              </div>
              <ChevronRightIcon class="h-4 w-4 text-[var(--color-text-muted)] group-hover:text-[var(--color-accent)] transition-colors lg:hidden" aria-hidden="true" />
            </div>
            <div class="min-w-0">
              <p class="text-xs sm:text-sm font-semibold text-[var(--color-text-primary)] group-hover:text-[var(--color-accent)] transition-colors truncate">
                Notify Clients
              </p>
              <p
                class="mt-0.5 text-[11px] text-[var(--color-text-muted)] truncate"
                style="text-align: left; hyphens: none;"
              >
                Send a broadcast alert
              </p>
            </div>
          </div>
          <ChevronRightIcon class="hidden lg:block h-4 w-4 text-[var(--color-text-muted)] group-hover:text-[var(--color-accent)] shrink-0" aria-hidden="true" />
        </button>
      </div>
    </article>
  </div>
</template>

<script setup>
import { RouterLink } from 'vue-router';
import {
  ClockIcon,
  ChevronRightIcon,
  CalendarIcon,
  ClipboardDocumentCheckIcon,
  UserIcon,
  MegaphoneIcon,
  StarIcon,
  BanknotesIcon,
} from '@heroicons/vue/24/outline';
import { BoltIcon } from '@heroicons/vue/24/solid';

defineProps({
  stats: { type: Object, required: true },
  progressWidth: { type: Number, required: true },
  currentDate: { type: String, required: true },
});

defineEmits(['open-notification']);

const quickActions = [
  { label: 'Open Schedule', description: 'Working hours', to: '/barber/schedule', icon: CalendarIcon },
  { label: 'Appointments', description: 'All bookings', to: '/barber/appointments', icon: ClipboardDocumentCheckIcon },
  { label: 'My Profile', description: 'Bio & photo', to: '/barber/profile', icon: UserIcon },
  { label: 'Client Reviews', description: 'Ratings & notes', to: '/barber/reviews', icon: StarIcon },
  { label: 'Payments', description: 'Receipts & bank', to: '/barber/payments', icon: BanknotesIcon },
];
</script>
