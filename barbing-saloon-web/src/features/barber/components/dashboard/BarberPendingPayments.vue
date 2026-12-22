<template>
  <div
    v-if="payments?.length > 0"
    class="min-w-0 w-full rounded-2xl border border-amber-500/35 bg-[var(--color-bg-secondary)] shadow-sm overflow-hidden"
  >
    <div class="flex items-center justify-between gap-3 border-b border-[var(--color-border-subtle)] px-4 sm:px-5 py-3 bg-amber-500/[0.06]">
      <div class="flex items-center gap-2.5 min-w-0">
        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-500/15 border border-amber-500/25 text-amber-600 dark:text-amber-400">
          <BanknotesIcon class="h-4 w-4" aria-hidden="true" />
        </div>
        <div class="min-w-0">
          <h2 class="font-display text-sm sm:text-base font-semibold text-[var(--color-text-primary)] truncate">
            Verify Customer Payments
          </h2>
          <p
            class="text-[11px] font-medium text-amber-700 dark:text-amber-400"
            style="text-align: left; hyphens: none;"
          >
            {{ payments.length }} receipt(s) awaiting review
          </p>
        </div>
      </div>
    </div>

    <div class="divide-y divide-[var(--color-border-subtle)]">
      <div
        v-for="booking in payments"
        :key="'pay-' + booking.id"
        class="flex flex-col xs:flex-row xs:items-center justify-between gap-2.5 px-4 sm:px-5 py-3.5 transition-colors hover:bg-[var(--color-bg-tertiary)]/50"
        data-test="pending-payment-item"
      >
        <div class="flex-1 min-w-0">
          <div class="flex items-center justify-between gap-2">
            <p class="text-sm font-semibold text-[var(--color-text-primary)] truncate">
              {{ booking.customer_name }}
            </p>
            <span class="shrink-0 text-sm text-[var(--color-accent)] font-mono font-bold tabular-nums">
              ₦{{ formatNumber(booking.price) }}
            </span>
          </div>
          <p
            class="text-xs text-[var(--color-text-muted)] mt-0.5 truncate"
            style="text-align: left; hyphens: none;"
          >
            {{ booking.service_name || 'Grooming Service' }}
          </p>
        </div>

        <button
          type="button"
          @click="$emit('view-receipt', booking)"
          class="inline-flex min-h-[38px] w-full xs:w-auto items-center justify-center gap-1.5 rounded-xl bg-[var(--color-accent)]/12 border border-[var(--color-accent)]/30 px-3.5 py-2 text-xs font-bold text-[var(--color-accent)] hover:bg-[var(--color-accent)] hover:text-white transition-all shrink-0 cursor-pointer"
        >
          <DocumentTextIcon class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
          <span>Inspect Receipt</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { BanknotesIcon, DocumentTextIcon } from '@heroicons/vue/24/outline';

defineProps({
  payments: {
    type: Array,
    required: true,
  },
});

defineEmits(['view-receipt']);

const formatNumber = (val) => new Intl.NumberFormat('en-NG').format(Number(val || 0));
</script>
