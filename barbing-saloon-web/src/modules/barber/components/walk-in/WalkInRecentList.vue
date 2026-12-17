<template>
  <div class="bg-white dark:bg-[#12161C] rounded-3xl border border-slate-200 dark:border-white/[0.08] overflow-hidden shadow-2xl p-6 relative">
    <div class="flex items-center justify-between mb-4">
      <h3 class="text-xs font-display font-bold text-slate-900 dark:text-white uppercase tracking-widest flex items-center gap-2">
        <ClockIcon class="h-4 w-4 text-gold" />
        Recent Walk-Ins Today
      </h3>
      <router-link
        to="/barber/appointments"
        class="text-[10px] text-gold hover:text-gold-light uppercase tracking-widest font-bold"
      >
        View All
      </router-link>
    </div>

    <div
      v-if="recentWalkIns.length === 0"
      class="text-xs text-slate-500 dark:text-slate-400 text-center py-6 bg-slate-50 dark:bg-[#0B0F13] rounded-2xl border border-slate-200 dark:border-white/[0.04]"
    >
      No walk-in bookings registered yet today.
    </div>

    <div v-else class="space-y-2.5">
      <div
        v-for="walkIn in recentWalkIns"
        :key="walkIn.id"
        class="p-3 rounded-2xl bg-slate-50 dark:bg-[#0B0F13] border border-slate-200 dark:border-white/[0.06] hover:border-gold/20 transition-colors space-y-2"
      >
        <div class="flex items-center justify-between gap-2">
          <div class="flex items-center gap-2.5 min-w-0">
            <span class="px-2 py-1 rounded-xl bg-gold/15 border border-gold/30 text-[10px] font-mono font-black text-gold shrink-0">
              {{ walkIn.walk_in_counter || `#${walkIn.id}` }}
            </span>
            <div class="min-w-0">
              <p class="text-xs font-bold text-slate-900 dark:text-white truncate">
                {{ walkIn.client_name || walkIn.customer?.name || walkIn.customer_name || 'Walk-In' }}
              </p>
              <p class="text-[10px] text-slate-500 dark:text-slate-400 truncate">
                {{ walkIn.service?.name || 'Walk-In Cut' }} • {{ (walkIn.appointment_time || '').substring(0, 5) }}
              </p>
            </div>
          </div>

          <div class="text-right shrink-0">
            <p class="text-xs font-bold text-gold font-mono">
              ₦{{ Number(walkIn.service?.price || walkIn.total_price || walkIn.price || 0).toLocaleString() }}
            </p>
            <span
              class="inline-block text-[9px] uppercase tracking-wider font-bold px-1.5 py-0.5 rounded"
              :class="
                walkIn.payment_status === 'paid'
                  ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'
                  : 'bg-amber-500/10 text-amber-600 dark:text-amber-400'
              "
            >
              {{ walkIn.payment_status === 'paid' ? 'PAID' : 'UNPAID' }}
            </span>
          </div>
        </div>

        <div
          v-if="walkIn.payment_status !== 'paid' || walkIn.status !== 'completed'"
          class="flex items-center justify-end gap-2 pt-1 border-t border-slate-200/70 dark:border-white/[0.05]"
        >
          <button
            v-if="walkIn.payment_status !== 'paid'"
            type="button"
            :disabled="settlingId === walkIn.id"
            @click="$emit('mark-paid', walkIn.id)"
            class="px-2.5 py-1 rounded-lg bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-500/30 text-emerald-600 dark:text-emerald-400 text-[10px] font-bold uppercase tracking-wider cursor-pointer disabled:opacity-50"
          >
            {{ settlingId === walkIn.id ? 'Saving...' : 'Mark Paid' }}
          </button>
          <button
            v-if="walkIn.status !== 'completed' && walkIn.status !== 'cancelled'"
            type="button"
            :disabled="settlingId === walkIn.id"
            @click="$emit('complete', walkIn.id)"
            class="px-2.5 py-1 rounded-lg bg-gold/15 hover:bg-gold/25 border border-gold/30 text-gold text-[10px] font-bold uppercase tracking-wider cursor-pointer disabled:opacity-50"
          >
            Complete Cut
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ClockIcon } from '@heroicons/vue/24/outline';

defineProps({
  recentWalkIns: { type: Array, default: () => [] },
  settlingId: { type: [Number, String], default: null },
});

defineEmits(['mark-paid', 'complete']);
</script>
