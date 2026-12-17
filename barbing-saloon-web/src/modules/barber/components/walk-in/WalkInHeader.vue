<template>
  <div class="relative rounded-3xl p-4 xs:p-6 sm:p-8 mb-6 sm:mb-8 bg-white dark:bg-[#12161C] border border-slate-200 dark:border-white/[0.08] overflow-hidden shadow-2xl flex flex-col md:flex-row md:items-end justify-between gap-6 group">
    <div class="absolute -top-36 -right-36 w-80 h-80 bg-gold/10 rounded-full blur-[100px] pointer-events-none group-hover:bg-gold/15 transition-colors duration-700"></div>
    <div class="absolute -bottom-36 -left-36 w-80 h-80 bg-amber-500/10 rounded-full blur-[100px] pointer-events-none group-hover:bg-amber-500/15 transition-colors duration-700"></div>

    <div class="relative z-10">
      <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-gold/10 border border-gold/20 mb-4">
        <UserPlusIcon class="h-3.5 w-3.5 text-gold" />
        <span class="text-[10px] font-bold text-gold tracking-widest uppercase">Express Chair Intake · Daily Reset Counter</span>
      </div>
      <h1 class="text-3xl sm:text-4xl md:text-5xl font-display font-bold text-slate-900 dark:text-white tracking-tight mb-2">
        New <span class="text-transparent bg-clip-text bg-gradient-to-r from-gold via-amber-400 to-amber-200">Walk-In</span>
      </h1>
      <p class="text-slate-500 dark:text-slate-400 text-xs sm:text-sm max-w-lg leading-relaxed">
        Check in walk-in clients in 2 taps without slowing the chair—optional client details or instant <span class="font-mono text-gold">CUS/WALK-IN</span> ticket.
      </p>
    </div>

    <div class="relative z-10 flex flex-wrap items-center gap-3 shrink-0">
      <div class="px-4 py-2.5 rounded-2xl bg-gold/10 border border-gold/30 text-right">
        <p class="text-[9px] uppercase font-bold tracking-widest text-slate-500 dark:text-slate-400">Next Today Counter</p>
        <p class="text-lg font-mono font-black text-gold leading-tight">
          {{ dailyCounter?.formatted_counter || '#001' }}
        </p>
        <p class="text-[10px] text-slate-500 dark:text-slate-400">Resets daily · {{ dailyCounter?.today_count ?? 0 }} logged</p>
      </div>
      <div class="px-4 py-2.5 rounded-2xl bg-slate-100 dark:bg-white/[0.03] border border-slate-200 dark:border-white/[0.08] text-right">
        <p class="text-[9px] uppercase font-bold tracking-widest text-slate-500 dark:text-slate-400">Today Paid</p>
        <p class="text-sm font-mono font-bold text-emerald-600 dark:text-emerald-400">
          ₦{{ Number(dailyCounter?.today_paid_revenue || 0).toLocaleString() }}
        </p>
        <p class="text-[10px] text-amber-600 dark:text-amber-400 font-medium">
          {{ dailyCounter?.today_unpaid_count ?? 0 }} unpaid
        </p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { UserPlusIcon } from '@heroicons/vue/24/outline';

defineProps({
  dailyCounter: {
    type: Object,
    default: null,
  },
});
</script>
