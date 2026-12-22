<template>
  <article class="min-w-0 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-5 shadow-sm">
    <div class="flex items-center justify-between gap-2 pb-3 border-b border-[var(--color-border-subtle)]">
      <h2 class="font-display text-base sm:text-lg font-semibold text-[var(--color-text-primary)] flex items-center gap-2 min-w-0">
        <CalendarDaysIcon class="h-5 w-5 text-[var(--color-accent)] shrink-0" aria-hidden="true" />
        <span class="truncate">Today's Appointments</span>
      </h2>
      <RouterLink
        to="/barber/appointments"
        class="inline-flex min-h-[36px] items-center px-1.5 -mr-1.5 text-xs font-bold text-[var(--color-accent)] hover:underline shrink-0"
      >
        View all &rarr;
      </RouterLink>
    </div>

    <div class="mt-3.5 sm:mt-4 space-y-2.5 sm:space-y-3">
      <div
        v-for="appointment in appointments"
        :key="appointment.id"
        class="flex flex-col xs:flex-row xs:items-start gap-2.5 xs:gap-3.5 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/50 p-3 sm:p-4 transition-colors hover:border-[var(--color-accent)]/35"
      >
        <!-- Time Pill -->
        <div class="inline-flex xs:flex-col items-center xs:items-start shrink-0 gap-1.5">
          <span class="inline-flex items-center rounded-lg border border-[var(--color-accent)]/25 bg-[var(--color-accent)]/10 px-2 py-1 font-mono text-[11px] font-bold tabular-nums text-[var(--color-accent)]">
            {{ appointment.appointment_time }}
          </span>
        </div>

        <div class="min-w-0 flex-1">
          <div class="flex items-start justify-between gap-2">
            <p class="text-sm font-semibold text-[var(--color-text-primary)] truncate">
              {{ appointment.client_name }}
            </p>
            <span
              class="inline-flex shrink-0 items-center rounded-full px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider"
              :class="statusClass(appointment.status)"
            >
              {{ formatStatusLabel(appointment.status) }}
            </span>
          </div>

          <p
            class="mt-0.5 text-xs text-[var(--color-text-secondary)] flex items-center gap-1.5 truncate"
            style="text-align: left; hyphens: none;"
          >
            <ScissorsIcon class="h-3.5 w-3.5 text-[var(--color-text-muted)] shrink-0" aria-hidden="true" />
            <span class="truncate">{{ appointment.service?.name || appointment.service_name || 'General' }}</span>
          </p>

          <div
            v-if="['confirmed', 'checked_in', 'in_progress', 'pending'].includes(appointment.status)"
            class="mt-2.5 flex flex-wrap items-center gap-2"
          >
            <button
              v-if="['confirmed', 'checked_in', 'in_progress'].includes(appointment.status)"
              type="button"
              @click="$emit('complete', appointment.id)"
              class="inline-flex min-h-[36px] items-center gap-1.5 rounded-lg bg-emerald-500/12 px-3 py-1.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-400 border border-emerald-500/30 hover:bg-emerald-500 hover:text-white transition-colors cursor-pointer"
            >
              <CheckIcon class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
              <span>Complete</span>
            </button>
            <button
              v-if="appointment.status === 'confirmed' || appointment.status === 'pending'"
              type="button"
              @click="$emit('no-show', appointment.id)"
              class="inline-flex min-h-[36px] items-center gap-1.5 rounded-lg border border-rose-500/25 bg-rose-500/8 px-3 py-1.5 text-[11px] font-bold text-rose-600 dark:text-rose-400 hover:bg-rose-500 hover:text-white transition-colors cursor-pointer"
            >
              No Show
            </button>
          </div>
        </div>
      </div>

      <!-- Compact Empty State -->
      <div
        v-if="appointments.length === 0"
        class="flex flex-col xs:flex-row xs:items-center justify-between gap-2.5 rounded-xl border border-dashed border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/30 px-3.5 py-3.5 sm:px-4 sm:py-4"
      >
        <div class="flex items-center gap-3 min-w-0">
          <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] text-[var(--color-text-muted)]">
            <CalendarDaysIcon class="h-4.5 w-4.5" aria-hidden="true" />
          </div>
          <div class="min-w-0">
            <p
              class="text-xs sm:text-sm font-medium text-[var(--color-text-primary)]"
              style="text-align: left; hyphens: none;"
            >
              No appointments today.
            </p>
            <p
              class="text-[11px] text-[var(--color-text-muted)]"
              style="text-align: left; hyphens: none;"
            >
              Check your schedule or log a walk-in.
            </p>
          </div>
        </div>
        <RouterLink
          to="/barber/walk-in"
          class="inline-flex min-h-[36px] items-center gap-1 text-xs font-bold text-[var(--color-accent)] hover:underline shrink-0"
        >
          <span>Add Walk-In</span>
          <span aria-hidden="true">&rarr;</span>
        </RouterLink>
      </div>
    </div>
  </article>
</template>

<script setup>
import { RouterLink } from 'vue-router';
import { CalendarDaysIcon, ScissorsIcon, CheckIcon } from '@heroicons/vue/24/outline';

defineProps({
  appointments: { type: Array, required: true },
});

defineEmits(['complete', 'no-show']);

function formatStatusLabel(status) {
  return String(status || 'pending').replace(/_/g, ' ');
}

function statusClass(status) {
  const s = (status || '').toLowerCase();
  if (s === 'confirmed' || s === 'completed') return 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 border border-emerald-500/25';
  if (s === 'checked_in' || s === 'in_progress') return 'bg-sky-500/12 text-sky-700 dark:text-sky-400 border border-sky-500/25';
  if (s === 'pending') return 'bg-amber-500/12 text-amber-700 dark:text-amber-400 border border-amber-500/25';
  if (s === 'cancelled' || s === 'no_show') return 'bg-rose-500/12 text-rose-600 dark:text-rose-400 border border-rose-500/25';
  return 'bg-[var(--color-bg-tertiary)] text-[var(--color-text-muted)] border border-[var(--color-border)]';
}
</script>
