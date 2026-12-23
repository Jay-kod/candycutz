<template>
  <Transition name="schedule-save-bar">
    <div
      v-if="visible || saving"
      class="schedule-save-bar-container fixed inset-x-0 z-[60] flex justify-center px-3 pointer-events-none"
      data-test="schedule-floating-save-bar"
      role="region"
      aria-label="Unsaved schedule changes"
    >
      <div
        class="pointer-events-auto inline-flex items-center gap-1.5 sm:gap-2 rounded-full border border-[var(--color-border)] bg-[var(--color-bg-secondary)]/95 p-1.5 pl-3 sm:pl-4 shadow-xl backdrop-blur-md max-w-[calc(100vw-1.5rem)]"
      >
        <span class="h-2 w-2 rounded-full bg-[var(--color-accent)] shrink-0" aria-hidden="true"></span>
        <span class="hidden xs:inline text-xs font-medium text-[var(--color-text-secondary)] whitespace-nowrap pr-1">
          Unsaved shifts
        </span>

        <button
          type="button"
          :disabled="saving"
          @click="$emit('discard')"
          class="inline-flex min-h-[36px] items-center justify-center rounded-full px-3 py-1.5 text-xs font-semibold text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)] hover:bg-[var(--color-bg-tertiary)] transition-colors disabled:opacity-50 cursor-pointer whitespace-nowrap"
          data-test="discard-schedule-btn"
        >
          Discard
        </button>

        <button
          type="button"
          :disabled="saving"
          @click="$emit('save')"
          class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-full bg-[var(--color-accent)] px-4 sm:px-5 py-2 text-xs sm:text-sm font-bold text-[var(--color-accent-foreground)] shadow-sm hover:brightness-110 active:scale-[0.98] transition-all disabled:opacity-50 cursor-pointer whitespace-nowrap"
          data-test="floating-save-schedule-btn"
        >
          <span v-if="saving" class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white"></span>
          <CheckCircleIcon v-else class="h-4 w-4 shrink-0" aria-hidden="true" />
          <span>{{ saving ? 'Saving...' : 'Save Schedule' }}</span>
        </button>
      </div>
    </div>
  </Transition>
</template>

<script setup>
import { CheckCircleIcon } from '@heroicons/vue/24/outline';

defineProps({
  visible: {
    type: Boolean,
    default: false,
  },
  saving: {
    type: Boolean,
    default: false,
  },
});

defineEmits(['save', 'discard']);
</script>

<style scoped>
.schedule-save-bar-container {
  bottom: max(1.5rem, calc(env(safe-area-inset-bottom, 0px) + 0.75rem));
}

.schedule-save-bar-enter-active,
.schedule-save-bar-leave-active {
  transition:
    opacity 240ms cubic-bezier(0.16, 1, 0.3, 1),
    transform 240ms cubic-bezier(0.16, 1, 0.3, 1);
}

.schedule-save-bar-enter-from,
.schedule-save-bar-leave-to {
  opacity: 0;
  transform: translateY(16px) scale(0.97);
}

@media (prefers-reduced-motion: reduce) {
  .schedule-save-bar-enter-active,
  .schedule-save-bar-leave-active {
    transition: none;
  }
}
</style>

<style>
@media (max-width: 767px) {
  html.has-mobile-tab-bar .schedule-save-bar-container {
    bottom: calc(5.25rem + env(safe-area-inset-bottom, 0px));
  }
}
</style>
