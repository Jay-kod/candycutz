<template>
  <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" aria-label="Staff Schedule Metrics">
    <!-- Card 1: Total Scheduled Barbers -->
    <div class="relative overflow-hidden rounded-2xl border border-theme-border bg-theme-surface p-5 shadow-lg group hover:border-admin/40 transition-all duration-300">
      <div class="absolute -right-12 -top-12 h-32 w-32 rounded-full bg-admin/5 blur-2xl group-hover:bg-admin/10 transition-all"></div>
      <div class="flex items-center justify-between relative z-10">
        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-theme-muted">Scheduled Staff</span>
        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-admin/15 text-admin-dark dark:text-admin-light border border-admin/30">
          <UsersIcon class="h-4 w-4" />
        </span>
      </div>
      <div class="mt-3 flex items-baseline gap-2 relative z-10">
        <span class="font-display text-3xl font-bold text-theme-text tracking-tight">{{ stats.totalBarbers }}</span>
        <span class="text-xs text-theme-muted">barbers</span>
      </div>
      <div class="mt-3 flex items-center justify-between text-[11px] text-theme-muted relative z-10 pt-2 border-t border-theme-border">
        <span>Today's availability</span>
        <span class="font-medium text-admin-dark dark:text-admin-light font-mono">{{ stats.coverageRate }}% on duty</span>
      </div>
    </div>

    <!-- Card 2: Today's Active Coverage -->
    <div 
      class="relative overflow-hidden rounded-2xl border p-5 shadow-lg group transition-all duration-300"
      :class="stats.workingTodayCount > 0 
        ? 'border-emerald-500/30 bg-theme-surface hover:border-emerald-400'
        : 'border-theme-border bg-theme-surface hover:border-theme-border'"
    >
      <div 
        class="absolute -right-12 -top-12 h-32 w-32 rounded-full blur-2xl transition-all"
        :class="stats.workingTodayCount > 0 ? 'bg-emerald-500/15 group-hover:bg-emerald-500/25' : 'bg-theme-surface-subtle'"
      ></div>
      <div class="flex items-center justify-between relative z-10">
        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-theme-muted">Open Today</span>
        <span 
          class="flex h-7 w-7 items-center justify-center rounded-lg border"
          :class="stats.workingTodayCount > 0 
            ? 'bg-emerald-500/20 text-emerald-700 dark:text-emerald-400 border-emerald-500/40'
            : 'bg-theme-surface-subtle text-theme-muted border-theme-border'"
        >
          <CalendarDaysIcon class="h-4 w-4" />
        </span>
      </div>
      <div class="mt-3 flex items-baseline gap-2 relative z-10">
        <span 
          class="font-display text-3xl font-bold tracking-tight"
          :class="stats.workingTodayCount > 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-theme-muted'"
        >
          {{ stats.workingTodayCount }}
        </span>
        <span class="text-xs text-emerald-700/70 dark:text-emerald-400/70 font-medium">on {{ stats.todayName }}</span>
      </div>
      <div class="mt-3 flex items-center gap-2 text-[11px] text-theme-muted relative z-10 pt-2 border-t border-theme-border">
        <span class="h-1.5 w-1.5 rounded-full" :class="stats.workingTodayCount > 0 ? 'bg-emerald-400 animate-pulse' : 'bg-theme-surface-subtle'"></span>
        <span>Accepting client appointments</span>
      </div>
    </div>

    <!-- Card 3: Weekly Shifts -->
    <div class="relative overflow-hidden rounded-2xl border border-theme-border bg-theme-surface p-5 shadow-lg group hover:border-amber-500/40 transition-all duration-300">
      <div class="absolute -right-12 -top-12 h-32 w-32 rounded-full bg-amber-500/5 blur-2xl group-hover:bg-amber-500/10 transition-all"></div>
      <div class="flex items-center justify-between relative z-10">
        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-theme-muted">Weekly Shifts</span>
        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-amber-500/15 text-amber-700 dark:text-amber-400 border border-amber-500/30">
          <ClockIcon class="h-4 w-4" />
        </span>
      </div>
      <div class="mt-3 flex items-baseline gap-2 relative z-10">
        <span class="font-display text-3xl font-bold text-theme-text tracking-tight">{{ stats.totalWeeklyShifts }}</span>
        <span class="text-xs text-amber-700/70 dark:text-amber-400/70 font-medium">open days</span>
      </div>
      <div class="mt-3 flex items-center justify-between text-[11px] text-theme-muted relative z-10 pt-2 border-t border-theme-border">
        <span>Roster capacity</span>
        <span class="text-theme-muted">Across all chairs</span>
      </div>
    </div>

    <!-- Card 4: Average Days Per Barber -->
    <div class="relative overflow-hidden rounded-2xl border border-theme-border bg-theme-surface p-5 shadow-lg group hover:border-cyan-500/40 transition-all duration-300">
      <div class="absolute -right-12 -top-12 h-32 w-32 rounded-full bg-cyan-500/5 blur-2xl group-hover:bg-cyan-500/10 transition-all"></div>
      <div class="flex items-center justify-between relative z-10">
        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-theme-muted">Average Schedule</span>
        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-cyan-500/15 text-cyan-700 dark:text-cyan-400 border border-cyan-500/30">
          <ChartBarIcon class="h-4 w-4" />
        </span>
      </div>
      <div class="mt-3 flex items-baseline gap-2 relative z-10">
        <span class="font-display text-3xl font-bold text-theme-text tracking-tight">{{ stats.averageDaysPerBarber }}</span>
        <span class="text-xs text-cyan-700/80 dark:text-cyan-400/80 font-medium">days / week</span>
      </div>
      <div class="mt-3 flex items-center justify-between text-[11px] text-theme-muted relative z-10 pt-2 border-t border-theme-border">
        <span>Per active stylist</span>
        <span class="font-mono text-theme-text/80 font-medium">Standard pace</span>
      </div>
    </div>
  </section>
</template>

<script setup>
import { 
  UsersIcon, 
  CalendarDaysIcon, 
  ClockIcon, 
  ChartBarIcon 
} from '@heroicons/vue/24/outline';

defineProps({
  stats: {
    type: Object,
    required: true,
    default: () => ({
      totalBarbers: 0,
      workingTodayCount: 0,
      totalWeeklyShifts: 0,
      averageDaysPerBarber: '0.0',
      coverageRate: 0,
      todayName: 'Today',
    })
  }
});
</script>

