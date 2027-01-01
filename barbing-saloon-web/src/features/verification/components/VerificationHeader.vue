<template>
  <header class="relative overflow-hidden rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-5 sm:p-7 shadow-sm dark:border-white/[0.08] dark:bg-[#12161C]/90 dark:backdrop-blur-xl dark:shadow-2xl">
    <!-- Ambient Glow Accent -->
    <div class="pointer-events-none absolute -top-24 right-1/4 h-56 w-96 rounded-full bg-gradient-to-r from-[#FF6700]/10 via-emerald-500/8 to-transparent dark:from-[#FF6700]/15 dark:via-emerald-500/10 blur-3xl"></div>

    <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
      <!-- Title & Live Meta -->
      <div class="space-y-2 min-w-0">
        <div class="flex flex-wrap items-center gap-2.5">
          <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/30 bg-emerald-50 px-3 py-0.5 text-[11px] font-bold uppercase tracking-widest text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 dark:bg-emerald-400"></span>
            Security Gateway
          </span>
          <span class="inline-flex items-center gap-1 rounded-full border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] px-2.5 py-0.5 text-[11px] font-medium text-[var(--color-text-secondary)] dark:border-white/[0.08] dark:bg-white/[0.03] dark:text-white/60">
            <ClockIcon class="h-3 w-3 text-[var(--color-text-muted)] dark:text-white/40" />
            {{ currentTime }}
          </span>
          <span v-if="lastRefreshed" class="text-[11px] text-[var(--color-text-muted)] dark:text-white/45">
            Updated {{ lastRefreshed }}
          </span>
        </div>

        <div>
          <h1 class="font-display text-2xl font-bold tracking-tight text-[var(--color-text-primary)] dark:text-white sm:text-3xl">
            Code <span class="bg-gradient-to-r from-[#E67600] via-amber-600 to-emerald-600 dark:from-[#FF6700] dark:via-amber-400 dark:to-emerald-400 bg-clip-text text-transparent">Verification</span>
          </h1>
          <p class="mt-1 text-xs sm:text-sm text-[var(--color-text-secondary)] dark:text-white/55 max-w-xl" style="text-align: left; hyphens: none;">
            Authenticate, inspect, and manually verify appointment codes to guarantee smooth check-in execution.
          </p>
        </div>
      </div>

      <!-- Quick Verify Input -->
      <div class="w-full lg:w-96">
        <div class="relative flex items-center rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-primary)] p-1.5 shadow-inner transition-colors focus-within:border-emerald-500/60 dark:border-white/[0.08] dark:bg-[#0B0F13]/80 dark:backdrop-blur-md dark:focus-within:border-emerald-500/40">
          <QrCodeIcon class="ml-3 h-5 w-5 text-[var(--color-text-muted)] dark:text-white/40 shrink-0" />
          <input
            :value="quickCode"
            @input="$emit('update:quickCode', $event.target.value)"
            @keydown.enter="$emit('quick-verify')"
            type="text"
            placeholder="Paste code to quick-verify..."
            class="w-full bg-transparent px-3 py-1.5 font-mono text-xs sm:text-sm text-[var(--color-text-primary)] placeholder:text-[var(--color-text-muted)] dark:text-white dark:placeholder:text-white/30 outline-none"
          />
          <button
            type="button"
            @click="$emit('quick-verify')"
            class="shrink-0 rounded-lg bg-emerald-600 px-3.5 py-1.5 text-xs font-bold text-white border border-emerald-600 transition-all hover:bg-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400 dark:border-emerald-500/30 dark:hover:bg-emerald-500/30 hover:scale-105 active:scale-95"
          >
            Verify
          </button>
        </div>
      </div>
    </div>
  </header>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { 
  ClockIcon, 
  QrCodeIcon 
} from '@heroicons/vue/24/outline';

defineProps({
  quickCode: {
    type: String,
    default: ''
  },
  lastRefreshed: {
    type: String,
    default: null
  }
});

defineEmits(['update:quickCode', 'quick-verify']);

const currentTime = ref('');

const updateClock = () => {
  const now = new Date();
  currentTime.value = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
};

let clockInterval = null;

onMounted(() => {
  updateClock();
  clockInterval = setInterval(updateClock, 1000);
});

onUnmounted(() => {
  if (clockInterval) {
    clearInterval(clockInterval);
  }
});
</script>

