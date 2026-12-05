<template>
  <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4" aria-label="Feature Flag Metrics">
    <!-- Card 1: Total Runtime Flags -->
    <div class="relative overflow-hidden rounded-2xl border border-theme-border bg-theme-surface p-5 shadow-lg group hover:border-admin/40 transition-all duration-300">
      <div class="absolute -right-12 -top-12 h-32 w-32 rounded-full bg-admin/5 blur-2xl group-hover:bg-admin/10 transition-all"></div>
      <div class="flex items-center justify-between relative z-10">
        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-theme-muted">Total Flags</span>
        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-admin/15 text-admin-dark dark:text-admin-light border border-admin/30">
          <FlagIcon class="h-4 w-4" />
        </span>
      </div>
      <div class="mt-3 flex items-baseline gap-2 relative z-10">
        <span class="font-display text-3xl font-bold text-theme-text tracking-tight">{{ stats.totalCount }}</span>
        <span class="text-xs text-theme-muted">registered</span>
      </div>
      <div class="mt-3 flex items-center justify-between text-[11px] text-theme-muted relative z-10 pt-2 border-t border-theme-border">
        <span>Active deployment</span>
        <span class="font-medium text-admin-dark dark:text-admin-light font-mono">{{ stats.activeRate }}% enabled</span>
      </div>
    </div>

    <!-- Card 2: Active in Production -->
    <div 
      class="relative overflow-hidden rounded-2xl border p-5 shadow-lg group transition-all duration-300"
      :class="stats.activeCount > 0 
        ? 'border-emerald-500/30 bg-theme-surface hover:border-emerald-400'
        : 'border-theme-border bg-theme-surface hover:border-theme-border'"
    >
      <div 
        class="absolute -right-12 -top-12 h-32 w-32 rounded-full blur-2xl transition-all"
        :class="stats.activeCount > 0 ? 'bg-emerald-500/15 group-hover:bg-emerald-500/25' : 'bg-theme-surface-subtle'"
      ></div>
      <div class="flex items-center justify-between relative z-10">
        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-theme-muted">Active Flags</span>
        <span 
          class="flex h-7 w-7 items-center justify-center rounded-lg border"
          :class="stats.activeCount > 0 
            ? 'bg-emerald-500/20 text-emerald-700 dark:text-emerald-400 border-emerald-500/40'
            : 'bg-theme-surface-subtle text-theme-muted border-theme-border'"
        >
          <CheckCircleIcon class="h-4 w-4" />
        </span>
      </div>
      <div class="mt-3 flex items-baseline gap-2 relative z-10">
        <span 
          class="font-display text-3xl font-bold tracking-tight"
          :class="stats.activeCount > 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-theme-muted'"
        >
          {{ stats.activeCount }}
        </span>
        <span class="text-xs text-emerald-700/70 dark:text-emerald-400/70 font-medium">live rollout</span>
      </div>
      <div class="mt-3 flex items-center gap-2 text-[11px] text-theme-muted relative z-10 pt-2 border-t border-theme-border">
        <span class="h-1.5 w-1.5 rounded-full" :class="stats.activeCount > 0 ? 'bg-emerald-400 animate-pulse' : 'bg-theme-surface-subtle'"></span>
        <span>Enforcing client behavior</span>
      </div>
    </div>

    <!-- Card 3: Inactive / Gated -->
    <div 
      class="relative overflow-hidden rounded-2xl border p-5 shadow-lg group transition-all duration-300"
      :class="stats.inactiveCount > 0 
        ? 'border-amber-500/30 bg-theme-surface hover:border-amber-400'
        : 'border-theme-border bg-theme-surface hover:border-theme-border'"
    >
      <div 
        class="absolute -right-12 -top-12 h-32 w-32 rounded-full blur-2xl transition-all"
        :class="stats.inactiveCount > 0 ? 'bg-amber-500/15 group-hover:bg-amber-500/25' : 'bg-theme-surface-subtle'"
      ></div>
      <div class="flex items-center justify-between relative z-10">
        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-theme-muted">Inactive Flags</span>
        <span 
          class="flex h-7 w-7 items-center justify-center rounded-lg border"
          :class="stats.inactiveCount > 0 
            ? 'bg-amber-500/20 text-amber-700 dark:text-amber-400 border-amber-500/40'
            : 'bg-theme-surface-subtle text-theme-muted border-theme-border'"
        >
          <PauseCircleIcon class="h-4 w-4" />
        </span>
      </div>
      <div class="mt-3 flex items-baseline gap-2 relative z-10">
        <span 
          class="font-display text-3xl font-bold tracking-tight"
          :class="stats.inactiveCount > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-theme-muted'"
        >
          {{ stats.inactiveCount }}
        </span>
        <span class="text-xs text-theme-muted">dormant / staging</span>
      </div>
      <div class="mt-3 flex items-center gap-2 text-[11px] text-theme-muted relative z-10 pt-2 border-t border-theme-border">
        <span class="h-1.5 w-1.5 rounded-full" :class="stats.inactiveCount > 0 ? 'bg-amber-400' : 'bg-theme-surface-subtle'"></span>
        <span>Disabled from client traffic</span>
      </div>
    </div>

  </section>
</template>

<script setup>
import { 
  FlagIcon, 
  CheckCircleIcon, 
  PauseCircleIcon
} from '@heroicons/vue/24/outline';

defineProps({
  stats: {
    type: Object,
    required: true,
    default: () => ({
      totalCount: 0,
      activeCount: 0,
      inactiveCount: 0,
      activeRate: 0,
    })
  }
});
</script>
