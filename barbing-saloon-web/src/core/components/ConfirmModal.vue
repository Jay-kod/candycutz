<template>
  <Teleport to="body">
    <Transition name="fade">
      <div
        v-if="isOpen"
        class="fixed inset-0 z-[9999] flex items-center justify-center p-4 sm:p-6 select-none"
        role="dialog"
        aria-modal="true"
        :aria-label="title"
        @keydown.esc="isProcessing ? null : (isResolved ? closeImmediately() : cancel())"
      >
        <!-- Backdrop with soft Light / OLED Dark obsidian blur -->
        <div
          class="absolute inset-0 bg-black/40 dark:bg-black/75 backdrop-blur-[3px] transition-opacity"
          @click="isProcessing ? null : (isResolved ? closeImmediately() : cancel())"
        ></div>

        <!--
          Responsive Confirm Panel:
          - Mobile (< 768px): Super-rounded reference card (rounded-[28px], generous vertical padding, full-width rounded-full pills)
          - Desktop (>= 768px): Clean compact modal footprint (rounded-2xl, max-w-[390px])
        -->
        <Transition name="scale">
          <div
            v-if="isOpen"
            data-testid="confirm-modal-card"
            class="relative mx-auto w-full max-w-[360px] md:max-w-[390px] max-h-[calc(100dvh-2rem)] overflow-y-auto rounded-[28px] md:rounded-2xl border border-neutral-200/85 dark:border-white/[0.11] bg-white dark:bg-[#14151B] px-6 pt-7 pb-6 md:p-6 text-center shadow-[0_24px_56px_-14px_rgba(17,24,39,0.24)] dark:shadow-[0_28px_68px_-14px_rgba(0,0,0,0.88)] transition-all"
            @click.stop
          >
            <!-- Subtle dark-mode top specular rim -->
            <div
              class="pointer-events-none absolute top-0 left-1/4 right-1/4 h-[1.5px] rounded-full opacity-0 dark:opacity-100 transition-all duration-300"
              :class="isResolved ? resTheme.topRim : theme.topRim"
            ></div>

            <!-- ===================== STATE 3: RESOLVED FEEDBACK ===================== -->
            <div v-if="isResolved" class="py-1 animate-scale-pop flex flex-col items-center">
              <AlertIconBadge
                :type="resolutionType === 'deleted' || resolutionType === 'cancelled' ? 'error' : 'success'"
                :tone="resolutionType === 'deleted' || resolutionType === 'cancelled' ? 'danger' : 'success'"
                :category="resolutionType === 'deleted' || resolutionType === 'cancelled' ? 'destructive' : category"
                size="lg"
                class="mb-4"
              />

              <h3 class="font-sans text-[19px] font-bold tracking-tight text-neutral-900 dark:text-white mb-1.5">
                {{ resTheme.title }}
              </h3>
              <p class="text-center text-[13.5px] text-neutral-500 dark:text-neutral-400 leading-relaxed mb-4 max-w-[290px]">
                {{ resTheme.message }}
              </p>

              <span
                class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-[11px] font-bold tracking-wider border"
                :class="resTheme.badgeBg"
              >
                {{ resTheme.badgeText }}
              </span>
            </div>

            <!-- ===================== STATE 1 & 2: PROMPT & EXECUTING ===================== -->
            <div v-else class="flex flex-col items-center">
              <AlertIconBadge
                :type="badgeProps.type"
                :tone="badgeProps.tone"
                :category="category"
                size="lg"
                class="mb-4"
              />

              <h3 class="font-sans text-[19px] font-bold tracking-tight text-neutral-900 dark:text-white mb-1.5">
                {{ title }}
              </h3>
              <p class="text-center text-[13.5px] text-neutral-500 dark:text-neutral-400 leading-relaxed mb-6 max-w-[295px]">
                {{ message }}
              </p>

              <!-- Action Pills -->
              <div class="grid grid-cols-2 gap-3 w-full pt-0.5">
                <button
                  type="button"
                  class="w-full rounded-full md:rounded-xl bg-neutral-100 hover:bg-neutral-200/80 dark:bg-white/[0.08] dark:hover:bg-white/[0.14] px-4 py-3 md:py-2.5 text-[14px] font-semibold text-neutral-800 dark:text-neutral-200 transition-colors active:scale-[0.98] focus:outline-none focus:ring-2 focus:ring-neutral-400/50 disabled:opacity-50 cursor-pointer"
                  :disabled="isProcessing"
                  @click="cancel"
                >
                  {{ cancelButtonText }}
                </button>
                <button
                  type="button"
                  class="w-full rounded-full md:rounded-xl px-4 py-3 md:py-2.5 text-[14px] font-semibold shadow-sm transition-all active:scale-[0.98] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-white dark:focus:ring-offset-[#14151B] disabled:opacity-60 flex items-center justify-center gap-2 cursor-pointer"
                  :class="theme.confirmBtn"
                  :disabled="isProcessing"
                  @click="agree"
                >
                  <svg
                    v-if="isProcessing"
                    class="animate-spin h-4 w-4 text-current"
                    xmlns="http://www.w3.org/2000/svg"
                    fill="none"
                    viewBox="0 0 24 24"
                  >
                    <circle
                      class="opacity-25"
                      cx="12"
                      cy="12"
                      r="10"
                      stroke="currentColor"
                      stroke-width="3.5"
                    ></circle>
                    <path
                      class="opacity-90"
                      fill="currentColor"
                      d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                    ></path>
                  </svg>
                  <span>{{ confirmButtonText }}</span>
                </button>
              </div>
            </div>
          </div>
        </Transition>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { computed, onMounted, onUnmounted } from 'vue';
import { useConfirm } from '../composables/useConfirm';
import AlertIconBadge from './AlertIconBadge.vue';

const {
  isOpen,
  title,
  message,
  confirmButtonText,
  cancelButtonText,
  variant,
  category,
  isResolved,
  isProcessing,
  resolutionType,
  resolutionTitle,
  resolutionMessage,
  resolutionBadgeText,
  agree,
  cancel,
  closeImmediately,
} = useConfirm();

const badgeProps = computed(() => {
  if (variant.value === 'danger') {
    return { type: 'error', tone: 'danger' };
  }
  if (variant.value === 'warning') {
    return { type: 'warning', tone: 'problem' };
  }
  if (variant.value === 'info') {
    return { type: 'info', tone: 'info' };
  }
  return { type: 'info', tone: 'primary' };
});

const theme = computed(() => {
  switch (variant.value) {
    case 'danger':
      return {
        topRim: 'bg-rose-500/70',
        confirmBtn:
          'bg-rose-600 hover:bg-rose-500 text-white focus:ring-rose-500',
      };
    case 'warning':
      return {
        topRim: 'bg-amber-500/70',
        confirmBtn:
          'bg-[#18181B] hover:bg-[#27272A] text-white dark:bg-white dark:hover:bg-neutral-100 dark:text-[#111827] focus:ring-amber-500',
      };
    case 'info':
      return {
        topRim: 'bg-sky-500/70',
        confirmBtn:
          'bg-[#18181B] hover:bg-[#27272A] text-white dark:bg-white dark:hover:bg-neutral-100 dark:text-[#111827] focus:ring-sky-500',
      };
    case 'primary':
    default:
      return {
        topRim: 'bg-amber-400/70',
        confirmBtn:
          'bg-[#18181B] hover:bg-[#27272A] text-white dark:bg-white dark:hover:bg-neutral-100 dark:text-[#111827] focus:ring-neutral-500',
      };
  }
});

const resTheme = computed(() => {
  switch (resolutionType.value) {
    case 'deleted':
      return {
        topRim: 'bg-rose-500/70',
        badgeBg:
          'bg-rose-50 dark:bg-rose-500/15 border-rose-200 dark:border-rose-500/30 text-rose-600 dark:text-rose-400',
        badgeText: resolutionBadgeText.value || 'DELETED',
        title: resolutionTitle.value || 'Deleted Successfully',
        message: resolutionMessage.value || 'The item has been permanently removed.',
      };
    case 'cancelled':
      return {
        topRim: 'bg-rose-500/70',
        badgeBg:
          'bg-rose-50 dark:bg-rose-500/15 border-rose-200 dark:border-rose-500/30 text-rose-600 dark:text-rose-400',
        badgeText: resolutionBadgeText.value || 'CANCELLED',
        title: resolutionTitle.value || 'Appointment Cancelled',
        message: resolutionMessage.value || 'The slot has been freed and schedule updated.',
      };
    case 'confirmed':
      return {
        topRim: 'bg-emerald-500/70',
        badgeBg:
          'bg-emerald-50 dark:bg-emerald-500/15 border-emerald-200 dark:border-emerald-500/30 text-emerald-700 dark:text-emerald-400',
        badgeText: resolutionBadgeText.value || 'CONFIRMED',
        title: resolutionTitle.value || 'Appointment Confirmed',
        message: resolutionMessage.value || 'Notifications dispatched and client scheduled.',
      };
    case 'saved':
    default:
      return {
        topRim: 'bg-emerald-500/70',
        badgeBg:
          'bg-emerald-50 dark:bg-emerald-500/15 border-emerald-200 dark:border-emerald-500/30 text-emerald-700 dark:text-emerald-400',
        badgeText: resolutionBadgeText.value || 'SAVED',
        title: resolutionTitle.value || 'Saved Successfully',
        message: resolutionMessage.value || 'Your changes have been saved.',
      };
  }
});

const handleKeyDown = (e) => {
  if (!isOpen.value || isProcessing.value) return;
  if (e.key === 'Escape') {
    if (isResolved.value) {
      closeImmediately();
    } else {
      cancel();
    }
  } else if (e.key === 'Enter') {
    if (isResolved.value) {
      closeImmediately();
    } else {
      agree();
    }
  }
};

onMounted(() => {
  window.addEventListener('keydown', handleKeyDown);
});

onUnmounted(() => {
  window.removeEventListener('keydown', handleKeyDown);
});
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.22s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}

.scale-enter-active {
  transition: transform 0.26s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.22s ease;
}

.scale-leave-active {
  transition: transform 0.18s cubic-bezier(0.4, 0, 1, 1), opacity 0.18s ease;
}

.scale-enter-from {
  opacity: 0;
  transform: scale(0.93) translateY(10px);
}

.scale-leave-to {
  opacity: 0;
  transform: scale(0.96) translateY(6px);
}

@keyframes scale-pop {
  0% {
    transform: scale(0.88);
    opacity: 0;
  }
  65% {
    transform: scale(1.03);
  }
  100% {
    transform: scale(1);
    opacity: 1;
  }
}

.animate-scale-pop {
  animation: scale-pop 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

@media (prefers-reduced-motion: reduce) {
  .scale-enter-active,
  .scale-leave-active,
  .fade-enter-active,
  .fade-leave-active,
  .animate-scale-pop {
    animation: none !important;
    transition: opacity 0.15s ease !important;
  }

  .scale-enter-from,
  .scale-leave-to {
    transform: none !important;
  }
}
</style>
