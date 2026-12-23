<template>
  <div class="lg:col-span-4 lg:sticky lg:top-28 min-w-0">
    <div
      class="rounded-2xl border border-[var(--color-accent)]/30 bg-[var(--color-bg-secondary)] p-4 sm:p-6 shadow-sm space-y-5"
      style="background-image: radial-gradient(circle at 96% 4%, rgba(245, 158, 11, 0.08), transparent 52%);"
    >
      <div>
        <span class="text-[10px] uppercase font-bold text-[var(--color-accent)] tracking-widest block mb-1">
          Chair Reservation
        </span>
        <h3 class="font-display text-xl sm:text-2xl text-[var(--color-text-primary)] font-bold">
          Book {{ firstName }}
        </h3>
        <p
          class="text-[var(--color-text-secondary)] text-xs mt-1 leading-snug"
          style="text-align: left; hyphens: none;"
        >
          {{ reservationHint }}
        </p>
      </div>

      <button
        v-if="useBookButton"
        type="button"
        data-test="book-barber-btn"
        @click="$emit('book', barber)"
        class="flex min-h-[44px] w-full items-center justify-center gap-2 rounded-xl bg-[var(--color-accent)] py-3 px-4 text-xs font-bold text-[var(--color-accent-foreground)] shadow-sm hover:bg-[var(--color-accent-hover)] active:scale-[0.98] transition-all cursor-pointer"
      >
        <span>{{ resolvedBookLabel }}</span>
        <ChevronRightIcon class="w-4 h-4 shrink-0" aria-hidden="true" />
      </button>
      <RouterLink
        v-else
        :to="bookTo || { path: '/customer/dashboard/services', query: { barber_id: barber.id } }"
        data-test="book-barber-btn"
        class="flex min-h-[44px] w-full items-center justify-center gap-2 rounded-xl bg-[var(--color-accent)] py-3 px-4 text-xs font-bold text-[var(--color-accent-foreground)] shadow-sm hover:bg-[var(--color-accent-hover)] active:scale-[0.98] transition-all"
      >
        <span>{{ resolvedBookLabel }}</span>
        <ChevronRightIcon class="w-4 h-4 shrink-0" aria-hidden="true" />
      </RouterLink>

      <p
        v-if="verificationNotice"
        class="rounded-xl border border-amber-500/30 bg-amber-500/10 px-3 py-2.5 text-[11px] font-medium text-amber-700 dark:text-amber-300 leading-relaxed"
        style="text-align: left; hyphens: none;"
      >
        {{ verificationNotice }}
      </p>

      <ul class="pt-4 border-t border-[var(--color-border-subtle)] space-y-2.5 text-xs text-[var(--color-text-secondary)]">
        <li class="flex items-center gap-2.5">
          <CheckCircleIcon class="w-4 h-4 text-emerald-500 shrink-0" aria-hidden="true" />
          <span>Complimentary warm beverage included</span>
        </li>
        <li class="flex items-center gap-2.5">
          <CheckCircleIcon class="w-4 h-4 text-emerald-500 shrink-0" aria-hidden="true" />
          <span>Invigorating hot towel finish</span>
        </li>
        <li class="flex items-center gap-2.5">
          <CheckCircleIcon class="w-4 h-4 text-emerald-500 shrink-0" aria-hidden="true" />
          <span>Signature beard &amp; scalp conditioning</span>
        </li>
      </ul>
    </div>
  </div>
</template>

<script setup>
import { RouterLink } from 'vue-router';
import { CheckCircleIcon, ChevronRightIcon } from '@heroicons/vue/24/outline';

defineProps({
  barber: { type: Object, required: true },
  firstName: { type: String, required: true },
  bookTo: { type: [String, Object], default: null },
  useBookButton: { type: Boolean, default: false },
  resolvedBookLabel: { type: String, required: true },
  reservationHint: { type: String, required: true },
  verificationNotice: { type: String, default: '' },
});

defineEmits(['book']);
</script>
