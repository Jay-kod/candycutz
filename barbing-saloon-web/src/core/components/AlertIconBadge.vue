<template>
  <div
    class="relative inline-flex shrink-0 items-center justify-center select-none"
    :class="wrapperClasses"
    aria-hidden="true"
  >
    <!-- ===================== LOADING / IN-PROGRESS ===================== -->
    <template v-if="type === 'loading'">
      <div
        class="relative flex items-center justify-center rounded-full cc-alert-float"
        :class="[
          isLarge ? 'h-16 w-16' : 'h-10 w-10',
          loadingSurfaceClass,
        ]"
      >
        <!-- Publish / Email: crisp paper plane -->
        <svg
          v-if="category === 'publish' || category === 'email'"
          viewBox="0 0 24 24"
          fill="currentColor"
          :class="[isLarge ? 'h-9 w-9' : 'h-5 w-5', 'text-sky-500 dark:text-sky-400 -rotate-6']"
        >
          <path
            d="M3.478 2.405a.75.75 0 00-.926.94l2.432 7.905H13.5a.75.75 0 010 1.5H4.984l-2.432 7.905a.75.75 0 00.926.94 60.519 60.519 0 0018.445-8.986.75.75 0 000-1.218A60.517 60.517 0 003.478 2.405z"
          />
        </svg>

        <!-- Booking: CandyCutz scissors -->
        <svg
          v-else-if="category === 'booking'"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
          :class="[isLarge ? 'h-8 w-8' : 'h-5 w-5', 'text-amber-500 dark:text-amber-400']"
        >
          <circle cx="6" cy="6" r="3" />
          <circle cx="6" cy="18" r="3" />
          <path d="M20 4L8.12 15.88" />
          <path d="M14.47 14.48L20 20" />
          <path d="M8.12 8.12L12 12" />
        </svg>

        <!-- Payment: credit card -->
        <svg
          v-else-if="category === 'payment'"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
          :class="[isLarge ? 'h-8 w-8' : 'h-5 w-5', 'text-emerald-600 dark:text-emerald-400']"
        >
          <rect x="2.5" y="5" width="19" height="14" rx="2.5" />
          <path d="M2.5 10h19" />
          <path d="M6.5 15h4" />
        </svg>

        <!-- Upload: cloud upload -->
        <svg
          v-else-if="category === 'upload'"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
          :class="[isLarge ? 'h-8 w-8' : 'h-5 w-5', 'text-sky-600 dark:text-sky-400']"
        >
          <path d="M12 16V7" />
          <path d="M8.5 10.5L12 7l3.5 3.5" />
          <path d="M20 16.5a4.5 4.5 0 00-1.4-8.77A6 6 0 007 8.5a4 4 0 00-.5 7.97" />
        </svg>

        <!-- Backup / Server -->
        <svg
          v-else-if="category === 'backup'"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
          :class="[isLarge ? 'h-8 w-8' : 'h-5 w-5', 'text-indigo-600 dark:text-indigo-400']"
        >
          <ellipse cx="12" cy="5.5" rx="7.5" ry="3" />
          <path d="M4.5 5.5v6.5c0 1.66 3.36 3 7.5 3s7.5-1.34 7.5-3V5.5" />
          <path d="M4.5 12v6.5c0 1.66 3.36 3 7.5 3s7.5-1.34 7.5-3V12" />
        </svg>

        <!-- Profile / Auth / General -->
        <svg
          v-else
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
          :class="[isLarge ? 'h-8 w-8' : 'h-5 w-5', 'text-sky-500 dark:text-sky-400']"
        >
          <path d="M12 3v3m0 12v3M4.93 4.93l2.12 2.12m9.9 9.9l2.12 2.12M3 12h3m12 0h3M4.93 19.07l2.12-2.12m9.9-9.9l2.12-2.12" />
        </svg>
      </div>
    </template>

    <!-- ===================== SUCCESS ===================== -->
    <template v-else-if="type === 'success'">
      <div
        class="relative flex items-center justify-center rounded-full bg-[#34C759] dark:bg-[#22C55E] text-white shadow-[0_10px_24px_-6px_rgba(34,197,94,0.55)] cc-alert-pop"
        :class="isLarge ? 'h-14 w-14' : 'h-9 w-9'"
      >
        <svg
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="3"
          stroke-linecap="round"
          stroke-linejoin="round"
          :class="isLarge ? 'h-7 w-7' : 'h-5 w-5'"
        >
          <path d="M5 13l4.5 4.5L19 7.5" class="cc-alert-check-draw" />
        </svg>

        <!-- Subtle CandyCutz domain corner chip on large mobile cards for non-generic actions -->
        <span
          v-if="isLarge && showDomainChip"
          class="absolute -bottom-1 -right-1 flex h-6 w-6 items-center justify-center rounded-full border-2 border-white dark:border-[#14151B] bg-neutral-900 dark:bg-white text-white dark:text-neutral-950 shadow-sm"
        >
          <svg v-if="category === 'booking'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-3.5 w-3.5">
            <circle cx="6" cy="6" r="2.5" /><circle cx="6" cy="18" r="2.5" /><path d="M19 5L8 16M14 14l5 5" />
          </svg>
          <svg v-else-if="category === 'payment'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-3.5 w-3.5">
            <rect x="3" y="6" width="18" height="12" rx="2" /><path d="M3 10.5h18" />
          </svg>
          <svg v-else-if="category === 'publish'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-3.5 w-3.5">
            <circle cx="12" cy="12" r="9" /><path d="M3 12h18M12 3a13 13 0 010 18M12 3a13 13 0 000 18" />
          </svg>
          <svg v-else-if="category === 'email'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-3.5 w-3.5">
            <rect x="3" y="5" width="18" height="14" rx="2" /><path d="M3 7l9 6 9-6" />
          </svg>
          <svg v-else-if="category === 'profile'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-3.5 w-3.5">
            <circle cx="12" cy="8.5" r="3.5" /><path d="M5 19a7 7 0 0114 0" />
          </svg>
          <svg v-else-if="category === 'upload'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-3.5 w-3.5">
            <path d="M12 16V7M8.5 10.5L12 7l3.5 3.5M5 19h14" />
          </svg>
          <svg v-else-if="category === 'location'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-3.5 w-3.5">
            <path d="M12 21s6-5.5 6-10.5a6 6 0 10-12 0C6 15.5 12 21 12 21z" /><circle cx="12" cy="10.5" r="2" />
          </svg>
          <svg v-else-if="category === 'backup'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-3.5 w-3.5">
            <ellipse cx="12" cy="6" rx="7" ry="2.5" /><path d="M5 6v6c0 1.4 3.1 2.5 7 2.5s7-1.1 7-2.5V6" />
          </svg>
          <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-3.5 w-3.5">
            <path d="M12 3l7 4v5c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V7l7-4z" />
          </svg>
        </span>
      </div>
    </template>

    <!-- ===================== PROBLEM / WARNING TRIANGLE ===================== -->
    <template v-else-if="tone === 'problem' || type === 'warning'">
      <div class="relative flex items-center justify-center cc-alert-pop" :class="isLarge ? 'h-14 w-14' : 'h-9 w-9'">
        <svg
          viewBox="0 0 56 50"
          fill="none"
          :class="isLarge ? 'h-14 w-14 drop-shadow-[0_8px_18px_rgba(245,158,11,0.32)]' : 'h-9 w-9'"
        >
          <path
            d="M24.25 4.4C25.92 1.52 30.08 1.52 31.75 4.4L53.12 41.3C54.78 44.17 52.71 47.75 49.38 47.75H6.62C3.29 47.75 1.22 44.17 2.88 41.3L24.25 4.4Z"
            class="fill-[#FACC15] dark:fill-[#F59E0B]"
          />
          <rect x="25.6" y="16.5" width="4.8" height="14.8" rx="2.4" class="fill-[#92400E] dark:fill-[#1C1917]" />
          <circle cx="28" cy="37.4" r="2.75" class="fill-[#92400E] dark:fill-[#1C1917]" />
        </svg>

        <span
          v-if="isLarge && showDomainChip"
          class="absolute -bottom-1 -right-1 flex h-6 w-6 items-center justify-center rounded-full border-2 border-white dark:border-[#14151B] bg-neutral-900 dark:bg-white text-white dark:text-neutral-950 shadow-sm"
        >
          <svg v-if="category === 'booking'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-3.5 w-3.5">
            <circle cx="6" cy="6" r="2.5" /><circle cx="6" cy="18" r="2.5" /><path d="M19 5L8 16M14 14l5 5" />
          </svg>
          <svg v-else-if="category === 'payment'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-3.5 w-3.5">
            <rect x="3" y="6" width="18" height="12" rx="2" /><path d="M3 10.5h18" />
          </svg>
          <svg v-else-if="category === 'email'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-3.5 w-3.5">
            <rect x="3" y="5" width="18" height="14" rx="2" /><path d="M3 7l9 6 9-6" />
          </svg>
          <svg v-else-if="category === 'upload'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-3.5 w-3.5">
            <path d="M12 16V7M8.5 10.5L12 7l3.5 3.5M5 19h14" />
          </svg>
          <svg v-else-if="category === 'location'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-3.5 w-3.5">
            <path d="M12 21s6-5.5 6-10.5a6 6 0 10-12 0C6 15.5 12 21 12 21z" /><circle cx="12" cy="10.5" r="2" />
          </svg>
          <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-3.5 w-3.5">
            <path d="M12 3l7 4v5c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V7l7-4z" />
          </svg>
        </span>
      </div>
    </template>

    <!-- ===================== DANGER / DESTRUCTIVE / AUTH BLOCKED ===================== -->
    <template v-else-if="tone === 'danger' || type === 'error'">
      <div
        class="relative flex items-center justify-center rounded-full bg-[#EF4444] dark:bg-[#F43F5E] text-white shadow-[0_10px_24px_-6px_rgba(239,68,68,0.52)] cc-alert-pop"
        :class="isLarge ? 'h-14 w-14' : 'h-9 w-9'"
      >
        <!-- Trash for destructive -->
        <svg
          v-if="category === 'destructive'"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
          :class="isLarge ? 'h-7 w-7' : 'h-5 w-5'"
        >
          <path d="M3 6h18" />
          <path d="M8 6V4a1 1 0 011-1h6a1 1 0 011 1v2" />
          <path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6" />
          <path d="M10 11v6M14 11v6" />
        </svg>

        <!-- Lock / Shield for auth -->
        <svg
          v-else-if="category === 'auth'"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
          :class="isLarge ? 'h-7 w-7' : 'h-5 w-5'"
        >
          <rect x="5" y="11" width="14" height="10" rx="2" />
          <path d="M8 11V7a4 4 0 018 0v4" />
        </svg>

        <!-- Card for payment failure -->
        <svg
          v-else-if="category === 'payment'"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
          :class="isLarge ? 'h-7 w-7' : 'h-5 w-5'"
        >
          <rect x="2.5" y="5" width="19" height="14" rx="2.5" />
          <path d="M2.5 10h19" />
          <path d="M15 15l3 3m0-3l-3 3" />
        </svg>

        <!-- Scissors for booking failure -->
        <svg
          v-else-if="category === 'booking'"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
          :class="isLarge ? 'h-7 w-7' : 'h-5 w-5'"
        >
          <circle cx="6" cy="6" r="3" />
          <circle cx="6" cy="18" r="3" />
          <path d="M20 4L8.12 15.88" />
          <path d="M14.47 14.48L20 20" />
          <path d="M8.12 8.12L12 12" />
        </svg>

        <!-- Generic X circle -->
        <svg
          v-else
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2.2"
          stroke-linecap="round"
          stroke-linejoin="round"
          :class="isLarge ? 'h-7 w-7' : 'h-5 w-5'"
        >
          <path d="M12 8v4m0 4h.01" />
          <circle cx="12" cy="12" r="9" />
        </svg>
      </div>
    </template>

    <!-- ===================== SIGN OUT / CONFIRM PRIMARY / INFO ===================== -->
    <template v-else>
      <div
        class="relative flex items-center justify-center rounded-full text-white cc-alert-pop"
        :class="[
          isLarge ? 'h-14 w-14' : 'h-9 w-9',
          infoSurfaceClass,
        ]"
      >
        <!-- Sign Out Door -->
        <svg
          v-if="category === 'signout'"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
          :class="isLarge ? 'h-7 w-7' : 'h-5 w-5'"
        >
          <path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4" />
          <path d="M10 17l5-5-5-5" />
          <path d="M15 12H3" />
        </svg>

        <!-- Booking Scissors -->
        <svg
          v-else-if="category === 'booking'"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
          :class="isLarge ? 'h-7 w-7' : 'h-5 w-5'"
        >
          <circle cx="6" cy="6" r="3" />
          <circle cx="6" cy="18" r="3" />
          <path d="M20 4L8.12 15.88" />
          <path d="M14.47 14.48L20 20" />
          <path d="M8.12 8.12L12 12" />
        </svg>

        <!-- Payment -->
        <svg
          v-else-if="category === 'payment'"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
          :class="isLarge ? 'h-7 w-7' : 'h-5 w-5'"
        >
          <rect x="2.5" y="5" width="19" height="14" rx="2.5" />
          <path d="M2.5 10h19" />
          <path d="M6.5 15h4" />
        </svg>

        <!-- Email -->
        <svg
          v-else-if="category === 'email'"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
          :class="isLarge ? 'h-7 w-7' : 'h-5 w-5'"
        >
          <rect x="3" y="5" width="18" height="14" rx="2.5" />
          <path d="M3 7.5l9 6 9-6" />
        </svg>

        <!-- Location -->
        <svg
          v-else-if="category === 'location'"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
          :class="isLarge ? 'h-7 w-7' : 'h-5 w-5'"
        >
          <path d="M12 21s6-5.5 6-10.5a6 6 0 10-12 0C6 15.5 12 21 12 21z" />
          <circle cx="12" cy="10.5" r="2.2" />
        </svg>

        <!-- Info circle -->
        <svg
          v-else
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2.1"
          stroke-linecap="round"
          stroke-linejoin="round"
          :class="isLarge ? 'h-7 w-7' : 'h-5 w-5'"
        >
          <circle cx="12" cy="12" r="9" />
          <path d="M12 16v-4m0-4h.01" />
        </svg>
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  type: {
    type: String,
    default: 'info', // 'loading' | 'success' | 'error' | 'warning' | 'info' | 'primary'
  },
  tone: {
    type: String,
    default: 'info', // 'loading' | 'success' | 'problem' | 'danger' | 'warning' | 'info' | 'primary'
  },
  category: {
    type: String,
    default: 'general',
  },
  size: {
    type: String,
    default: 'lg', // 'lg' | 'sm'
  },
});

const isLarge = computed(() => props.size !== 'sm');

const wrapperClasses = computed(() => (isLarge.value ? 'h-16 w-16' : 'h-10 w-10'));

const showDomainChip = computed(() => {
  return !['general', 'network', 'destructive', 'signout'].includes(props.category);
});

const loadingSurfaceClass = computed(() => {
  if (props.category === 'booking') {
    return 'bg-amber-500/10 dark:bg-amber-400/15';
  }
  if (props.category === 'payment') {
    return 'bg-emerald-500/10 dark:bg-emerald-400/15';
  }
  if (props.category === 'backup') {
    return 'bg-indigo-500/10 dark:bg-indigo-400/15';
  }
  return 'bg-sky-500/10 dark:bg-sky-400/15';
});

const infoSurfaceClass = computed(() => {
  if (props.category === 'signout') {
    return 'bg-[#F59E0B] dark:bg-[#F59E0B] shadow-[0_10px_24px_-6px_rgba(245,158,11,0.5)]';
  }
  if (props.tone === 'primary' || props.category === 'booking') {
    return 'bg-[#FF8800] dark:bg-[#F59E0B] shadow-[0_10px_24px_-6px_rgba(255,136,0,0.48)]';
  }
  return 'bg-[#0EA5E9] dark:bg-[#38BDF8] shadow-[0_10px_24px_-6px_rgba(14,165,233,0.48)]';
});
</script>

<style scoped>
@keyframes cc-alert-float {
  0%,
  100% {
    transform: translateY(0px);
  }
  50% {
    transform: translateY(-4px);
  }
}

@keyframes cc-alert-pop {
  0% {
    transform: scale(0.84);
    opacity: 0;
  }
  65% {
    transform: scale(1.05);
    opacity: 1;
  }
  100% {
    transform: scale(1);
    opacity: 1;
  }
}

@keyframes cc-alert-check-draw {
  0% {
    stroke-dashoffset: 32;
  }
  100% {
    stroke-dashoffset: 0;
  }
}

.cc-alert-float {
  animation: cc-alert-float 2.2s ease-in-out infinite;
}

.cc-alert-pop {
  animation: cc-alert-pop 0.34s cubic-bezier(0.16, 1, 0.3, 1) both;
}

.cc-alert-check-draw {
  stroke-dasharray: 32;
  stroke-dashoffset: 0;
  animation: cc-alert-check-draw 0.38s ease-out both;
}

@media (prefers-reduced-motion: reduce) {
  .cc-alert-float,
  .cc-alert-pop,
  .cc-alert-check-draw {
    animation: none !important;
  }
}
</style>
