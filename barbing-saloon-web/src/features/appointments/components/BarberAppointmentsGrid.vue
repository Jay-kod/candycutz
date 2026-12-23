<template>
  <!-- Loading Skeleton Grid -->
  <div v-if="loading" class="grid gap-3.5 sm:gap-4 grid-cols-1 md:grid-cols-2 xl:grid-cols-3">
    <div
      v-for="idx in 6"
      :key="`skeleton-${idx}`"
      class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-5 space-y-3.5 animate-pulse"
    >
      <div class="flex items-start justify-between gap-3">
        <div class="flex items-center gap-3 flex-1">
          <div class="h-11 w-11 rounded-xl bg-[var(--color-bg-tertiary)] shrink-0"></div>
          <div class="space-y-2 flex-1">
            <div class="h-4 w-32 rounded bg-[var(--color-bg-tertiary)]"></div>
            <div class="h-3 w-24 rounded bg-[var(--color-bg-tertiary)]"></div>
          </div>
        </div>
        <div class="h-5 w-16 rounded-lg bg-[var(--color-bg-tertiary)]"></div>
      </div>
      <div class="h-9 w-full rounded-xl bg-[var(--color-bg-tertiary)]"></div>
      <div class="flex gap-2">
        <div class="h-5 w-16 rounded-lg bg-[var(--color-bg-tertiary)]"></div>
        <div class="h-5 w-20 rounded-lg bg-[var(--color-bg-tertiary)]"></div>
      </div>
    </div>
  </div>

  <!-- Populated Cards Grid -->
  <div v-else-if="appointments.length > 0" class="grid gap-3.5 sm:gap-4 grid-cols-1 md:grid-cols-2 xl:grid-cols-3">
    <BarberAppointmentCard
      v-for="appointment in appointments"
      :key="appointment.id"
      :appointment="appointment"
      @viewReceipt="$emit('viewReceipt', $event)"
      @approve="$emit('approve', $event)"
      @cancel="$emit('cancel', $event)"
      @promptComplete="$emit('promptComplete', $event)"
      @markNoShow="$emit('markNoShow', $event)"
      @forfeitDeposit="$emit('forfeitDeposit', $event)"
    />
  </div>

  <!-- Empty State -->
  <div
    v-else
    class="rounded-2xl border border-dashed border-[var(--color-border)] bg-[var(--color-bg-secondary)]/60 px-5 py-12 sm:py-16 text-center space-y-3"
    data-test="appointments-empty-state"
  >
    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] text-[var(--color-accent)]">
      <ClipboardDocumentCheckIcon class="h-7 w-7" />
    </div>
    <div>
      <h3 class="font-display text-lg sm:text-xl font-semibold text-[var(--color-text-primary)]">
        {{ hasActiveFilters ? 'No Matching Appointments' : 'No Appointments Yet' }}
      </h3>
      <p
        class="mt-1 text-xs sm:text-sm text-[var(--color-text-muted)] max-w-md mx-auto"
        style="text-align: center; hyphens: none;"
      >
        {{
          hasActiveFilters
            ? 'Try clearing your search, channel, or status filters to view more bookings.'
            : 'New client bookings and walk-ins will appear in your chair queue here.'
        }}
      </p>
    </div>
    <div class="pt-1 flex items-center justify-center gap-2.5">
      <button
        v-if="hasActiveFilters"
        type="button"
        data-test="reset-filters-btn"
        @click="$emit('resetFilters')"
        class="min-h-[40px] px-4 py-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] text-xs font-semibold text-[var(--color-text-primary)] hover:border-[var(--color-accent)]/40 hover:text-[var(--color-accent)] transition-colors cursor-pointer"
      >
        Reset Filters
      </button>
      <RouterLink
        to="/barber/walk-in"
        class="min-h-[40px] px-4 py-2 rounded-xl bg-[var(--color-accent)] text-[var(--color-accent-foreground)] text-xs font-bold inline-flex items-center gap-1.5 hover:brightness-110 transition-all"
      >
        <UserPlusIcon class="h-4 w-4" />
        <span>New Walk-In</span>
      </RouterLink>
    </div>
  </div>
</template>

<script setup>
import { RouterLink } from 'vue-router';
import { ClipboardDocumentCheckIcon, UserPlusIcon } from '@heroicons/vue/24/outline';
import BarberAppointmentCard from './BarberAppointmentCard.vue';

defineProps({
  appointments: {
    type: Array,
    required: true,
  },
  loading: {
    type: Boolean,
    default: false,
  },
  hasActiveFilters: {
    type: Boolean,
    default: false,
  },
});

defineEmits([
  'viewReceipt',
  'approve',
  'cancel',
  'promptComplete',
  'markNoShow',
  'forfeitDeposit',
  'resetFilters',
]);
</script>
