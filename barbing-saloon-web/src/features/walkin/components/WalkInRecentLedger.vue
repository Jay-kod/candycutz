<template>
  <div class="rounded-2xl border border-theme-border bg-theme-surface p-5 sm:p-6 relative overflow-hidden group hover:border-admin/40 transition-all">
    <div class="flex items-center justify-between pb-3.5 mb-4 border-b border-theme-border">
      <div class="flex items-center gap-2">
        <ClockIcon class="h-4 w-4 text-admin" />
        <h3 class="text-xs font-bold text-theme-text uppercase tracking-wider">Today's Walk-In Ledger</h3>
      </div>
      <RouterLink
        to="/admin/payments"
        class="text-[10px] text-admin hover:text-admin-light font-bold uppercase tracking-wider transition-colors"
      >
        Open Finance Monitor →
      </RouterLink>
    </div>

    <div v-if="walkIns.length === 0" class="text-xs text-theme-text-muted text-center py-6 font-mono bg-theme-bg rounded-xl border border-theme-border">
      No walk-ins registered yet today.
    </div>

    <div v-else class="space-y-2.5">
      <div
        v-for="item in walkIns"
        :key="item.id"
        class="p-3 rounded-xl bg-theme-bg border border-theme-border hover:bg-theme-surface-hover transition-colors space-y-2"
      >
        <div class="flex items-center justify-between gap-2">
          <div class="flex items-center gap-2.5 min-w-0">
            <span class="px-2 py-1 rounded-lg bg-admin/15 border border-admin/30 text-[10px] font-mono font-black text-admin shrink-0">
              {{ item.walk_in_counter || `#${item.id}` }}
            </span>
            <div class="min-w-0">
              <p class="text-xs font-bold text-theme-text truncate">
                {{ item.client_name || item.customer?.name || 'Walk-In Guest' }}
              </p>
              <p class="text-[10px] text-theme-text-muted truncate">
                {{ item.service?.name || 'Grooming' }} • {{ item.barber?.name || 'Stylist' }} • {{ formatTime(item.appointment_time) }}
              </p>
            </div>
          </div>

          <div class="text-right shrink-0 ml-2">
            <p class="text-xs font-bold text-theme-text font-mono">
              ₦{{ Number(item.total_price || item.service?.price || 0).toLocaleString() }}
            </p>
            <span
              class="inline-block px-1.5 py-0.5 rounded text-[8px] font-bold uppercase tracking-wider mt-0.5"
              :class="item.payment_status === 'paid'
                ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20'
                : 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20'"
            >
              {{ item.payment_status === 'paid' ? 'PAID' : 'UNPAID' }}
            </span>
          </div>
        </div>

        <div v-if="item.payment_status !== 'paid'" class="flex justify-end pt-1 border-t border-theme-border/60">
          <button
            type="button"
            :disabled="settlingId === item.id"
            @click="$emit('mark-paid', item.id)"
            class="px-2.5 py-1 rounded-lg bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-500/30 text-emerald-500 text-[10px] font-bold uppercase tracking-wider cursor-pointer disabled:opacity-50"
          >
            {{ settlingId === item.id ? 'Settling...' : 'Mark Paid (Cash)' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { RouterLink } from 'vue-router';
import { ClockIcon } from '@heroicons/vue/24/outline';

defineProps({
  walkIns: { type: Array, default: () => [] },
  settlingId: { type: [Number, String], default: null },
});

defineEmits(['mark-paid']);

const formatTime = (time) => {
  if (!time) return 'Now';
  return String(time).substring(0, 5);
};
</script>
