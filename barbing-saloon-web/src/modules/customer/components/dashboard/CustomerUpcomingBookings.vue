<template>
  <article class="min-w-0 rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-5 shadow-sm flex flex-col justify-between">
    <div>
      <div class="flex items-center justify-between gap-2 pb-3 border-b border-[var(--color-border-subtle)]">
        <h2 class="font-display text-base sm:text-lg font-semibold text-[var(--color-text-primary)] flex items-center gap-2 min-w-0">
          <CalendarIcon class="w-5 h-5 text-[var(--color-accent)] shrink-0" />
          <span class="truncate">Upcoming Appointments</span>
        </h2>
        <RouterLink
          to="/customer/dashboard/bookings"
          class="inline-flex min-h-[36px] items-center px-1.5 -mr-1.5 text-xs font-bold text-[var(--color-accent)] hover:underline shrink-0"
        >
          View all &rarr;
        </RouterLink>
      </div>

      <div class="mt-3.5 sm:mt-4 space-y-3">
        <div 
          v-for="booking in appointments" 
          :key="booking.id" 
          class="group rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/50 p-3.5 sm:p-5 transition-all duration-300 hover:border-[var(--color-accent)]/40 hover:bg-[var(--color-bg-tertiary)]"
        >
          <div class="flex items-start gap-3">
            <div class="h-10 w-10 sm:h-11 sm:w-11 shrink-0 flex items-center justify-center rounded-xl bg-[var(--color-accent)]/10 text-[var(--color-accent)] border border-[var(--color-accent)]/20 shadow-inner">
              <CalendarIcon class="h-5 w-5" />
            </div>
            <div class="min-w-0 flex-1">
              <div class="flex items-start justify-between gap-2">
                <p class="font-display text-sm sm:text-base text-[var(--color-text-primary)] group-hover:text-[var(--color-accent)] transition-colors truncate">
                  {{ booking.service?.name || 'Grooming Session' }}
                </p>
                <StatusBadge :status="booking.status || 'pending'" size="sm" class="shrink-0" />
              </div>

              <div class="mt-1.5 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-[var(--color-text-secondary)]">
                <span class="flex items-center gap-1.5 font-mono">
                  <ClockIcon class="h-3.5 w-3.5 text-[var(--color-accent)] shrink-0" />
                  {{ booking.appointment_date }} at {{ booking.appointment_time }}
                </span>
                <span class="hidden xs:inline text-[var(--color-border)]">•</span>
                <span class="flex items-center gap-1.5">
                  <UserIcon class="h-3.5 w-3.5 text-[var(--color-accent)] shrink-0" />
                  {{ booking.barber?.name || 'Assigned Barber' }}
                </span>
              </div>

              <!-- Verification Check-in Code -->
              <div v-if="booking.status === 'confirmed' && booking.verification_code" class="mt-3 flex flex-wrap items-center gap-2">
                <span class="text-[10px] uppercase tracking-widest text-emerald-600 dark:text-emerald-400 font-bold">Check-in Code:</span>
                <button
                  type="button"
                  @click.prevent="$emit('copy', booking.verification_code)"
                  class="inline-flex min-h-[36px] items-center gap-2 bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/30 rounded-lg px-3 py-1 text-emerald-600 dark:text-emerald-400 font-mono text-xs tracking-wider font-bold cursor-pointer transition-colors"
                  title="Copy Code"
                >
                  <span>{{ booking.verification_code }}</span>
                  <DocumentDuplicateIcon class="h-3.5 w-3.5 shrink-0" />
                </button>
              </div>

              <!-- Pending Bank Transfer Alert -->
              <div v-if="booking.status === 'pending' && !booking.deposit_paid" class="mt-3 rounded-lg border border-[var(--color-accent)]/30 bg-[var(--color-accent)]/5 p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                <div class="flex items-start sm:items-center justify-between gap-2 min-w-0">
                  <div class="flex items-start sm:items-center gap-2 min-w-0">
                    <BuildingLibraryIcon class="h-4 w-4 text-[var(--color-accent)] shrink-0 mt-0.5 sm:mt-0" />
                    <span class="text-xs text-[var(--color-text-secondary)] leading-snug break-words">
                      Transfer to <strong class="text-[var(--color-text-primary)]">{{ getBank(booking).bank_name }}</strong>:
                      <span class="font-mono text-[var(--color-text-primary)] font-bold tracking-wider ml-1 whitespace-nowrap">{{ getBank(booking).account_number }}</span>
                    </span>
                  </div>
                  <button 
                    type="button"
                    @click.prevent="$emit('copy', getBank(booking).account_number)"
                    class="min-h-[36px] min-w-[36px] inline-flex items-center justify-center text-[var(--color-accent)] bg-[var(--color-accent)]/10 hover:bg-[var(--color-accent)]/20 rounded-lg transition-colors cursor-pointer shrink-0"
                    title="Copy Account Number"
                    aria-label="Copy Account Number"
                  >
                    <DocumentDuplicateIcon class="h-4 w-4" />
                  </button>
                </div>
                <RouterLink 
                  to="/customer/dashboard/bookings" 
                  class="inline-flex min-h-[36px] items-center gap-1 text-xs font-bold text-[var(--color-accent)] hover:underline shrink-0"
                >
                  <span>Upload Receipt</span>
                  <span>&rarr;</span>
                </RouterLink>
              </div>
            </div>
          </div>
        </div>

        <div
          v-if="appointments.length === 0"
          class="flex flex-col xs:flex-row xs:items-center justify-between gap-2.5 rounded-xl border border-dashed border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/30 px-3.5 py-3.5 sm:px-4 sm:py-4"
        >
          <div class="flex items-center gap-3 min-w-0">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] text-[var(--color-text-muted)]">
              <CalendarIcon class="h-4.5 w-4.5" aria-hidden="true" />
            </div>
            <div class="min-w-0">
              <p
                class="text-xs sm:text-sm font-medium text-[var(--color-text-primary)]"
                style="text-align: left; hyphens: none;"
              >
                No upcoming appointments scheduled.
              </p>
              <p
                class="text-[11px] text-[var(--color-text-muted)]"
                style="text-align: left; hyphens: none;"
              >
                Your next confirmed visit will appear here.
              </p>
            </div>
          </div>
          <RouterLink
            to="/customer/dashboard/services"
            class="inline-flex min-h-[36px] items-center gap-1 text-xs font-bold text-[var(--color-accent)] hover:underline shrink-0"
          >
            <span>Book now</span>
            <span aria-hidden="true">&rarr;</span>
          </RouterLink>
        </div>
      </div>
    </div>
  </article>
</template>

<script setup>
import { RouterLink } from 'vue-router';
import { CalendarIcon, ClockIcon, UserIcon, DocumentDuplicateIcon, BuildingLibraryIcon } from '@heroicons/vue/24/outline';
import StatusBadge from '@/shared/ui/StatusBadge.vue';

const props = defineProps({
  appointments: {
    type: Array,
    default: () => [],
  },
  fallbackBank: {
    type: Object,
    default: () => ({
      bank_name: 'Zenith Bank',
      account_name: 'Candy Cutz Luxury Grooming',
      account_number: '1012345678',
    }),
  },
});

defineEmits(['copy']);

const getBank = (booking) => {
  if (booking?.bank_details?.bank_name && booking?.bank_details?.account_number) {
    return booking.bank_details;
  }
  return props.fallbackBank;
};
</script>

