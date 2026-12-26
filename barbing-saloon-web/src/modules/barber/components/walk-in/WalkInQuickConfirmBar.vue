<template>
  <Transition name="walkin-confirm-bar">
    <div
      v-if="visible || submitting"
      class="walkin-confirm-bar-container lg:hidden fixed inset-x-0 z-[60] flex justify-center px-3 pointer-events-none"
      data-test="walkin-floating-confirm-bar"
      role="region"
      aria-label="Quick walk-in confirmation"
    >
      <div
        class="pointer-events-auto inline-flex items-center gap-2.5 rounded-full border border-[var(--color-border)] bg-[var(--color-bg-secondary)]/95 p-1.5 pl-3.5 shadow-xl backdrop-blur-md max-w-[calc(100vw-1.5rem)]"
      >
        <div class="min-w-0 max-w-[145px]">
          <p
            class="text-[11px] font-semibold text-[var(--color-text-primary)] truncate"
            style="text-align: left; hyphens: none;"
          >
            {{ serviceName || 'Walk-In' }}
          </p>
          <p
            class="text-[11px] font-mono font-bold text-[var(--color-accent)] leading-none tabular-nums"
            style="text-align: left; hyphens: none;"
          >
            ₦{{ Number(servicePrice || 0).toLocaleString() }}
            <span class="text-[10px] font-sans font-semibold text-[var(--color-text-muted)]">
              · {{ paymentMethod === 'pending' ? 'Pay Later' : paymentMethod.toUpperCase() }}
            </span>
          </p>
        </div>

        <button
          type="button"
          :disabled="submitting"
          @click="$emit('submit')"
          data-test="floating-submit-walk-in"
          class="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-full bg-[var(--color-accent)] px-4 py-2 text-xs font-bold text-[var(--color-accent-foreground)] shadow-sm hover:brightness-110 active:scale-[0.98] transition-all disabled:opacity-50 cursor-pointer whitespace-nowrap shrink-0"
        >
          <span v-if="submitting" class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-white/30 border-t-white"></span>
          <CheckBadgeIcon v-else class="h-4 w-4 shrink-0" aria-hidden="true" />
          <span>{{ submitting ? 'Booking...' : 'Confirm' }}</span>
        </button>
      </div>
    </div>
  </Transition>
</template>

<script setup>
import { CheckBadgeIcon } from '@heroicons/vue/24/outline';

defineProps({
  visible: { type: Boolean, default: false },
  submitting: { type: Boolean, default: false },
  serviceName: { type: String, default: '' },
  servicePrice: { type: Number, default: 0 },
  paymentMethod: { type: String, default: 'cash' },
});

defineEmits(['submit']);
</script>

<style scoped>
.walkin-confirm-bar-container {
  bottom: max(1.5rem, calc(env(safe-area-inset-bottom, 0px) + 0.75rem));
}

.walkin-confirm-bar-enter-active,
.walkin-confirm-bar-leave-active {
  transition:
    opacity 220ms cubic-bezier(0.16, 1, 0.3, 1),
    transform 220ms cubic-bezier(0.16, 1, 0.3, 1);
}

.walkin-confirm-bar-enter-from,
.walkin-confirm-bar-leave-to {
  opacity: 0;
  transform: translateY(16px) scale(0.97);
}

@media (prefers-reduced-motion: reduce) {
  .walkin-confirm-bar-enter-active,
  .walkin-confirm-bar-leave-active {
    transition: none;
  }
}
</style>

<style>
@media (max-width: 767px) {
  html.has-mobile-tab-bar .walkin-confirm-bar-container {
    bottom: calc(5.25rem + env(safe-area-inset-bottom, 0px));
  }
}
</style>
