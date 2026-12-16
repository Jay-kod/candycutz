<template>
  <Teleport to="body">
    <!-- Mobile-only soft backdrop dim for interactive / attention-needed cards (< 768px) -->
    <Transition name="cc-backdrop">
      <div
        v-if="activeInteractiveToast"
        data-testid="mobile-alert-backdrop"
        class="fixed inset-0 z-[9998] bg-black/35 dark:bg-black/70 backdrop-blur-[2px] md:hidden"
        @click="activeInteractiveToast.type !== 'loading' ? dismiss(activeInteractiveToast.id) : null"
      ></div>
    </Transition>

    <!--
      Responsive Toast Container:
      - Mobile (< 768px): Bottom-anchored floating reference card with safe-area margin
        (clears mobile bottom nav on passive alerts; sits cleanly above dim backdrop on interactive cards).
      - Desktop (>= 768px): Compact top-right notification stack, never obstructing the viewport.
    -->
    <div
      data-testid="toast-container"
      class="fixed inset-x-0 z-[9999] flex flex-col items-center px-4 pointer-events-none md:inset-x-auto md:top-5 md:right-5 md:bottom-auto md:items-end md:px-0"
      :class="containerMobileBottomClass"
    >
      <TransitionGroup name="cc-toast-card">
        <div
          v-for="t in toasts"
          :key="t.id"
          v-show="t.visible"
          data-testid="toast-card"
          :data-toast-type="t.type"
          :data-toast-category="t.category"
          :role="t.type === 'error' || t.type === 'warning' ? 'alert' : 'status'"
          :aria-live="t.type === 'error' ? 'assertive' : 'polite'"
          class="pointer-events-auto relative w-full max-w-[360px] overflow-hidden rounded-[28px] border border-neutral-200/85 dark:border-white/[0.11] bg-white dark:bg-[#14151B] px-6 pt-7 pb-6 text-center shadow-[0_24px_56px_-14px_rgba(17,24,39,0.22)] dark:shadow-[0_28px_68px_-14px_rgba(0,0,0,0.88)] md:w-[400px] md:max-w-[calc(100vw-2.5rem)] md:rounded-2xl md:px-4 md:py-3.5 md:text-left md:shadow-[0_14px_34px_-10px_rgba(17,24,39,0.16)] md:dark:shadow-[0_18px_42px_-12px_rgba(0,0,0,0.82)]"
          @mouseenter="pause(t.id)"
          @mouseleave="resume(t.id)"
          @touchstart.passive="pause(t.id)"
          @touchend.passive="resume(t.id)"
        >
          <!-- Subtle OLED specular rim in dark mode -->
          <div
            class="pointer-events-none absolute inset-x-8 top-0 h-px bg-gradient-to-r from-transparent via-white/20 to-transparent hidden dark:block"
          ></div>

          <!-- ===================== MOBILE CARD LAYOUT (< 768px) ===================== -->
          <div class="flex flex-col items-center md:hidden">
            <AlertIconBadge
              :type="t.type"
              :tone="t.tone"
              :category="t.category"
              size="lg"
              class="mb-4"
            />

            <!-- Loading state: calm centered message + single spinner pill (matches reference left card) -->
            <template v-if="t.type === 'loading'">
              <p class="text-[14.5px] font-medium text-neutral-600 dark:text-neutral-300 leading-snug max-w-[270px] mb-5">
                {{ t.message || t.title }}
              </p>
              <div
                class="inline-flex min-w-[168px] items-center justify-center gap-2.5 rounded-full bg-[#18181B] dark:bg-white px-6 py-3 text-[14px] font-semibold text-white dark:text-[#111827] shadow-md"
              >
                <span>{{ t.primaryLabel }}</span>
                <svg
                  class="h-4 w-4 animate-spin text-current"
                  viewBox="0 0 24 24"
                  fill="none"
                  aria-hidden="true"
                >
                  <circle class="opacity-25" cx="12" cy="12" r="9.5" stroke="currentColor" stroke-width="2.5" />
                  <path
                    class="opacity-90"
                    fill="currentColor"
                    d="M12 2.5a9.5 9.5 0 019.5 9.5h-2.5A7 7 0 0012 5V2.5z"
                  />
                </svg>
              </div>
            </template>

            <!-- Success / Problem / Warning / Info mobile floating card -->
            <template v-else>
              <h4 class="text-[18.5px] font-bold tracking-tight text-neutral-900 dark:text-white leading-snug mb-1.5">
                {{ t.title }}
              </h4>
              <p
                v-if="t.message"
                class="text-[13.5px] leading-relaxed text-neutral-500 dark:text-neutral-400 max-w-[290px] mb-6 break-words"
              >
                {{ t.message }}
              </p>

              <!-- Two-pill row when a primary CTA or Retry exists; sleek single centered pill otherwise -->
              <div
                class="w-full"
                :class="t.primaryLabel ? 'grid grid-cols-2 gap-3' : 'flex justify-center'"
              >
                <button
                  type="button"
                  data-testid="toast-close-btn"
                  class="rounded-full bg-neutral-100 hover:bg-neutral-200/80 dark:bg-white/[0.09] dark:hover:bg-white/[0.15] px-5 py-3 text-[14px] font-semibold text-neutral-800 dark:text-neutral-100 transition-colors active:scale-[0.98] cursor-pointer focus:outline-none focus:ring-2 focus:ring-neutral-400/50"
                  :class="t.primaryLabel ? 'w-full' : 'min-w-[140px]'"
                  @click.stop="dismiss(t.id)"
                >
                  {{ t.closeLabel }}
                </button>

                <button
                  v-if="t.primaryLabel"
                  type="button"
                  data-testid="toast-primary-btn"
                  class="inline-flex w-full items-center justify-center gap-1.5 rounded-full bg-[#18181B] hover:bg-[#27272A] dark:bg-white dark:hover:bg-neutral-100 px-5 py-3 text-[14px] font-semibold text-white dark:text-[#111827] shadow-sm transition-colors active:scale-[0.98] cursor-pointer focus:outline-none focus:ring-2 focus:ring-neutral-500/50"
                  @click.stop="handlePrimaryAction(t)"
                >
                  <span>{{ t.primaryLabel }}</span>
                  <svg
                    v-if="t.primaryExternal"
                    viewBox="0 0 20 20"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    class="h-3.5 w-3.5 shrink-0"
                    aria-hidden="true"
                  >
                    <path d="M6 14L14 6M8 6h6v6" />
                  </svg>
                </button>
              </div>
            </template>
          </div>

          <!-- ===================== DESKTOP COMPACT TOAST (>= 768px) ===================== -->
          <div class="hidden md:flex md:items-start md:gap-3.5">
            <AlertIconBadge
              :type="t.type"
              :tone="t.tone"
              :category="t.category"
              size="sm"
              class="mt-0.5"
            />

            <div class="min-w-0 flex-1">
              <div class="flex items-start justify-between gap-2">
                <p class="text-[14px] font-bold text-neutral-900 dark:text-white leading-snug">
                  {{ t.title }}
                </p>
                <button
                  v-if="t.type !== 'loading'"
                  type="button"
                  aria-label="Close notification"
                  class="shrink-0 rounded-full p-1 text-neutral-400 hover:bg-neutral-100 hover:text-neutral-700 dark:hover:bg-white/10 dark:hover:text-white transition-colors cursor-pointer"
                  @click.stop="dismiss(t.id)"
                >
                  <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4">
                    <path stroke-linecap="round" d="M6 6l8 8M14 6l-8 8" />
                  </svg>
                </button>
              </div>

              <p
                v-if="t.message"
                class="mt-0.5 text-[13px] leading-snug text-neutral-500 dark:text-neutral-400 break-words"
              >
                {{ t.message }}
              </p>

              <!-- Desktop inline pill controls when loading or actionable -->
              <div v-if="t.type === 'loading' || t.primaryLabel" class="mt-2.5 flex items-center gap-2">
                <span
                  v-if="t.type === 'loading'"
                  class="inline-flex items-center gap-2 rounded-full bg-[#18181B] dark:bg-white px-3.5 py-1.5 text-[12px] font-semibold text-white dark:text-[#111827]"
                >
                  <span>{{ t.primaryLabel }}</span>
                  <svg class="h-3.5 w-3.5 animate-spin text-current" viewBox="0 0 24 24" fill="none">
                    <circle class="opacity-25" cx="12" cy="12" r="9.5" stroke="currentColor" stroke-width="2.5" />
                    <path class="opacity-90" fill="currentColor" d="M12 2.5a9.5 9.5 0 019.5 9.5h-2.5A7 7 0 0012 5V2.5z" />
                  </svg>
                </span>

                <template v-else>
                  <button
                    type="button"
                    class="rounded-full bg-neutral-100 hover:bg-neutral-200/80 dark:bg-white/[0.08] dark:hover:bg-white/[0.15] px-3.5 py-1.5 text-[12px] font-semibold text-neutral-800 dark:text-neutral-200 transition-colors cursor-pointer"
                    @click.stop="dismiss(t.id)"
                  >
                    {{ t.closeLabel }}
                  </button>
                  <button
                    type="button"
                    class="inline-flex items-center gap-1 rounded-full bg-[#18181B] hover:bg-[#27272A] dark:bg-white dark:hover:bg-neutral-100 px-3.5 py-1.5 text-[12px] font-semibold text-white dark:text-[#111827] transition-colors cursor-pointer"
                    @click.stop="handlePrimaryAction(t)"
                  >
                    <span>{{ t.primaryLabel }}</span>
                    <svg
                      v-if="t.primaryExternal"
                      viewBox="0 0 20 20"
                      fill="none"
                      stroke="currentColor"
                      stroke-width="2"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      class="h-3 w-3 shrink-0"
                    >
                      <path d="M6 14L14 6M8 6h6v6" />
                    </svg>
                  </button>
                </template>
              </div>
            </div>
          </div>

          <!-- Auto-dismiss hairline progress bar (passive non-persistent toasts only) -->
          <div
            v-if="t.duration > 0 && !t.persistent"
            class="pointer-events-none absolute inset-x-6 bottom-0 h-[2.5px] overflow-hidden rounded-full bg-neutral-200/60 dark:bg-white/[0.06] md:inset-x-0 md:rounded-none"
          >
            <div
              class="h-full origin-left cc-toast-progress"
              :class="progressBarClass(t)"
              :style="{
                animationDuration: `${t.duration}ms`,
                animationPlayState: t.paused ? 'paused' : 'running',
              }"
            ></div>
          </div>
        </div>
      </TransitionGroup>
    </div>
  </Teleport>
</template>

<script setup>
import { computed, onMounted, onUnmounted } from 'vue';
import { useRouter } from 'vue-router';
import { useToast } from '../composables/useToast';
import AlertIconBadge from './AlertIconBadge.vue';

const { toasts, dismiss, pause, resume } = useToast();

let router = null;
try {
  router = useRouter();
} catch {
  router = null;
}

const activeInteractiveToast = computed(() => {
  return toasts.value.find((t) => t.visible && t.isInteractive) || null;
});

const containerMobileBottomClass = computed(() => {
  if (activeInteractiveToast.value) {
    return 'bottom-[max(1.25rem,env(safe-area-inset-bottom))]';
  }
  // Passive mobile cards clear the bottom tab bar cleanly
  return 'bottom-[calc(4.75rem+env(safe-area-inset-bottom))]';
});

function progressBarClass(toast) {
  if (toast.type === 'success') return 'bg-[#34C759] dark:bg-[#22C55E]';
  if (toast.type === 'error') return 'bg-rose-500';
  if (toast.type === 'warning') return 'bg-amber-400';
  return 'bg-sky-500';
}

function handlePrimaryAction(toast) {
  if (toast.hasRetry && typeof toast.onRetry === 'function') {
    toast.onRetry();
    return;
  }

  if (typeof toast.onAction === 'function') {
    const keepOpen = toast.onAction();
    if (keepOpen !== false) {
      dismiss(toast.id);
    }
    return;
  }

  if (toast.actionHref) {
    if (typeof window !== 'undefined') {
      window.open(toast.actionHref, '_blank', 'noopener,noreferrer');
    }
    dismiss(toast.id);
    return;
  }

  if (toast.actionRoute && router) {
    router.push(toast.actionRoute);
    dismiss(toast.id);
  }
}

function handleKeyDown(e) {
  if (e.key !== 'Escape') return;
  const active = [...toasts.value].reverse().find((t) => t.visible && t.type !== 'loading');
  if (active) {
    dismiss(active.id);
  }
}

onMounted(() => {
  if (typeof window !== 'undefined') {
    window.addEventListener('keydown', handleKeyDown);
  }
});

onUnmounted(() => {
  if (typeof window !== 'undefined') {
    window.removeEventListener('keydown', handleKeyDown);
  }
});
</script>

<style scoped>
.cc-backdrop-enter-active,
.cc-backdrop-leave-active {
  transition: opacity 0.22s ease;
}

.cc-backdrop-enter-from,
.cc-backdrop-leave-to {
  opacity: 0;
}

.cc-toast-card-enter-active {
  transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.24s ease;
}

.cc-toast-card-leave-active {
  transition: transform 0.22s cubic-bezier(0.4, 0, 1, 1), opacity 0.2s ease;
}

.cc-toast-card-enter-from {
  opacity: 0;
  transform: translateY(20px) scale(0.95);
}

.cc-toast-card-leave-to {
  opacity: 0;
  transform: translateY(12px) scale(0.96);
}

@media (min-width: 768px) {
  .cc-toast-card-enter-from {
    opacity: 0;
    transform: translateY(-10px) scale(0.97);
  }

  .cc-toast-card-leave-to {
    opacity: 0;
    transform: translateX(18px) scale(0.97);
  }
}

@keyframes cc-toast-countdown {
  from {
    transform: scaleX(1);
  }
  to {
    transform: scaleX(0);
  }
}

.cc-toast-progress {
  animation-name: cc-toast-countdown;
  animation-timing-function: linear;
  animation-fill-mode: forwards;
}

@media (prefers-reduced-motion: reduce) {
  .cc-toast-card-enter-active,
  .cc-toast-card-leave-active,
  .cc-backdrop-enter-active,
  .cc-backdrop-leave-active {
    transition: opacity 0.15s ease !important;
  }

  .cc-toast-card-enter-from,
  .cc-toast-card-leave-to {
    transform: none !important;
  }
}
</style>
