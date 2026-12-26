<template>
  <section
    class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] shadow-sm overflow-hidden"
    data-test="walkin-ticket-summary"
  >
    <div class="border-b border-[var(--color-border-subtle)] px-4 sm:px-5 py-3.5 flex items-center justify-between gap-3">
      <div class="flex items-center gap-2.5 min-w-0">
        <div class="h-9 w-9 rounded-xl bg-[var(--color-accent)]/12 border border-[var(--color-accent)]/25 flex items-center justify-center shrink-0">
          <TicketIcon class="h-4.5 w-4.5 text-[var(--color-accent)]" aria-hidden="true" />
        </div>
        <div class="min-w-0">
          <h3 class="font-display text-base font-semibold text-[var(--color-text-primary)] truncate">
            Live Voucher
          </h3>
          <p
            class="text-[11px] font-mono text-[var(--color-text-muted)] truncate"
            style="text-align: left; hyphens: none;"
          >
            {{ currentDateFormatted }}
          </p>
        </div>
      </div>

      <span class="px-2.5 py-1 rounded-lg bg-[var(--color-accent)]/12 border border-[var(--color-accent)]/25 font-mono text-xs font-bold text-[var(--color-accent)] shrink-0">
        {{ dailyCounter?.formatted_counter || form.customer_phone || '#001' }}
      </span>
    </div>

    <div class="p-4 sm:p-5 space-y-3 text-xs">
      <div class="flex items-start justify-between gap-3 pb-2.5 border-b border-[var(--color-border-subtle)]">
        <div class="min-w-0 flex-1">
          <p
            class="text-[10px] uppercase tracking-wider text-[var(--color-text-muted)] font-bold"
            style="text-align: left; hyphens: none;"
          >
            Guest Ticket
          </p>
          <p
            class="mt-0.5 text-sm font-semibold text-[var(--color-text-primary)] truncate"
            style="text-align: left; hyphens: none;"
          >
            {{ displayClientLabel }}
          </p>
        </div>
        <span
          class="shrink-0 inline-flex items-center rounded-lg px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider border"
          :class="
            form.take_immediately !== false
              ? 'bg-purple-500/12 text-purple-700 dark:text-purple-300 border-purple-500/25'
              : 'bg-sky-500/12 text-sky-700 dark:text-sky-300 border-sky-500/25'
          "
        >
          {{ form.take_immediately !== false ? 'In Chair' : 'Queued' }}
        </span>
      </div>

      <div class="flex items-start justify-between gap-3 pb-2.5 border-b border-[var(--color-border-subtle)]">
        <div class="min-w-0 flex-1">
          <p
            class="text-[10px] uppercase tracking-wider text-[var(--color-text-muted)] font-bold"
            style="text-align: left; hyphens: none;"
          >
            Selected Service
          </p>
          <p
            class="mt-0.5 text-sm font-semibold text-[var(--color-text-primary)] truncate"
            style="text-align: left; hyphens: none;"
          >
            {{ selectedServiceName || 'Tap a service to begin' }}
            <span v-if="selectedServiceName" class="text-xs font-normal text-[var(--color-text-muted)]">
              · {{ selectedServiceDuration }}m
            </span>
          </p>
        </div>
        <div class="text-right shrink-0">
          <p
            class="text-[10px] uppercase tracking-wider text-[var(--color-text-muted)] font-bold"
            style="text-align: right; hyphens: none;"
          >
            Time
          </p>
          <p
            class="mt-0.5 text-sm font-mono font-semibold text-[var(--color-text-primary)]"
            style="text-align: right; hyphens: none;"
          >
            {{ form.appointment_time || '--:--' }}
          </p>
        </div>
      </div>

      <div class="flex items-center justify-between gap-3 pb-2.5 border-b border-[var(--color-border-subtle)]">
        <div>
          <p
            class="text-[10px] uppercase tracking-wider text-[var(--color-text-muted)] font-bold"
            style="text-align: left; hyphens: none;"
          >
            Settlement
          </p>
          <p
            class="mt-0.5 text-sm font-semibold text-[var(--color-text-primary)]"
            style="text-align: left; hyphens: none;"
          >
            {{ settlementLabel }}
          </p>
        </div>
        <span
          class="inline-flex items-center px-2.5 py-1 text-[10px] font-bold rounded-lg uppercase tracking-wider border"
          :class="
            form.payment_method === 'pending'
              ? 'bg-amber-500/12 text-amber-700 dark:text-amber-400 border-amber-500/25'
              : 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 border-emerald-500/25'
          "
        >
          {{ form.payment_method === 'pending' ? 'Pay After Cut' : 'Paid at Desk' }}
        </span>
      </div>

      <div
        v-if="form.notes?.trim()"
        class="rounded-xl bg-[var(--color-bg-tertiary)]/65 border border-[var(--color-border-subtle)] px-3 py-2 text-[11px] text-[var(--color-text-secondary)]"
      >
        <span class="font-bold text-[var(--color-text-primary)]">Note:</span> {{ form.notes.trim() }}
      </div>

      <!-- Total Due Box -->
      <div class="rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/75 p-3.5 flex items-center justify-between gap-3">
        <span class="text-xs font-bold uppercase tracking-wider text-[var(--color-text-secondary)]">
          Total Due
        </span>
        <span class="text-2xl font-bold text-[var(--color-accent)] font-mono tabular-nums" data-test="ticket-price">
          ₦{{ Number(selectedServicePrice || 0).toLocaleString() }}
        </span>
      </div>

      <!-- Actions -->
      <div class="flex items-center gap-2.5 pt-1">
        <button
          @click="$emit('reset')"
          type="button"
          class="min-h-[44px] px-4 py-2.5 rounded-xl text-xs font-semibold text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)] border border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/60 hover:bg-[var(--color-bg-tertiary)] transition-colors cursor-pointer"
          data-test="reset-button"
        >
          Reset
        </button>

        <button
          @click="$emit('submit')"
          :disabled="submitting || !isFormValid"
          type="button"
          class="flex-1 min-h-[44px] inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-[var(--color-accent)] text-[var(--color-accent-foreground)] text-xs sm:text-sm font-bold shadow-sm hover:brightness-110 active:scale-[0.99] transition-all disabled:opacity-45 disabled:cursor-not-allowed cursor-pointer"
          data-test="submit-walk-in"
        >
          <span v-if="submitting" class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white"></span>
          <CheckBadgeIcon v-else class="h-4.5 w-4.5 shrink-0" />
          <span>{{ submitting ? 'Booking...' : 'Confirm Walk-In' }}</span>
        </button>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed } from 'vue';
import { TicketIcon, CheckBadgeIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
  form: { type: Object, required: true },
  currentDateFormatted: { type: String, required: true },
  selectedServiceName: { type: String, default: '' },
  selectedServicePrice: { type: Number, default: 0 },
  selectedServiceDuration: { type: Number, default: 30 },
  isFormValid: { type: Boolean, default: false },
  submitting: { type: Boolean, default: false },
  dailyCounter: { type: Object, default: null },
  resolvedDisplayName: { type: String, default: '' },
});

defineEmits(['reset', 'submit']);

const displayClientLabel = computed(() => {
  return props.form.customer_name?.trim() || props.resolvedDisplayName || 'CUS/WALK-IN';
});

const settlementLabel = computed(() => {
  const map = { cash: 'Cash', pos: 'POS Terminal', transfer: 'Bank Transfer', pending: 'Pay After Cut' };
  return map[props.form.payment_method] || props.form.payment_method || 'Cash';
});
</script>
