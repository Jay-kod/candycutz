<template>
  <div class="mx-auto grid max-w-[344px] grid-cols-2 gap-2 sm:max-w-none sm:gap-4 lg:grid-cols-4">
    <!-- 1. Bookings Card (Amber/Gold — real 6-week activity bars + added/deducted deltas) -->
    <div
      role="button"
      tabindex="0"
      data-testid="customer-card-bookings"
      class="group relative flex min-w-0 flex-col justify-between overflow-hidden rounded-xl sm:rounded-2xl border border-amber-500/25 bg-gradient-to-b from-amber-500/[0.06] via-[var(--color-bg-secondary)] to-[var(--color-bg-tertiary)] p-2.5 sm:p-5 shadow-[0_8px_24px_var(--color-shadow)] transition-all duration-300 hover:-translate-y-0.5 hover:border-amber-400/55 active:scale-[0.98] cursor-pointer touch-manipulation focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500"
      @click="emit('navigate', '/customer/dashboard/bookings')"
      @keydown.enter.prevent="emit('navigate', '/customer/dashboard/bookings')"
      @keydown.space.prevent="emit('navigate', '/customer/dashboard/bookings')"
    >
      <div aria-hidden="true" class="pointer-events-none absolute inset-x-3 sm:inset-x-4 top-0 h-px bg-gradient-to-r from-transparent via-amber-500/70 to-transparent" />

      <div class="flex items-start justify-between gap-1.5 sm:gap-2">
        <div class="min-w-0 flex-1">
          <p class="truncate text-[9px] sm:text-xs font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">
            <span class="sm:hidden">Bookings</span>
            <span class="hidden sm:inline">Total Bookings</span>
          </p>
          <p class="mt-1 sm:mt-1.5 font-display text-xl sm:text-3xl font-bold leading-none tabular-nums text-[var(--color-text-primary)]">
            {{ formatNumber(totalBookings) }}
          </p>
        </div>
        <div class="flex h-7 w-7 sm:h-10 sm:w-10 shrink-0 items-center justify-center rounded-lg sm:rounded-xl border border-amber-500/35 bg-amber-500/15 text-amber-600 dark:text-amber-400 transition-transform duration-300 group-hover:scale-105">
          <CalendarDaysIcon class="h-3.5 w-3.5 sm:h-5 sm:w-5" aria-hidden="true" />
        </div>
      </div>

      <!-- Delta chips -->
      <div class="mt-1.5 sm:mt-2.5 flex flex-wrap items-center gap-1">
        <span
          v-if="bookingsAdded30d > 0"
          data-testid="bookings-added-badge"
          class="inline-flex items-center rounded-full border border-emerald-500/30 bg-emerald-500/10 px-1.5 py-[1px] sm:py-0.5 text-[9px] sm:text-[10px] font-semibold tabular-nums text-emerald-600 dark:text-emerald-400"
        >
          +{{ bookingsAdded30d }}
        </span>
        <span
          v-if="bookingsDeducted30d > 0"
          data-testid="bookings-deducted-badge"
          class="inline-flex items-center rounded-full border border-rose-500/30 bg-rose-500/10 px-1.5 py-[1px] sm:py-0.5 text-[9px] sm:text-[10px] font-semibold tabular-nums text-rose-600 dark:text-rose-400"
        >
          -{{ bookingsDeducted30d }}
        </span>
        <span
          v-if="bookingsAdded30d === 0 && bookingsDeducted30d === 0"
          class="inline-flex items-center rounded-full border border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/70 px-1.5 py-[1px] sm:py-0.5 text-[9px] sm:text-[10px] font-medium text-[var(--color-text-muted)]"
        >
          0 recent
        </span>
      </div>

      <!-- Bespoke 6-week activity mini bar chart -->
      <div class="mt-2 sm:mt-3 flex items-end justify-between gap-1.5 sm:gap-2 border-t border-[var(--color-border-subtle)] pt-1.5 sm:pt-2.5">
        <span class="truncate text-[9px] sm:text-[11px] font-medium text-[var(--color-text-muted)]">
          {{ cancelledBookings > 0 ? `${cancelledBookings} cancelled` : '6-wk activity' }}
        </span>
        <div class="flex h-4 sm:h-6 items-end gap-[2px] sm:gap-[3px] shrink-0" aria-hidden="true">
          <span
            v-for="(bar, idx) in weeklyBars"
            :key="idx"
            :title="`${bar.count} booking${bar.count === 1 ? '' : 's'}`"
            class="w-1 sm:w-2 rounded-sm transition-all duration-300"
            :class="bar.count > 0 ? 'bg-amber-500 dark:bg-amber-400' : 'bg-[var(--color-border)] opacity-60'"
            :style="{ height: `${bar.heightPct}%` }"
          />
        </div>
      </div>
    </div>

    <!-- 2. Upcoming Card (Sky/Blue — next visit ticket strip + 7d added/removed) -->
    <div
      role="button"
      tabindex="0"
      data-testid="customer-card-upcoming"
      class="group relative flex min-w-0 flex-col justify-between overflow-hidden rounded-xl sm:rounded-2xl border border-sky-500/25 bg-gradient-to-b from-sky-500/[0.06] via-[var(--color-bg-secondary)] to-[var(--color-bg-tertiary)] p-2.5 sm:p-5 shadow-[0_8px_24px_var(--color-shadow)] transition-all duration-300 hover:-translate-y-0.5 hover:border-sky-400/55 active:scale-[0.98] cursor-pointer touch-manipulation focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-500"
      @click="emit('navigate', '/customer/dashboard/bookings')"
      @keydown.enter.prevent="emit('navigate', '/customer/dashboard/bookings')"
      @keydown.space.prevent="emit('navigate', '/customer/dashboard/bookings')"
    >
      <div aria-hidden="true" class="pointer-events-none absolute inset-x-3 sm:inset-x-4 top-0 h-px bg-gradient-to-r from-transparent via-sky-500/70 to-transparent" />

      <div class="flex items-start justify-between gap-1.5 sm:gap-2">
        <div class="min-w-0 flex-1">
          <p class="truncate text-[9px] sm:text-xs font-semibold uppercase tracking-wider text-sky-600 dark:text-sky-400">
            Upcoming
          </p>
          <p class="mt-1 sm:mt-1.5 font-display text-xl sm:text-3xl font-bold leading-none tabular-nums text-[var(--color-text-primary)]">
            {{ formatNumber(upcomingBookings) }}
          </p>
        </div>
        <div class="relative flex h-7 w-7 sm:h-10 sm:w-10 shrink-0 items-center justify-center rounded-lg sm:rounded-xl border border-sky-500/35 bg-sky-500/15 text-sky-600 dark:text-sky-400 transition-transform duration-300 group-hover:scale-105">
          <ClockIcon class="h-3.5 w-3.5 sm:h-5 sm:w-5" aria-hidden="true" />
          <span
            v-if="upcomingBookings > 0"
            class="absolute -right-0.5 -top-0.5 h-2 w-2 sm:h-2.5 sm:w-2.5 rounded-full border-2 border-[var(--color-bg-secondary)] bg-sky-500"
            aria-hidden="true"
          />
        </div>
      </div>

      <!-- Delta / status chips -->
      <div class="mt-1.5 sm:mt-2.5 flex flex-wrap items-center gap-1">
        <span
          v-if="upcomingAdded7d > 0"
          data-testid="upcoming-added-badge"
          class="inline-flex items-center rounded-full border border-emerald-500/30 bg-emerald-500/10 px-1.5 py-[1px] sm:py-0.5 text-[9px] sm:text-[10px] font-semibold tabular-nums text-emerald-600 dark:text-emerald-400"
        >
          +{{ upcomingAdded7d }} booked
        </span>
        <span
          v-if="upcomingDeducted7d > 0"
          data-testid="upcoming-deducted-badge"
          class="inline-flex items-center rounded-full border border-rose-500/30 bg-rose-500/10 px-1.5 py-[1px] sm:py-0.5 text-[9px] sm:text-[10px] font-semibold tabular-nums text-rose-600 dark:text-rose-400"
        >
          -{{ upcomingDeducted7d }} removed
        </span>
        <span
          v-if="upcomingAdded7d === 0 && upcomingDeducted7d === 0 && upcomingConfirmed > 0"
          class="inline-flex items-center rounded-full border border-sky-500/30 bg-sky-500/10 px-1.5 py-[1px] sm:py-0.5 text-[9px] sm:text-[10px] font-semibold tabular-nums text-sky-600 dark:text-sky-400"
        >
          {{ upcomingConfirmed }} confirmed
        </span>
        <span
          v-else-if="upcomingAdded7d === 0 && upcomingDeducted7d === 0 && upcomingPending > 0"
          class="inline-flex items-center rounded-full border border-amber-500/30 bg-amber-500/10 px-1.5 py-[1px] sm:py-0.5 text-[9px] sm:text-[10px] font-semibold tabular-nums text-amber-600 dark:text-amber-400"
        >
          {{ upcomingPending }} pending
        </span>
        <span
          v-else-if="upcomingAdded7d === 0 && upcomingDeducted7d === 0"
          class="inline-flex items-center rounded-full border border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/70 px-1.5 py-[1px] sm:py-0.5 text-[9px] sm:text-[10px] font-medium text-[var(--color-text-muted)]"
        >
          Open
        </span>
      </div>

      <!-- Bespoke next visit ticket strip -->
      <div class="mt-2 sm:mt-3 rounded-lg border border-dashed border-sky-500/30 bg-sky-500/[0.06] px-1.5 py-1 sm:px-2 sm:py-1.5">
        <p
          v-if="nextVisitLabel"
          data-testid="upcoming-next-visit"
          class="truncate text-[9px] sm:text-[11px] font-semibold text-sky-700 dark:text-sky-300"
        >
          {{ nextVisitLabel }}
        </p>
        <p
          v-else
          class="truncate text-[9px] sm:text-[11px] font-medium text-[var(--color-text-muted)]"
        >
          No visits scheduled
        </p>
      </div>
    </div>

    <!-- 3. Completed Card (Emerald — completion rate progress gauge + 30d delta) -->
    <div
      role="button"
      tabindex="0"
      data-testid="customer-card-completed"
      class="group relative flex min-w-0 flex-col justify-between overflow-hidden rounded-xl sm:rounded-2xl border border-emerald-500/25 bg-gradient-to-b from-emerald-500/[0.06] via-[var(--color-bg-secondary)] to-[var(--color-bg-tertiary)] p-2.5 sm:p-5 shadow-[0_8px_24px_var(--color-shadow)] transition-all duration-300 hover:-translate-y-0.5 hover:border-emerald-400/55 active:scale-[0.98] cursor-pointer touch-manipulation focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500"
      @click="emit('navigate', '/customer/dashboard/bookings')"
      @keydown.enter.prevent="emit('navigate', '/customer/dashboard/bookings')"
      @keydown.space.prevent="emit('navigate', '/customer/dashboard/bookings')"
    >
      <div aria-hidden="true" class="pointer-events-none absolute inset-x-3 sm:inset-x-4 top-0 h-px bg-gradient-to-r from-transparent via-emerald-500/70 to-transparent" />

      <div class="flex items-start justify-between gap-1.5 sm:gap-2">
        <div class="min-w-0 flex-1">
          <p class="truncate text-[9px] sm:text-xs font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">
            Completed
          </p>
          <p class="mt-1 sm:mt-1.5 font-display text-xl sm:text-3xl font-bold leading-none tabular-nums text-[var(--color-text-primary)]">
            {{ formatNumber(completedBookings) }}
          </p>
        </div>
        <div class="flex h-7 w-7 sm:h-10 sm:w-10 shrink-0 items-center justify-center rounded-lg sm:rounded-xl border border-emerald-500/35 bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 transition-transform duration-300 group-hover:scale-105">
          <CheckCircleIcon class="h-3.5 w-3.5 sm:h-5 sm:w-5" aria-hidden="true" />
        </div>
      </div>

      <!-- Delta chips -->
      <div class="mt-1.5 sm:mt-2.5 flex flex-wrap items-center gap-1">
        <span
          v-if="completedAdded30d > 0"
          data-testid="completed-added-badge"
          class="inline-flex items-center rounded-full border border-emerald-500/30 bg-emerald-500/10 px-1.5 py-[1px] sm:py-0.5 text-[9px] sm:text-[10px] font-semibold tabular-nums text-emerald-600 dark:text-emerald-400"
        >
          +{{ completedAdded30d }} · 30d
        </span>
        <span
          v-else-if="bookingsDeducted30d > 0"
          class="inline-flex items-center rounded-full border border-rose-500/30 bg-rose-500/10 px-1.5 py-[1px] sm:py-0.5 text-[9px] sm:text-[10px] font-semibold tabular-nums text-rose-600 dark:text-rose-400"
        >
          -{{ bookingsDeducted30d }} cancelled
        </span>
        <span
          v-else
          class="inline-flex items-center rounded-full border border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/70 px-1.5 py-[1px] sm:py-0.5 text-[9px] sm:text-[10px] font-medium tabular-nums text-[var(--color-text-muted)]"
        >
          0 · 30d
        </span>
      </div>

      <!-- Bespoke completion rate progress gauge -->
      <div class="mt-2 sm:mt-3 space-y-1 sm:space-y-1.5 border-t border-[var(--color-border-subtle)] pt-1.5 sm:pt-2.5">
        <div class="flex items-center justify-between gap-2 text-[9px] sm:text-[11px]">
          <span class="font-medium text-[var(--color-text-muted)]">Completion</span>
          <span data-testid="completion-rate-value" class="font-bold tabular-nums text-emerald-600 dark:text-emerald-400">
            {{ completionRate }}%
          </span>
        </div>
        <div class="h-1 sm:h-1.5 w-full overflow-hidden rounded-full bg-[var(--color-border)]/70" role="progressbar" :aria-valuenow="completionRate" aria-valuemin="0" aria-valuemax="100" aria-label="Booking completion rate">
          <div
            class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-400 transition-all duration-500"
            :style="{ width: `${completionRate}%` }"
          />
        </div>
      </div>
    </div>

    <!-- 4. Reviews Card (Violet/Indigo — 5-star rating strip + pending review indicator) -->
    <div
      role="button"
      tabindex="0"
      data-testid="customer-card-reviews"
      class="group relative flex min-w-0 flex-col justify-between overflow-hidden rounded-xl sm:rounded-2xl border border-violet-500/25 bg-gradient-to-b from-violet-500/[0.06] via-[var(--color-bg-secondary)] to-[var(--color-bg-tertiary)] p-2.5 sm:p-5 shadow-[0_8px_24px_var(--color-shadow)] transition-all duration-300 hover:-translate-y-0.5 hover:border-violet-400/55 active:scale-[0.98] cursor-pointer touch-manipulation focus:outline-none focus-visible:ring-2 focus-visible:ring-violet-500"
      @click="emit('navigate', '/customer/dashboard/reviews')"
      @keydown.enter.prevent="emit('navigate', '/customer/dashboard/reviews')"
      @keydown.space.prevent="emit('navigate', '/customer/dashboard/reviews')"
    >
      <div aria-hidden="true" class="pointer-events-none absolute inset-x-3 sm:inset-x-4 top-0 h-px bg-gradient-to-r from-transparent via-violet-500/70 to-transparent" />

      <div class="flex items-start justify-between gap-1.5 sm:gap-2">
        <div class="min-w-0 flex-1">
          <p class="truncate text-[9px] sm:text-xs font-semibold uppercase tracking-wider text-violet-600 dark:text-violet-400">
            <span class="sm:hidden">Reviews</span>
            <span class="hidden sm:inline">Reviews Given</span>
          </p>
          <p class="mt-1 sm:mt-1.5 font-display text-xl sm:text-3xl font-bold leading-none tabular-nums text-[var(--color-text-primary)]">
            {{ formatNumber(reviewsCount) }}
          </p>
        </div>
        <div class="flex h-7 w-7 sm:h-10 sm:w-10 shrink-0 items-center justify-center rounded-lg sm:rounded-xl border border-violet-500/35 bg-violet-500/15 text-violet-600 dark:text-violet-400 transition-transform duration-300 group-hover:scale-105">
          <StarIcon class="h-3.5 w-3.5 sm:h-5 sm:w-5" aria-hidden="true" />
        </div>
      </div>

      <!-- Delta / pending chips -->
      <div class="mt-1.5 sm:mt-2.5 flex flex-wrap items-center gap-1">
        <span
          v-if="reviewsAdded30d > 0"
          data-testid="reviews-added-badge"
          class="inline-flex items-center rounded-full border border-emerald-500/30 bg-emerald-500/10 px-1.5 py-[1px] sm:py-0.5 text-[9px] sm:text-[10px] font-semibold tabular-nums text-emerald-600 dark:text-emerald-400"
        >
          +{{ reviewsAdded30d }} · 30d
        </span>
        <span
          v-if="reviewsPendingCount > 0"
          data-testid="reviews-pending-badge"
          class="inline-flex items-center rounded-full border border-amber-500/30 bg-amber-500/10 px-1.5 py-[1px] sm:py-0.5 text-[9px] sm:text-[10px] font-semibold tabular-nums text-amber-600 dark:text-amber-400"
        >
          {{ reviewsPendingCount }} to review
        </span>
        <span
          v-if="reviewsAdded30d === 0 && reviewsPendingCount === 0"
          class="inline-flex items-center rounded-full border border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/70 px-1.5 py-[1px] sm:py-0.5 text-[9px] sm:text-[10px] font-medium text-[var(--color-text-muted)]"
        >
          No feedback
        </span>
      </div>

      <!-- Bespoke 5-star rating strip -->
      <div class="mt-2 sm:mt-3 flex items-center justify-between gap-1.5 sm:gap-2 border-t border-[var(--color-border-subtle)] pt-1.5 sm:pt-2.5">
        <div class="flex items-center gap-0.5 shrink-0" aria-hidden="true">
          <svg
            v-for="star in 5"
            :key="star"
            class="h-3 w-3 sm:h-3.5 sm:w-3.5"
            :class="star <= filledStars ? 'text-amber-400' : 'text-[var(--color-border)]'"
            viewBox="0 0 20 20"
            fill="currentColor"
          >
            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.96a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.368 2.447a1 1 0 00-.364 1.118l1.287 3.96c.3.921-.755 1.688-1.54 1.118l-3.368-2.447a1 1 0 00-1.175 0l-3.368 2.447c-.784.57-1.838-.197-1.539-1.118l1.287-3.96a1 1 0 00-.364-1.118L2.063 9.387c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.95-.69l1.286-3.96z" />
          </svg>
        </div>
        <span class="truncate text-[9px] sm:text-[11px] font-semibold tabular-nums" :class="reviewsAverageRating !== null ? 'text-violet-600 dark:text-violet-400' : 'text-[var(--color-text-muted)]'">
          {{ reviewFooterLabel }}
        </span>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import {
  CalendarDaysIcon,
  ClockIcon,
  CheckCircleIcon,
  StarIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
  stats: {
    type: Object,
    default: () => ({}),
  },
  upcomingAppointments: {
    type: Array,
    default: () => [],
  },
});

const emit = defineEmits(['navigate']);

const formatNumber = (val) => new Intl.NumberFormat('en-NG').format(Number(val || 0));

const totalBookings = computed(() => Number(props.stats?.total_bookings || 0));
const upcomingBookings = computed(() => Number(props.stats?.upcoming_bookings || 0));
const upcomingConfirmed = computed(() => Number(props.stats?.upcoming_confirmed || 0));
const upcomingPending = computed(() => Number(props.stats?.upcoming_pending || 0));
const completedBookings = computed(() => Number(props.stats?.completed_bookings || 0));
const cancelledBookings = computed(() => Number(props.stats?.cancelled_bookings || 0));
const bookingsAdded30d = computed(() => Number(props.stats?.bookings_added_30d || 0));
const bookingsDeducted30d = computed(() => Number(props.stats?.bookings_deducted_30d || 0));
const upcomingAdded7d = computed(() => Number(props.stats?.upcoming_added_7d || 0));
const upcomingDeducted7d = computed(() => Number(props.stats?.upcoming_deducted_7d || 0));
const completedAdded30d = computed(() => Number(props.stats?.completed_added_30d || 0));
const reviewsCount = computed(() => Number(props.stats?.reviews_count || 0));
const reviewsAdded30d = computed(() => Number(props.stats?.reviews_added_30d || 0));
const reviewsPendingCount = computed(() => {
  if (props.stats?.reviews_pending_count !== undefined && props.stats?.reviews_pending_count !== null) {
    return Math.max(0, Number(props.stats.reviews_pending_count));
  }
  return Math.max(0, completedBookings.value - reviewsCount.value);
});

const reviewsAverageRating = computed(() => {
  const raw = props.stats?.reviews_average_rating;
  if (raw === undefined || raw === null || reviewsCount.value === 0) return null;
  const num = Number(raw);
  return Number.isFinite(num) ? num : null;
});

const filledStars = computed(() => {
  if (reviewsAverageRating.value === null) return 0;
  return Math.max(0, Math.min(5, Math.round(reviewsAverageRating.value)));
});

const reviewFooterLabel = computed(() => {
  if (reviewsAverageRating.value !== null) {
    return `${reviewsAverageRating.value.toFixed(1)} avg`;
  }
  if (reviewsPendingCount.value > 0) {
    return 'Rate visit';
  }
  return 'Not rated';
});

const completionRate = computed(() => {
  if (props.stats?.completion_rate !== undefined && props.stats?.completion_rate !== null) {
    return Math.max(0, Math.min(100, Math.round(Number(props.stats.completion_rate))));
  }
  if (totalBookings.value <= 0) return 0;
  return Math.max(0, Math.min(100, Math.round((completedBookings.value / totalBookings.value) * 100)));
});

const weeklyBars = computed(() => {
  const raw = Array.isArray(props.stats?.bookings_last_6_weeks)
    ? props.stats.bookings_last_6_weeks.slice(-6)
    : [];
  while (raw.length < 6) {
    raw.unshift(0);
  }
  const counts = raw.map((n) => Math.max(0, Number(n || 0)));
  const max = Math.max(...counts, 0);
  return counts.map((count) => ({
    count,
    heightPct: max > 0 && count > 0 ? Math.max(24, Math.round((count / max) * 100)) : 14,
  }));
});

const formatShortDate = (dateStr) => {
  if (!dateStr) return '';
  try {
    const d = new Date(`${String(dateStr).slice(0, 10)}T00:00:00`);
    if (Number.isNaN(d.getTime())) return String(dateStr).slice(0, 10);
    return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
  } catch {
    return String(dateStr).slice(0, 10);
  }
};

const nextVisitLabel = computed(() => {
  if (upcomingBookings.value === 0) return '';
  const fromStats = props.stats?.next_appointment;
  const firstUpcoming = Array.isArray(props.upcomingAppointments) && props.upcomingAppointments.length > 0
    ? props.upcomingAppointments[0]
    : null;
  const next = fromStats || (firstUpcoming ? {
    appointment_date: firstUpcoming.appointment_date,
    appointment_time: firstUpcoming.appointment_time,
    service_name: firstUpcoming.service?.name || 'Visit',
  } : null);
  if (!next) return '';
  const parts = [];
  if (next.appointment_date) parts.push(formatShortDate(next.appointment_date));
  if (next.appointment_time) parts.push(String(next.appointment_time).slice(0, 5));
  if (next.service_name) parts.push(next.service_name);
  return parts.join(' · ');
});
</script>
