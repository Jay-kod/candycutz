<template>
  <div class="relative rounded-2xl p-6 sm:p-8 mb-8 bg-theme-surface border border-theme-border overflow-hidden group shadow-2xl">
    <div class="absolute -top-24 -right-24 w-72 h-72 bg-admin/10 rounded-full blur-[90px] pointer-events-none group-hover:bg-admin/15 transition-all duration-700"></div>
    <div class="absolute -bottom-24 -left-24 w-72 h-72 bg-amber-500/5 rounded-full blur-[90px] pointer-events-none"></div>

    <span class="absolute top-1.5 left-1.5 w-1.5 h-1.5 border-t border-l border-admin/30 group-hover:border-admin transition-colors"></span>
    <span class="absolute top-1.5 right-1.5 w-1.5 h-1.5 border-t border-r border-admin/30 group-hover:border-admin transition-colors"></span>
    <span class="absolute bottom-1.5 left-1.5 w-1.5 h-1.5 border-b border-l border-admin/30 group-hover:border-admin transition-colors"></span>
    <span class="absolute bottom-1.5 right-1.5 w-1.5 h-1.5 border-b border-r border-admin/30 group-hover:border-admin transition-colors"></span>

    <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
      <div>
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-admin/10 border border-admin/20 mb-3">
          <span class="h-2 w-2 rounded-full bg-admin animate-pulse"></span>
          <span class="text-[10px] font-bold text-admin tracking-widest uppercase">Front Desk Express · Daily Reset Counter</span>
        </div>
        <h1 class="text-3xl sm:text-4xl lg:text-5xl font-display font-bold text-theme-text tracking-tight">
          Walk-In <span class="text-transparent bg-clip-text bg-gradient-to-r from-admin via-amber-400 to-amber-200 font-serif italic">Check-In</span>
        </h1>
        <p class="text-theme-text-muted text-xs sm:text-sm mt-1 max-w-lg">
          Check in walk-in clients in two taps with automatic <span class="font-mono text-admin">CUS/WALK-IN</span> labels, or capture optional client details.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-3 shrink-0 self-start lg:self-auto">
        <div class="px-4 py-2.5 rounded-xl bg-admin/10 border border-admin/30 text-right">
          <div class="text-[10px] font-mono uppercase tracking-wider text-theme-text-muted">Next Counter Today</div>
          <div class="text-lg font-mono font-black text-admin leading-tight">{{ dailyCounter?.formatted_counter || '#001' }}</div>
          <div class="text-[10px] text-theme-text-muted">Resets daily · {{ dailyCounter?.today_count ?? 0 }} logged</div>
        </div>

        <div class="px-4 py-2.5 rounded-xl bg-theme-bg border border-theme-border text-right">
          <div class="text-sm font-mono font-bold text-theme-text tracking-wider">{{ liveTime }}</div>
          <div class="text-[10px] font-mono text-emerald-500 font-semibold">
            ₦{{ Number(dailyCounter?.today_paid_revenue || 0).toLocaleString() }} paid · {{ dailyCounter?.today_unpaid_count ?? 0 }} unpaid
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue';

defineProps({
  dailyCounter: { type: Object, default: null },
});

const liveTime = ref('');
let timer = null;

const updateClock = () => {
  liveTime.value = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
};

onMounted(() => {
  updateClock();
  timer = setInterval(updateClock, 1000);
});

onUnmounted(() => {
  if (timer) clearInterval(timer);
});
</script>
