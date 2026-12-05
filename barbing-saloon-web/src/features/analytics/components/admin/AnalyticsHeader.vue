<template>
  <header class="relative overflow-hidden rounded-2xl border border-theme-border bg-theme-surface p-5 sm:p-7 backdrop-blur-xl shadow-2xl">
    <!-- Ambient Glow Accent -->
    <div class="pointer-events-none absolute -top-24 right-1/4 h-56 w-96 rounded-full bg-gradient-to-r from-[#FF6700]/15 via-amber-500/10 to-transparent blur-3xl"></div>

    <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
      <!-- Title & Live Meta -->
      <div class="space-y-2">
        <div class="flex flex-wrap items-center gap-2.5">
          <span class="inline-flex items-center gap-1.5 rounded-full border border-admin/30 bg-admin/10 px-3 py-0.5 text-[11px] font-bold uppercase tracking-widest text-admin-dark dark:text-admin-light">
            <span class="h-1.5 w-1.5 rounded-full bg-[#FF6700] animate-ping"></span>
            Live Intelligence
          </span>
          <span class="inline-flex items-center gap-1 rounded-full border border-theme-border bg-theme-surface-subtle px-2.5 py-0.5 text-[11px] font-medium text-theme-muted">
            <ClockIcon class="h-3 w-3 text-theme-muted" />
            {{ currentTime }}
          </span>
          <span v-if="lastRefreshed" class="text-[11px] text-theme-muted">
            Updated {{ lastRefreshed }}
          </span>
        </div>

        <div>
          <h1 class="font-display text-2xl font-bold tracking-tight text-theme-text sm:text-3xl">
            Platform <span class="text-admin-dark dark:text-admin-light">Analytics</span>
          </h1>
          <p class="mt-1 text-xs sm:text-sm text-theme-muted max-w-xl">
            Real-time business performance, revenue trends, service popularity, and client retention across CandyCutz.
          </p>
        </div>
      </div>

      <!-- Actions & Time Range Filters -->
      <div class="flex flex-wrap items-center gap-3">
        <!-- Range Selector Pills -->
        <div class="flex items-center rounded-xl border border-theme-border bg-theme-surface-subtle p-1 backdrop-blur-md">
          <button
            v-for="r in ranges"
            :key="r.value"
            type="button"
            @click="$emit('update:range', r.value)"
            :class="[
              'rounded-lg px-3 py-1.5 text-xs font-semibold transition-all duration-200',
              currentRange === r.value
                ? 'bg-gradient-to-r from-[#FF6700] to-amber-500 text-white shadow-lg shadow-[#FF6700]/25'
                : 'text-theme-muted hover:text-theme-text hover:bg-theme-surface-hover'
            ]"
          >
            {{ r.label }}
          </button>
        </div>

        <!-- Manual Refresh Button -->
        <button
          type="button"
          @click="$emit('refresh')"
          :disabled="refreshing"
          class="inline-flex items-center gap-2 rounded-xl border border-theme-border bg-theme-surface-subtle px-3.5 py-2 text-xs font-semibold text-theme-text transition-colors hover:border-admin/30 hover:bg-theme-surface-hover disabled:opacity-50"
          title="Refresh metrics immediately"
        >
          <ArrowPathIcon
            class="h-4 w-4"
            :class="{ 'animate-spin text-admin-dark dark:text-admin-light': refreshing }"
          />
          <span class="hidden sm:inline">{{ refreshing ? 'Updating...' : 'Refresh' }}</span>
        </button>

        <!-- PDF Reports Direct Link -->
        <router-link
          to="/admin/reports"
          class="inline-flex items-center gap-2 rounded-xl border border-theme-border bg-theme-surface-subtle px-3.5 py-2 text-xs font-semibold text-theme-text transition-all hover:border-admin/40 hover:bg-theme-surface-hover hover:text-admin-dark dark:hover:text-admin-light"
        >
          <DocumentChartBarIcon class="h-4 w-4" />
          <span>Executive Reports</span>
        </router-link>
      </div>
    </div>
  </header>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { 
  ClockIcon, 
  ArrowPathIcon, 
  DocumentChartBarIcon 
} from '@heroicons/vue/24/outline';

defineProps({
  currentRange: {
    type: String,
    required: true
  },
  ranges: {
    type: Array,
    required: true
  },
  refreshing: {
    type: Boolean,
    default: false
  },
  lastRefreshed: {
    type: String,
    default: null
  }
});

defineEmits(['update:range', 'refresh']);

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

