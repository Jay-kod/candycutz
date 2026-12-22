<template>
  <div class="grid w-full grid-cols-2 gap-2.5 sm:gap-4 lg:grid-cols-4">
    <!-- 1. Today's Bookings -->
    <div
      role="button"
      tabindex="0"
      data-testid="barber-card-today"
      class="group relative flex h-full min-w-0 flex-col justify-between overflow-hidden rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-2.5 sm:p-4 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-amber-500/45 active:scale-[0.98] cursor-pointer touch-manipulation focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500"
      @click="navigate('/barber/appointments')"
      @keydown.enter.prevent="navigate('/barber/appointments')"
      @keydown.space.prevent="navigate('/barber/appointments')"
    >
      <div>
        <div class="flex items-center justify-between gap-2">
          <p class="truncate text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-[var(--color-text-muted)]">
            Today's Bookings
          </p>
          <div class="flex h-7 w-7 sm:h-9 sm:w-9 shrink-0 items-center justify-center rounded-lg sm:rounded-xl border border-amber-500/30 bg-amber-500/12 text-amber-600 dark:text-amber-400">
            <CalendarDaysIcon class="h-3.5 w-3.5 sm:h-4 sm:w-4" aria-hidden="true" />
          </div>
        </div>

        <div class="mt-1 sm:mt-2 flex flex-wrap items-baseline gap-x-1.5 gap-y-1">
          <p class="font-display text-2xl sm:text-3xl font-bold leading-none tabular-nums text-[var(--color-text-primary)]">
            {{ formatNumber(todayBookings) }}
          </p>
          <span class="inline-flex items-center rounded-full border border-amber-500/30 bg-amber-500/10 px-1.5 py-[1px] text-[9px] sm:text-[10px] font-semibold text-amber-600 dark:text-amber-400">
            Today
          </span>
        </div>
      </div>

      <div class="mt-2 sm:mt-3 flex h-[28px] sm:h-[32px] items-center justify-between gap-1.5 border-t border-[var(--color-border-subtle)] pt-1.5 sm:pt-2">
        <span class="truncate text-[9px] sm:text-[11px] font-medium tabular-nums text-[var(--color-text-muted)]">
          {{ completedBookings }}/{{ todayBookings }} done
        </span>
        <div class="flex items-center gap-[3px] shrink-0" aria-hidden="true">
          <span
            v-for="n in 4"
            :key="n"
            class="h-1.5 w-1.5 rounded-full"
            :class="todayBookings > 0 && n <= filledTicks ? 'bg-amber-500 dark:bg-amber-400' : 'bg-[var(--color-border)] opacity-70'"
          />
        </div>
      </div>
    </div>

    <!-- 2. Upcoming -->
    <div
      role="button"
      tabindex="0"
      data-testid="barber-card-upcoming"
      class="group relative flex h-full min-w-0 flex-col justify-between overflow-hidden rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-2.5 sm:p-4 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-sky-500/45 active:scale-[0.98] cursor-pointer touch-manipulation focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-500"
      @click="navigate('/barber/appointments')"
      @keydown.enter.prevent="navigate('/barber/appointments')"
      @keydown.space.prevent="navigate('/barber/appointments')"
    >
      <div>
        <div class="flex items-center justify-between gap-2">
          <p class="truncate text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-[var(--color-text-muted)]">
            Upcoming
          </p>
          <div class="flex h-7 w-7 sm:h-9 sm:w-9 shrink-0 items-center justify-center rounded-lg sm:rounded-xl border border-sky-500/30 bg-sky-500/12 text-sky-600 dark:text-sky-400">
            <ArrowTrendingUpIcon class="h-3.5 w-3.5 sm:h-4 sm:w-4" aria-hidden="true" />
          </div>
        </div>

        <div class="mt-1 sm:mt-2 flex flex-wrap items-baseline gap-x-1.5 gap-y-1">
          <p class="font-display text-2xl sm:text-3xl font-bold leading-none tabular-nums text-[var(--color-text-primary)]">
            {{ formatNumber(upcomingBookings) }}
          </p>
          <span
            class="inline-flex items-center rounded-full border px-1.5 py-[1px] text-[9px] sm:text-[10px] font-semibold"
            :class="upcomingBookings > 0 ? 'border-sky-500/30 bg-sky-500/10 text-sky-600 dark:text-sky-400' : 'border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/70 text-[var(--color-text-muted)]'"
          >
            {{ upcomingBookings > 0 ? 'Scheduled' : 'Open' }}
          </span>
        </div>
      </div>

      <div class="mt-2 sm:mt-3 flex h-[28px] sm:h-[32px] items-center gap-1.5 border-t border-[var(--color-border-subtle)] pt-1.5 sm:pt-2">
        <span
          aria-hidden="true"
          class="h-1.5 w-1.5 shrink-0 rounded-full"
          :class="upcomingBookings > 0 ? 'bg-sky-500' : 'bg-[var(--color-border)]'"
        />
        <span class="truncate text-[9px] sm:text-[11px] font-medium text-[var(--color-text-muted)]">
          {{ upcomingBookings > 0 ? 'Queued ahead' : 'Schedule clear' }}
        </span>
      </div>
    </div>

    <!-- 3. Completed -->
    <div
      role="button"
      tabindex="0"
      data-testid="barber-card-completed"
      class="group relative flex h-full min-w-0 flex-col justify-between overflow-hidden rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-2.5 sm:p-4 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-emerald-500/45 active:scale-[0.98] cursor-pointer touch-manipulation focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500"
      @click="navigate('/barber/appointments')"
      @keydown.enter.prevent="navigate('/barber/appointments')"
      @keydown.space.prevent="navigate('/barber/appointments')"
    >
      <div>
        <div class="flex items-center justify-between gap-2">
          <p class="truncate text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-[var(--color-text-muted)]">
            Completed
          </p>
          <div class="flex h-7 w-7 sm:h-9 sm:w-9 shrink-0 items-center justify-center rounded-lg sm:rounded-xl border border-emerald-500/30 bg-emerald-500/12 text-emerald-600 dark:text-emerald-400">
            <UserGroupIcon class="h-3.5 w-3.5 sm:h-4 sm:w-4" aria-hidden="true" />
          </div>
        </div>

        <div class="mt-1 sm:mt-2 flex flex-wrap items-baseline gap-x-1.5 gap-y-1">
          <p class="font-display text-2xl sm:text-3xl font-bold leading-none tabular-nums text-[var(--color-text-primary)]">
            {{ formatNumber(completedBookings) }}
          </p>
          <span class="inline-flex items-center rounded-full border border-emerald-500/30 bg-emerald-500/10 px-1.5 py-[1px] text-[9px] sm:text-[10px] font-semibold tabular-nums text-emerald-600 dark:text-emerald-400">
            {{ completionRate }}% rate
          </span>
        </div>
      </div>

      <div class="mt-2 sm:mt-3 flex h-[28px] sm:h-[32px] flex-col justify-center gap-0.5 border-t border-[var(--color-border-subtle)] pt-1.5 sm:pt-2">
        <div class="flex items-center justify-between gap-2 text-[9px] sm:text-[11px] leading-none">
          <span class="font-medium text-[var(--color-text-muted)]">Completion</span>
          <span class="font-bold tabular-nums text-emerald-600 dark:text-emerald-400">{{ completionRate }}%</span>
        </div>
        <div class="h-1 sm:h-1.5 w-full overflow-hidden rounded-full bg-[var(--color-border)]/70" role="progressbar" :aria-valuenow="completionRate" aria-valuemin="0" aria-valuemax="100" aria-label="Daily completion rate">
          <div
            class="h-full rounded-full bg-emerald-500 transition-all duration-500"
            :style="{ width: `${completionRate}%` }"
          />
        </div>
      </div>
    </div>

    <!-- 4. No Shows -->
    <div
      role="button"
      tabindex="0"
      data-testid="barber-card-noshows"
      class="group relative flex h-full min-w-0 flex-col justify-between overflow-hidden rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-2.5 sm:p-4 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-rose-500/45 active:scale-[0.98] cursor-pointer touch-manipulation focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500"
      @click="navigate('/barber/appointments')"
      @keydown.enter.prevent="navigate('/barber/appointments')"
      @keydown.space.prevent="navigate('/barber/appointments')"
    >
      <div>
        <div class="flex items-center justify-between gap-2">
          <p class="truncate text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-[var(--color-text-muted)]">
            No Shows
          </p>
          <div class="flex h-7 w-7 sm:h-9 sm:w-9 shrink-0 items-center justify-center rounded-lg sm:rounded-xl border border-rose-500/30 bg-rose-500/12 text-rose-600 dark:text-rose-400">
            <ExclamationTriangleIcon class="h-3.5 w-3.5 sm:h-4 sm:w-4" aria-hidden="true" />
          </div>
        </div>

        <div class="mt-1 sm:mt-2 flex flex-wrap items-baseline gap-x-1.5 gap-y-1">
          <p class="font-display text-2xl sm:text-3xl font-bold leading-none tabular-nums text-[var(--color-text-primary)]">
            {{ formatNumber(noShowCount) }}
          </p>
          <span
            class="inline-flex items-center rounded-full border px-1.5 py-[1px] text-[9px] sm:text-[10px] font-semibold"
            :class="noShowCount > 0 ? 'border-rose-500/30 bg-rose-500/10 text-rose-600 dark:text-rose-400' : 'border-emerald-500/30 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'"
          >
            {{ noShowCount > 0 ? 'Attention' : 'Clean' }}
          </span>
        </div>
      </div>

      <div class="mt-2 sm:mt-3 flex h-[28px] sm:h-[32px] items-center gap-1.5 border-t border-[var(--color-border-subtle)] pt-1.5 sm:pt-2">
        <span
          aria-hidden="true"
          class="h-1.5 w-1.5 shrink-0 rounded-full"
          :class="noShowCount > 0 ? 'bg-rose-500' : 'bg-emerald-500'"
        />
        <span class="truncate text-[9px] sm:text-[11px] font-medium" :class="noShowCount > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-[var(--color-text-muted)]'">
          {{ noShowCount > 0 ? 'Review needed' : 'No misses' }}
        </span>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { useRouter } from 'vue-router';
import {
  CalendarDaysIcon,
  ArrowTrendingUpIcon,
  UserGroupIcon,
  ExclamationTriangleIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
  stats: { type: Object, required: true },
});

const router = useRouter();
const navigate = (path) => {
  if (router && typeof router.push === 'function') {
    router.push(path);
  }
};

const formatNumber = (val) => new Intl.NumberFormat('en-NG').format(Number(val || 0));

const todayBookings = computed(() => Number(props.stats?.today_bookings || 0));
const upcomingBookings = computed(() => Number(props.stats?.upcoming_bookings || 0));
const completedBookings = computed(() => Number(props.stats?.completed_bookings || 0));
const noShowCount = computed(() => Number(props.stats?.no_show_count || 0));

const completionRate = computed(() => {
  if (todayBookings.value <= 0) return 0;
  return Math.max(0, Math.min(100, Math.round((completedBookings.value / todayBookings.value) * 100)));
});

const filledTicks = computed(() => {
  if (todayBookings.value <= 0) return 0;
  return Math.max(0, Math.min(4, Math.round((completedBookings.value / todayBookings.value) * 4)));
});
</script>
