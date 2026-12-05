<template>
  <div class="theme-toggle-container relative inline-flex items-center" ref="switchContainerRef">
    <!-- Single Unified Compact Toggle Switch (Light <-> Dark) -->
    <button
      type="button"
      role="switch"
      :aria-checked="isDark"
      :aria-label="`Theme switch: currently ${isDark ? 'Dark' : 'Light'} mode. Click to switch to ${isDark ? 'Light' : 'Dark'} mode`"
      :title="`Theme: ${isDark ? 'Dark' : 'Light'} mode. Click to switch to ${isDark ? 'Light' : 'Dark'} mode.`"
      class="theme-toggle-switch group relative inline-flex items-center w-[66px] h-[24px] p-[2px] rounded-full cursor-pointer select-none focus:outline-none focus-visible:ring-2 focus-visible:ring-gold shrink-0 transition-[border-color,box-shadow,filter] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
      :class="[
        isDark
          ? 'border border-gold/35 shadow-[inset_0_2px_4px_rgba(0,0,0,0.8),_0_0_10px_rgba(255,153,0,0.16)] hover:border-gold/65'
          : 'border border-gold/40 shadow-[inset_0_2px_3px_rgba(204,122,0,0.08),_0_1px_5px_rgba(255,153,0,0.12)] hover:border-gold/65',
        isAnimating ? 'is-toggling' : ''
      ]"
      @click="handleToggle"
    >
      <!-- Dual-layer atmospheric track backdrop (GPU opacity cross-fade) -->
      <span
        class="theme-toggle-backdrop pointer-events-none absolute inset-0 rounded-full overflow-hidden"
        aria-hidden="true"
      >
        <!-- Night sky atmosphere + twinkling micro-stars -->
        <span
          class="theme-track-night absolute inset-0 rounded-full transition-opacity duration-[380ms] ease-[cubic-bezier(0.22,1,0.36,1)]"
          :class="isDark ? 'opacity-100' : 'opacity-0'"
        >
          <span
            class="theme-star theme-star-1"
            :class="isDark ? 'opacity-90 scale-100' : 'opacity-0 scale-0'"
          />
          <span
            class="theme-star theme-star-2"
            :class="isDark ? 'opacity-75 scale-100' : 'opacity-0 scale-0'"
          />
          <span
            class="theme-star theme-star-3"
            :class="isDark ? 'opacity-65 scale-100' : 'opacity-0 scale-0'"
          />
        </span>

        <!-- Warm daylight atmosphere + drifting solar sheen -->
        <span
          class="theme-track-day absolute inset-0 rounded-full transition-opacity duration-[380ms] ease-[cubic-bezier(0.22,1,0.36,1)]"
          :class="!isDark ? 'opacity-100' : 'opacity-0'"
        >
          <span
            class="theme-sun-glow absolute -right-2 -top-2 size-8 rounded-full"
            :class="!isDark ? 'translate-x-0 scale-100' : '-translate-x-4 scale-75'"
          />
        </span>
      </span>

      <!-- LIGHT label (visible on the left when in Light mode) -->
      <span
        class="theme-label-light relative z-10 pointer-events-none select-none uppercase"
        :class="!isDark ? 'is-visible opacity-100 translate-x-0 scale-100' : 'opacity-0 -translate-x-1.5 scale-95'"
      >
        LIGHT
      </span>

      <!-- DARK label (visible on the right when in Dark mode) -->
      <span
        class="theme-label-dark relative z-10 pointer-events-none select-none uppercase drop-shadow-[0_1px_2px_rgba(255,153,0,0.25)]"
        :class="isDark ? 'is-visible opacity-100 translate-x-0 scale-100' : 'opacity-0 translate-x-1.5 scale-95'"
      >
        DARK
      </span>

      <!-- Decoupled Knob Physics: outer slider owns X travel, inner body owns squish/bounce/glow -->
      <span
        class="knob-slider transform-gpu will-change-transform relative z-20 block size-[20px] shrink-0 pointer-events-none"
        :class="isDark ? 'translate-x-0' : 'translate-x-[42px]'"
      >
        <span
          v-if="isAnimating"
          :key="pulseKey"
          class="knob-pulse-ring pointer-events-none absolute inset-0 rounded-full"
          aria-hidden="true"
        />

        <span
          class="knob-body relative flex items-center justify-center w-full h-full rounded-full bg-white"
          :class="[
            isDark
              ? 'border-[1.5px] border-gold shadow-[0_1px_6px_rgba(255,153,0,0.45)]'
              : 'border border-gold/55 shadow-[0_1px_5px_rgba(255,153,0,0.3)]',
            isAnimating ? 'is-stretching' : ''
          ]"
        >
          <!-- Sun Icon in Light Mode (Rotational spin-in + warm glow) -->
          <Sun
            class="theme-icon theme-icon-sun absolute size-3 text-gold drop-shadow-[0_0_2px_rgba(255,153,0,0.35)]"
            :class="!isDark ? 'opacity-100 rotate-0 scale-100' : 'opacity-0 -rotate-180 scale-50'"
            stroke-width="2.4"
          />

          <!-- Moon with Stars Icon in Dark Mode (Orbital crescent tilt-in) -->
          <MoonStar
            class="theme-icon theme-icon-moon absolute size-3 text-gold drop-shadow-[0_0_2px_rgba(255,153,0,0.35)]"
            :class="isDark ? 'opacity-100 rotate-0 scale-100' : 'opacity-0 rotate-[135deg] scale-50'"
            stroke-width="2.4"
          />
        </span>
      </span>
    </button>
  </div>
</template>

<script setup>
import { ref, onBeforeUnmount } from 'vue';
import { useTheme } from '@/core/composables/useTheme';
import { Sun, MoonStar } from 'lucide-vue-next';

const { isDark, toggleTheme } = useTheme();
const switchContainerRef = ref(null);
const isAnimating = ref(false);
const pulseKey = ref(0);

let animationTimer = null;
let activeViewTransition = null;

function prefersReducedMotion() {
  return (
    typeof window !== 'undefined' &&
    typeof window.matchMedia === 'function' &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches
  );
}

function triggerLocalSwitchAnimation() {
  if (prefersReducedMotion()) {
    isAnimating.value = false;
    return;
  }

  if (animationTimer) {
    clearTimeout(animationTimer);
    animationTimer = null;
  }

  pulseKey.value += 1;
  isAnimating.value = true;

  animationTimer = setTimeout(() => {
    isAnimating.value = false;
    animationTimer = null;
  }, 440);
}

function cleanupViewTransitionState(rootEl, transition) {
  if (activeViewTransition === transition) {
    activeViewTransition = null;
  }
  rootEl?.classList.remove('theme-view-transitioning');
}

function handleToggle() {
  triggerLocalSwitchAnimation();

  const canUseViewTransition =
    typeof document !== 'undefined' &&
    typeof document.startViewTransition === 'function' &&
    !prefersReducedMotion();

  if (!canUseViewTransition) {
    toggleTheme();
    return;
  }

  if (activeViewTransition) {
    try {
      activeViewTransition.skipTransition?.();
    } catch {
      // Ignore already-finished transitions during rapid clicks
    }
    activeViewTransition = null;
  }

  const rootEl = document.documentElement;
  const rect = switchContainerRef.value?.getBoundingClientRect?.();
  const originX = rect ? rect.left + rect.width / 2 : window.innerWidth / 2;
  const originY = rect ? rect.top + rect.height / 2 : window.innerHeight / 2;
  const maxRadius = Math.hypot(
    Math.max(originX, window.innerWidth - originX),
    Math.max(originY, window.innerHeight - originY)
  );

  rootEl.style.setProperty('--theme-reveal-x', `${Math.round(originX)}px`);
  rootEl.style.setProperty('--theme-reveal-y', `${Math.round(originY)}px`);
  rootEl.style.setProperty('--theme-reveal-r', `${Math.ceil(maxRadius)}px`);
  rootEl.classList.add('theme-view-transitioning');

  try {
    const transition = document.startViewTransition(() => {
      toggleTheme();
    });
    activeViewTransition = transition;

    if (transition && typeof transition.finished?.then === 'function') {
      transition.finished
        .catch(() => {
          // Safe noop if skipped by subsequent rapid click
        })
        .finally(() => {
          cleanupViewTransitionState(rootEl, transition);
        });
    } else {
      cleanupViewTransitionState(rootEl, transition);
    }
  } catch {
    cleanupViewTransitionState(rootEl, activeViewTransition);
    toggleTheme();
  }
}

onBeforeUnmount(() => {
  if (animationTimer) {
    clearTimeout(animationTimer);
    animationTimer = null;
  }
  if (activeViewTransition) {
    try {
      activeViewTransition.skipTransition?.();
    } catch {
      // Ignore teardown cleanup errors
    }
    activeViewTransition = null;
  }
  if (typeof document !== 'undefined') {
    document.documentElement.classList.remove('theme-view-transitioning');
  }
});
</script>

<style scoped>
.theme-toggle-switch {
  -webkit-tap-highlight-color: transparent;
}

/* Comfortable touch hit zone on mobile without enlarging the compact pill visually */
.theme-toggle-switch::after {
  content: '';
  position: absolute;
  inset: -10px -4px;
  border-radius: 9999px;
}

.theme-toggle-switch:hover {
  filter: brightness(1.05);
}

.theme-track-night {
  background: linear-gradient(135deg, #0b0d12 0%, #141925 60%, #1d1810 100%);
}

.theme-track-day {
  background: linear-gradient(135deg, var(--color-bg-secondary, #f8fafc) 0%, #fff7ea 55%, #ffe6ba 100%);
}

.theme-sun-glow {
  background: radial-gradient(circle, rgba(255, 153, 0, 0.28) 0%, rgba(255, 153, 0, 0) 70%);
  transition: translate 420ms cubic-bezier(0.22, 1, 0.36, 1),
    scale 420ms cubic-bezier(0.22, 1, 0.36, 1),
    transform 420ms cubic-bezier(0.22, 1, 0.36, 1);
}

/* Crisp micro-stars in Night mode */
.theme-star {
  position: absolute;
  border-radius: 9999px;
  background-color: #ffd37a;
  box-shadow: 0 0 4px rgba(255, 196, 86, 0.7);
  transition: opacity 320ms cubic-bezier(0.22, 1, 0.36, 1),
    scale 380ms cubic-bezier(0.34, 1.56, 0.64, 1),
    transform 380ms cubic-bezier(0.34, 1.56, 0.64, 1);
}

.theme-star-1 {
  width: 3px;
  height: 3px;
  right: 12px;
  top: 4px;
  animation: theme-star-twinkle 3.4s ease-in-out infinite;
}

.theme-star-2 {
  width: 2px;
  height: 2px;
  right: 29px;
  bottom: 4px;
  transition-delay: 50ms;
  animation: theme-star-twinkle 4.1s ease-in-out 0.8s infinite;
}

.theme-star-3 {
  width: 2px;
  height: 2px;
  right: 36px;
  top: 6px;
  transition-delay: 90ms;
  animation: theme-star-twinkle 3.8s ease-in-out 1.4s infinite;
}

.theme-label-light,
.theme-label-dark {
  position: absolute;
  font-size: 8px;
  font-weight: 800;
  letter-spacing: 0.12em;
  line-height: 1;
  transition: opacity 280ms cubic-bezier(0.22, 1, 0.36, 1),
    translate 360ms cubic-bezier(0.22, 1, 0.36, 1),
    scale 360ms cubic-bezier(0.22, 1, 0.36, 1),
    transform 360ms cubic-bezier(0.22, 1, 0.36, 1);
}

.theme-label-light {
  left: 8px;
  color: var(--color-text-primary);
}

.theme-label-dark {
  right: 8px;
  color: var(--color-accent, #ff9900);
}

/* Outer knob track owns horizontal slide exclusively with elastic spring settle */
.knob-slider {
  transition: translate 420ms cubic-bezier(0.34, 1.56, 0.64, 1),
    transform 420ms cubic-bezier(0.34, 1.56, 0.64, 1);
}

/* Inner knob body owns tactile squish, hover scale, halo pulse, and border color */
.knob-body {
  transition: transform 240ms cubic-bezier(0.22, 1, 0.36, 1),
    border-color 300ms ease,
    box-shadow 300ms ease;
}

.theme-toggle-switch:hover .knob-body {
  transform: scale(1.06);
}

/* Squishes in place without conflicting with .knob-slider translate-x-[42px] */
.theme-toggle-switch:active .knob-body {
  transform: scale(0.88, 0.94);
  transition-duration: 70ms;
}

.knob-body.is-stretching {
  animation: knob-glide-stretch 420ms cubic-bezier(0.22, 1, 0.36, 1);
}

.knob-pulse-ring {
  border: 1.5px solid rgba(255, 153, 0, 0.7);
  animation: knob-halo-burst 420ms cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

.theme-icon {
  transition: opacity 280ms cubic-bezier(0.22, 1, 0.36, 1),
    rotate 420ms cubic-bezier(0.34, 1.56, 0.64, 1),
    scale 420ms cubic-bezier(0.34, 1.56, 0.64, 1),
    transform 420ms cubic-bezier(0.34, 1.56, 0.64, 1);
}

@keyframes knob-glide-stretch {
  0% {
    transform: scale(0.9, 0.95);
  }
  35% {
    transform: scaleX(1.2) scaleY(0.9);
  }
  75% {
    transform: scale(0.96, 1.03);
  }
  100% {
    transform: scale(1);
  }
}

@keyframes knob-halo-burst {
  0% {
    opacity: 0.85;
    transform: scale(0.9);
  }
  100% {
    opacity: 0;
    transform: scale(1.75);
  }
}

@keyframes theme-star-twinkle {
  0%,
  100% {
    opacity: 0.45;
    transform: scale(0.85);
  }
  50% {
    opacity: 1;
    transform: scale(1.15);
  }
}

@media (prefers-reduced-motion: reduce) {
  .theme-toggle-switch,
  .theme-track-night,
  .theme-track-day,
  .theme-sun-glow,
  .theme-star,
  .theme-label-light,
  .theme-label-dark,
  .knob-slider,
  .knob-body,
  .theme-icon {
    transition-duration: 0ms !important;
    transition-delay: 0ms !important;
    animation: none !important;
  }

  .theme-toggle-switch:hover .knob-body,
  .theme-toggle-switch:active .knob-body {
    transform: none !important;
  }
}
</style>
