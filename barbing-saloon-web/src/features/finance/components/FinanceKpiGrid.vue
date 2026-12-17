<template>
  <div class="space-y-4">
    <!-- Primary Revenue Row -->
    <div class="grid grid-cols-2 lg:grid-cols-6 gap-3">
      <div class="rounded-2xl border border-theme-border bg-theme-surface p-4">
        <p class="text-[10px] font-bold uppercase tracking-wider text-theme-text-muted">Gross Collected</p>
        <p class="mt-1.5 text-lg sm:text-xl font-bold font-mono text-theme-text">₦{{ fmt(kpis.gross_collected) }}</p>
        <p class="text-[11px] text-theme-text-muted mt-0.5">All settled inflows</p>
      </div>

      <div class="rounded-2xl border border-theme-border bg-theme-surface p-4">
        <p class="text-[10px] font-bold uppercase tracking-wider text-theme-text-muted">Paystack Fees</p>
        <p class="mt-1.5 text-lg sm:text-xl font-bold font-mono text-sky-500">₦{{ fmt(kpis.gateway_fees) }}</p>
        <p class="text-[11px] text-theme-text-muted mt-0.5">Customer-borne charges</p>
      </div>

      <div class="rounded-2xl border border-theme-border bg-theme-surface p-4">
        <p class="text-[10px] font-bold uppercase tracking-wider text-theme-text-muted">Completed Refunds</p>
        <p class="mt-1.5 text-lg sm:text-xl font-bold font-mono text-rose-500">-₦{{ fmt(kpis.total_refunded) }}</p>
        <p class="text-[11px] text-theme-text-muted mt-0.5">₦{{ fmt(kpis.pending_refund_amount) }} in queue</p>
      </div>

      <div class="rounded-2xl border border-emerald-500/30 bg-emerald-500/5 p-4">
        <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-500">Net Salon Revenue</p>
        <p class="mt-1.5 text-lg sm:text-xl font-black font-mono text-emerald-500">₦{{ fmt(kpis.net_salon_revenue) }}</p>
        <p class="text-[11px] text-theme-text-muted mt-0.5">Synced to Analytics</p>
      </div>

      <div class="rounded-2xl border border-theme-border bg-theme-surface p-4">
        <p class="text-[10px] font-bold uppercase tracking-wider text-theme-text-muted">Online Revenue</p>
        <p class="mt-1.5 text-lg sm:text-xl font-bold font-mono text-theme-text">₦{{ fmt(kpis.online_revenue) }}</p>
        <p class="text-[11px] text-theme-text-muted mt-0.5">Paystack + Transfers</p>
      </div>

      <div class="rounded-2xl border border-theme-border bg-theme-surface p-4">
        <p class="text-[10px] font-bold uppercase tracking-wider text-theme-text-muted">Walk-In Revenue</p>
        <p class="mt-1.5 text-lg sm:text-xl font-bold font-mono text-admin">₦{{ fmt(kpis.walk_in_revenue) }}</p>
        <p class="text-[11px] text-theme-text-muted mt-0.5">{{ queues.unpaid_walk_ins_today || 0 }} unpaid today</p>
      </div>
    </div>

    <!-- Action Queue Pills -->
    <div class="flex flex-wrap items-center gap-2">
      <button
        type="button"
        @click="$emit('quick-filter', { tab: 'ledger', outcome: 'has_issue' })"
        class="inline-flex items-center gap-2 rounded-xl border border-rose-500/35 bg-rose-500/10 hover:bg-rose-500/15 px-3 py-1.5 text-xs font-bold text-rose-600 dark:text-rose-300 cursor-pointer transition-colors"
      >
        <span>⚠ Issues &amp; No-Shows:</span>
        <span class="font-mono font-black">{{ outcomes?.has_issue || 0 }}</span>
      </button>

      <button
        type="button"
        @click="$emit('quick-filter', { tab: 'ledger', outcome: 'session_completed' })"
        class="inline-flex items-center gap-2 rounded-xl border border-emerald-500/35 bg-emerald-500/10 hover:bg-emerald-500/15 px-3 py-1.5 text-xs font-semibold text-emerald-600 dark:text-emerald-300 cursor-pointer transition-colors"
      >
        <span>✓ Completed Clean:</span>
        <span class="font-mono font-black">{{ outcomes?.session_completed || 0 }}</span>
      </button>

      <button
        type="button"
        @click="$emit('quick-filter', { tab: 'transfers', status: 'awaiting_review' })"
        class="inline-flex items-center gap-2 rounded-xl border border-amber-500/30 bg-amber-500/10 hover:bg-amber-500/15 px-3 py-1.5 text-xs font-semibold text-amber-600 dark:text-amber-300 cursor-pointer transition-colors"
      >
        <span>Awaiting Transfer Review:</span>
        <span class="font-mono font-black">{{ queues.awaiting_verification || 0 }}</span>
      </button>

      <button
        type="button"
        @click="$emit('quick-filter', { tab: 'ledger', status: 'pending_gateway' })"
        class="inline-flex items-center gap-2 rounded-xl border border-sky-500/30 bg-sky-500/10 hover:bg-sky-500/15 px-3 py-1.5 text-xs font-semibold text-sky-600 dark:text-sky-300 cursor-pointer transition-colors"
      >
        <span>Open Gateway Checkouts:</span>
        <span class="font-mono font-black">{{ queues.pending_gateway || 0 }}</span>
      </button>

      <button
        type="button"
        @click="$emit('quick-filter', { tab: 'refunds', status: 'pending' })"
        class="inline-flex items-center gap-2 rounded-xl border border-rose-500/30 bg-rose-500/10 hover:bg-rose-500/15 px-3 py-1.5 text-xs font-semibold text-rose-600 dark:text-rose-300 cursor-pointer transition-colors"
      >
        <span>Pending Refunds:</span>
        <span class="font-mono font-black">{{ (queues.pending_refunds || 0) + (queues.processing_manual_refunds || 0) }}</span>
      </button>

      <button
        type="button"
        @click="$emit('quick-filter', { tab: 'webhooks', status: 'failed' })"
        class="inline-flex items-center gap-2 rounded-xl border border-theme-border bg-theme-surface hover:bg-theme-surface-hover px-3 py-1.5 text-xs font-semibold text-theme-text cursor-pointer transition-colors"
      >
        <span>Failed Webhooks:</span>
        <span class="font-mono font-black" :class="(queues.failed_webhooks || 0) > 0 ? 'text-rose-500' : 'text-emerald-500'">
          {{ queues.failed_webhooks || 0 }}
        </span>
      </button>
    </div>
  </div>
</template>

<script setup>
defineProps({
  kpis: { type: Object, required: true },
  queues: { type: Object, required: true },
  outcomes: { type: Object, default: () => ({}) },
});

defineEmits(['quick-filter']);

const fmt = (val) => Number(val || 0).toLocaleString('en-NG', { maximumFractionDigits: 2 });
</script>
