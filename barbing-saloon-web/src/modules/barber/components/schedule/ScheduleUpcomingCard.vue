<template>
  <article class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] shadow-sm overflow-hidden min-w-0">
    <!-- Header Bar -->
    <div class="flex items-center justify-between gap-2.5 border-b border-[var(--color-border)] px-4 sm:px-5 py-3.5 sm:py-4 bg-[var(--color-bg-tertiary)]/55">
      <div class="flex items-center gap-2.5 min-w-0">
        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[var(--color-accent)]/12 border border-[var(--color-accent)]/25 text-[var(--color-accent)] shrink-0">
          <CalendarDaysIcon class="h-4 w-4" />
        </div>
        <div class="min-w-0">
          <div class="flex items-center gap-2">
            <h2 class="font-display text-base sm:text-lg font-semibold text-[var(--color-text-primary)] leading-tight truncate">
              Upcoming Bookings
            </h2>
            <span class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-md bg-[var(--color-accent)]/15 text-[var(--color-accent)] text-[10px] font-bold tabular-nums">
              {{ normalizedAppointments.length }}
            </span>
          </div>
          <p
            class="text-[11px] text-[var(--color-text-muted)] truncate"
            style="text-align: left; hyphens: none;"
          >
            Pending and confirmed appointments
          </p>
        </div>
      </div>

      <a
        href="/barber/appointments"
        @click="navigate($event, '/barber/appointments')"
        class="inline-flex min-h-[36px] items-center gap-1 px-1.5 text-xs font-bold text-[var(--color-accent)] hover:underline whitespace-nowrap shrink-0"
      >
        <span>View all</span>
        <span aria-hidden="true">&rarr;</span>
      </a>
    </div>

    <!-- Empty State -->
    <div v-if="normalizedAppointments.length === 0" class="px-5 py-10 text-center space-y-3">
      <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-[var(--color-bg-tertiary)] border border-[var(--color-border)] text-[var(--color-accent)]">
        <CalendarDaysIcon class="h-6 w-6" />
      </div>
      <div>
        <p
          class="text-sm font-display font-semibold text-[var(--color-text-primary)]"
          style="text-align: center; hyphens: none;"
        >
          No Upcoming Appointments
        </p>
        <p
          class="mt-0.5 text-xs text-[var(--color-text-muted)]"
          style="text-align: center; hyphens: none;"
        >
          Future scheduled clients will appear here automatically.
        </p>
      </div>
      <div class="pt-1">
        <a
          href="/barber/walk-in"
          @click="navigate($event, '/barber/walk-in')"
          class="inline-flex min-h-[38px] items-center gap-1.5 rounded-xl bg-[var(--color-accent)] px-4 py-2 text-xs font-bold text-[var(--color-accent-foreground)] hover:brightness-110 transition-all"
        >
          <UserPlusIcon class="h-4 w-4 shrink-0" />
          <span>New Walk-In</span>
        </a>
      </div>
    </div>

    <!-- Soft Status-Tinted Upcoming Cards (No Left Vertical Strip) -->
    <div v-else class="p-3 sm:p-4 space-y-2.5">
      <div
        v-for="item in normalizedAppointments"
        :key="item.id"
        data-test="upcoming-booking-card"
        class="flex items-start gap-3 rounded-2xl border p-3 sm:p-3.5 transition-colors min-w-0"
        :class="paletteFor(item.status).card"
      >
        <!-- Calendar Date Tile -->
        <div
          class="flex flex-col items-center justify-center shrink-0 rounded-xl border px-2.5 py-1.5 min-w-[48px] text-center bg-white/80 dark:bg-black/25"
          :class="isTodayDate(item.dateIso) ? 'border-[var(--color-accent)]/50' : 'border-[var(--color-border)]'"
        >
          <span class="text-[9px] uppercase tracking-widest text-[var(--color-text-muted)] font-bold">
            {{ getMonth(item.dateIso) }}
          </span>
          <span class="text-base font-bold text-[var(--color-text-primary)] font-display leading-tight tabular-nums">
            {{ getDay(item.dateIso) }}
          </span>
        </div>

        <!-- Client, Service, Status & Time -->
        <div class="flex-1 min-w-0">
          <div class="flex items-start justify-between gap-2 min-w-0">
            <p
              class="text-sm font-semibold text-[var(--color-text-primary)] truncate"
              style="text-align: left; hyphens: none;"
            >
              {{ item.clientName }}
            </p>
            <span
              class="inline-flex shrink-0 items-center rounded-lg border px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider whitespace-nowrap"
              :class="paletteFor(item.status).badge"
            >
              {{ formatStatus(item.status) }}
            </span>
          </div>

          <p
            class="text-xs text-[var(--color-text-secondary)] truncate mt-0.5"
            style="text-align: left; hyphens: none;"
          >
            {{ item.serviceName }}
          </p>

          <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-1.5 flex-wrap">
              <span class="inline-flex items-center gap-1 rounded-lg border border-[var(--color-border)] bg-white/75 dark:bg-black/25 px-2 py-0.5 font-mono text-[10px] font-bold text-[var(--color-text-primary)] tabular-nums">
                <ClockIcon class="h-3 w-3 text-[var(--color-accent)] shrink-0" />
                <span>{{ formatTimeDisplay(item.timeLabel) }}</span>
              </span>
              <span
                v-if="isTodayDate(item.dateIso)"
                class="rounded-md bg-[var(--color-accent)]/15 border border-[var(--color-accent)]/30 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[var(--color-accent)]"
              >
                Today
              </span>
            </div>

            <span
              v-if="item.price > 0"
              class="font-mono text-xs font-bold text-[var(--color-text-primary)] tabular-nums shrink-0"
            >
              ₦{{ item.price.toLocaleString() }}
            </span>
          </div>
        </div>
      </div>
    </div>
  </article>
</template>

<script setup>
import { computed, getCurrentInstance } from 'vue';
import { CalendarDaysIcon, ClockIcon, UserPlusIcon } from '@heroicons/vue/24/outline';
import {
  formatStatusLabel,
  getAppointmentCardPalette,
  isAppointmentToday,
  normalizeAppointment,
} from '@/features/appointments/utils/barberAppointmentHelpers';

const props = defineProps({
  appointments: {
    type: Array,
    default: () => [],
  },
  getMonth: {
    type: Function,
    required: true,
  },
  getDay: {
    type: Function,
    required: true,
  },
  formatTimeDisplay: {
    type: Function,
    required: true,
  },
});

const normalizedAppointments = computed(() =>
  (props.appointments || []).map((a) => (a?.clientName ? a : normalizeAppointment(a)))
);

function paletteFor(status) {
  return getAppointmentCardPalette(status);
}

function formatStatus(status) {
  return formatStatusLabel(status);
}

function isTodayDate(dateStr) {
  return isAppointmentToday(dateStr);
}

const instance = getCurrentInstance();

function navigate(event, path) {
  const router = instance?.appContext?.config?.globalProperties?.$router;
  if (router?.push) {
    event.preventDefault();
    router.push(path);
  }
}
</script>
