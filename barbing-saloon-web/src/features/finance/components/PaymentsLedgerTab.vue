<template>
  <div class="rounded-2xl border border-theme-border bg-theme-surface shadow-sm overflow-hidden">
    <!-- Filter Bar -->
    <div class="p-4 border-b border-theme-border space-y-3">
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2 flex-1">
          <input
            type="text"
            :value="filters.search"
            @input="onFilterChange('search', $event.target.value)"
            placeholder="Search reference, CUS/WALK-IN, client name..."
            class="w-full sm:w-64 rounded-xl border border-theme-border bg-theme-bg px-3 py-2 text-xs text-theme-text placeholder:text-theme-text-muted focus:outline-none focus:border-admin/50"
          />

          <select
            v-if="!lockStatus"
            :value="filters.status"
            @change="onFilterChange('status', $event.target.value)"
            class="rounded-xl border border-theme-border bg-theme-bg px-3 py-2 text-xs text-theme-text"
          >
            <option value="">All Statuses</option>
            <option value="awaiting_review">Awaiting Verification</option>
            <option value="pending_gateway">Open Gateway Checkouts</option>
            <option value="successful_all">Verified / Paid</option>
            <option value="refunded_all">Refunded / Partial</option>
            <option value="failed_all">Failed / Rejected</option>
          </select>

          <select
            :value="filters.provider"
            @change="onFilterChange('provider', $event.target.value)"
            class="rounded-xl border border-theme-border bg-theme-bg px-3 py-2 text-xs text-theme-text"
          >
            <option value="">All Providers</option>
            <option value="paystack">Paystack Online</option>
            <option value="manual_transfer">Manual Bank Transfer</option>
            <option value="venue">Desk / Walk-In (Cash/POS)</option>
          </select>

          <select
            :value="filters.source"
            @change="onFilterChange('source', $event.target.value)"
            class="rounded-xl border border-theme-border bg-theme-bg px-3 py-2 text-xs text-theme-text"
          >
            <option value="">All Booking Types</option>
            <option value="online">Online Bookings</option>
            <option value="walk_in">Walk-In Intake</option>
          </select>
        </div>

        <button
          type="button"
          @click="$emit('refresh')"
          class="rounded-xl border border-theme-border bg-theme-bg hover:bg-theme-surface-hover px-3 py-2 text-xs font-semibold text-theme-text cursor-pointer self-start lg:self-auto"
        >
          Refresh Ledger
        </button>
      </div>

      <!-- Direct Outcome Separation Pills -->
      <div
        v-if="!lockStatus"
        class="flex flex-wrap items-center gap-2 pt-2 border-t border-theme-border/60 w-full"
      >
        <span class="text-[10px] font-bold uppercase tracking-wider text-theme-text-muted mr-1">Session Filter:</span>
        <button
          v-for="opt in outcomeOptions"
          :key="opt.id"
          type="button"
          @click="onFilterChange('outcome', opt.id)"
          class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-1.5 text-[11px] font-bold transition-all cursor-pointer"
          :class="filters.outcome === opt.id ? opt.activeClass : 'border-theme-border bg-theme-bg text-theme-text-muted hover:text-theme-text'"
        >
          <span>{{ opt.label }}</span>
          <span v-if="opt.count !== null" class="font-mono text-[10px] opacity-85">({{ opt.count }})</span>
        </button>
      </div>
    </div>

    <div v-if="loading" class="p-8 text-center text-xs text-theme-text-muted">Synchronizing payment ledger...</div>
    <div v-else-if="payments.length === 0" class="p-8 text-center text-xs text-theme-text-muted">
      No payment records match your current filters.
    </div>

    <!-- Responsive Table -->
    <div v-else class="overflow-x-auto">
      <table class="min-w-full divide-y divide-theme-border text-xs">
        <thead class="bg-theme-bg text-[10px] uppercase tracking-wider text-theme-text-muted">
          <tr>
            <th class="px-4 py-3 text-left font-bold">Reference &amp; Client</th>
            <th class="px-4 py-3 text-left font-bold">Service &amp; Stylist</th>
            <th class="px-4 py-3 text-left font-bold">Session Outcome</th>
            <th class="px-4 py-3 text-left font-bold">Channel &amp; Sync</th>
            <th class="px-4 py-3 text-right font-bold">Breakdown (₦)</th>
            <th class="px-4 py-3 text-left font-bold">Payment Status</th>
            <th class="px-4 py-3 text-right font-bold">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-theme-border">
          <tr
            v-for="p in payments"
            :key="p.id"
            class="transition-colors cursor-pointer"
            :class="rowHighlightClass(p)"
            @click="$emit('inspect', p)"
          >
            <td class="px-4 py-3">
              <div class="flex items-center gap-1.5">
                <span class="font-mono font-bold text-theme-text">{{ p.reference || `#${p.id}` }}</span>
                <span
                  v-if="p.is_walk_in"
                  class="px-1.5 py-0.5 rounded bg-admin/15 border border-admin/30 text-[9px] font-mono font-black text-admin"
                >
                  {{ p.walk_in_counter || 'WALK-IN' }}
                </span>
              </div>
              <p class="text-[11px] font-medium text-theme-text truncate max-w-[210px] mt-0.5">
                {{ p.customer?.name || 'Client' }}
              </p>
              <p class="text-[10px] text-theme-text-muted font-mono">
                {{ p.appointment?.booking_reference || '' }}
              </p>
            </td>

            <td class="px-4 py-3">
              <p class="font-semibold text-theme-text">{{ p.appointment?.service?.name || 'Service' }}</p>
              <p class="text-[10px] text-theme-text-muted">
                {{ p.appointment?.barber?.name || 'Unassigned' }} • {{ p.appointment?.appointment_date || '' }}
              </p>
            </td>

            <td class="px-4 py-3">
              <span
                class="inline-flex items-center gap-1 rounded-lg px-2 py-0.5 text-[10px] font-bold"
                :class="outcomeBadgeClass(p)"
              >
                {{ outcomeBadgeIcon(p) }} {{ p.session_label || 'Completed' }}
              </span>
              <p v-if="p.has_issue && p.issue_detail" class="text-[10px] text-rose-500 mt-0.5 truncate max-w-[180px]">
                {{ p.issue_detail }}
              </p>
              <p v-else-if="p.session_state === 'session_completed'" class="text-[10px] text-emerald-600/80 dark:text-emerald-400/80 mt-0.5">
                Clean • No refund needed
              </p>
              <p v-else-if="p.session_state === 'scheduled_clean'" class="text-[10px] text-theme-text-muted mt-0.5">
                No issue reported
              </p>
            </td>

            <td class="px-4 py-3">
              <span class="inline-flex items-center gap-1.5 font-semibold capitalize text-theme-text">
                {{ formatProvider(p.provider, p.payment_method) }}
              </span>
              <div class="text-[10px] font-mono mt-0.5" :class="syncLabelClass(p.gateway_sync_state)">
                {{ formatSyncState(p.gateway_sync_state) }}
              </div>
            </td>

            <td class="px-4 py-3 text-right font-mono">
              <p class="font-bold text-theme-text">Net ₦{{ fmt(p.net_amount) }}</p>
              <p class="text-[10px] text-theme-text-muted">
                Svc ₦{{ fmt(p.service_amount) }}
                <span v-if="p.gateway_fee > 0"> + Fee ₦{{ fmt(p.gateway_fee) }}</span>
              </p>
              <p v-if="p.refunded_amount > 0" class="text-[10px] text-rose-500">
                Refunded -₦{{ fmt(p.refunded_amount) }}
              </p>
            </td>

            <td class="px-4 py-3">
              <span
                class="inline-flex rounded-lg px-2 py-0.5 text-[10px] font-bold uppercase"
                :class="statusBadgeClass(p.status)"
              >
                {{ p.status }}
              </span>
              <span v-if="p.has_receipt" class="block text-[10px] text-sky-500 font-semibold mt-0.5">
                Receipt Attached
              </span>
            </td>

            <td class="px-4 py-3 text-right" @click.stop>
              <div class="inline-flex items-center justify-end gap-1.5">
                <button
                  v-if="canVerify(p.status)"
                  type="button"
                  :disabled="actingId === p.id"
                  @click="$emit('verify', p.id)"
                  class="rounded-lg bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-500/30 px-2.5 py-1 text-[10px] font-bold text-emerald-600 dark:text-emerald-400 cursor-pointer disabled:opacity-50"
                >
                  Approve
                </button>
                <button
                  v-if="p.provider === 'paystack' && ['pending', 'initiated'].includes(p.status)"
                  type="button"
                  :disabled="actingId === p.id"
                  @click="$emit('sync', p.id)"
                  class="rounded-lg bg-sky-500/15 hover:bg-sky-500/25 border border-sky-500/30 px-2.5 py-1 text-[10px] font-bold text-sky-600 dark:text-sky-400 cursor-pointer disabled:opacity-50"
                >
                  Verify Paystack
                </button>
                <button
                  type="button"
                  @click="$emit('inspect', p)"
                  class="rounded-lg border border-theme-border bg-theme-bg hover:bg-theme-surface-hover px-2.5 py-1 text-[10px] font-semibold text-theme-text cursor-pointer"
                >
                  Inspect
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <div v-if="meta.last_page > 1" class="flex items-center justify-between px-4 py-3 border-t border-theme-border text-xs text-theme-text-muted">
      <span>Page {{ meta.current_page }} of {{ meta.last_page }} ({{ meta.total }} records)</span>
      <div class="flex gap-2">
        <button
          type="button"
          :disabled="meta.current_page <= 1"
          @click="$emit('page', meta.current_page - 1)"
          class="rounded-lg border border-theme-border px-3 py-1 hover:bg-theme-surface-hover disabled:opacity-40 cursor-pointer"
        >
          Prev
        </button>
        <button
          type="button"
          :disabled="meta.current_page >= meta.last_page"
          @click="$emit('page', meta.current_page + 1)"
          class="rounded-lg border border-theme-border px-3 py-1 hover:bg-theme-surface-hover disabled:opacity-40 cursor-pointer"
        >
          Next
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  payments: { type: Array, default: () => [] },
  meta: { type: Object, default: () => ({ current_page: 1, last_page: 1, total: 0 }) },
  filters: { type: Object, required: true },
  outcomes: { type: Object, default: () => ({ session_completed: 0, scheduled_clean: 0, has_issue: 0, refunded: 0 }) },
  loading: { type: Boolean, default: false },
  actingId: { type: [Number, String], default: null },
  lockStatus: { type: Boolean, default: false },
});

const emit = defineEmits(['update:filter', 'refresh', 'inspect', 'verify', 'sync', 'page']);

const outcomeOptions = computed(() => [
  { id: '', label: 'All Sessions', count: null, activeClass: 'border-admin bg-admin text-white' },
  { id: 'session_completed', label: '✓ Completed Clean', count: props.outcomes?.session_completed ?? 0, activeClass: 'border-emerald-500 bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' },
  { id: 'scheduled_clean', label: '● Active / Confirmed', count: props.outcomes?.scheduled_clean ?? 0, activeClass: 'border-sky-500 bg-sky-500/15 text-sky-600 dark:text-sky-400' },
  { id: 'has_issue', label: '⚠ Issues & No-Shows', count: props.outcomes?.has_issue ?? 0, activeClass: 'border-rose-500 bg-rose-500/15 text-rose-600 dark:text-rose-400' },
  { id: 'refunded', label: '↩ Refunded', count: props.outcomes?.refunded ?? 0, activeClass: 'border-slate-500 bg-slate-500/15 text-slate-600 dark:text-slate-300' },
]);

const rowHighlightClass = (p) => {
  if (p.has_issue) return 'border-l-4 border-l-rose-500 bg-rose-500/[0.03] hover:bg-rose-500/[0.07]';
  if (p.session_state === 'session_completed') return 'border-l-4 border-l-emerald-500 hover:bg-theme-surface-hover';
  if (p.session_state === 'scheduled_clean') return 'border-l-4 border-l-sky-500/60 hover:bg-theme-surface-hover';
  return 'hover:bg-theme-surface-hover';
};

const outcomeBadgeClass = (p) => {
  if (p.has_issue) return 'bg-rose-500/15 text-rose-600 dark:text-rose-400 border border-rose-500/30';
  if (p.session_state === 'session_completed') return 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30';
  if (p.session_state === 'scheduled_clean') return 'bg-sky-500/15 text-sky-600 dark:text-sky-400 border border-sky-500/30';
  if (p.session_state === 'refunded') return 'bg-slate-500/15 text-slate-500 border border-slate-500/30';
  return 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20';
};

const outcomeBadgeIcon = (p) => {
  if (p.has_issue) return '⚠';
  if (p.session_state === 'session_completed') return '✓';
  if (p.session_state === 'scheduled_clean') return '●';
  if (p.session_state === 'refunded') return '↩';
  return '•';
};

const onFilterChange = (key, val) => {
  emit('update:filter', { key, value: val });
};

const fmt = (val) => Number(val || 0).toLocaleString('en-NG', { maximumFractionDigits: 2 });

const canVerify = (status) => ['pending', 'awaiting_verification', 'receipt_uploaded', 'under_review', 'awaiting_transfer'].includes(status);

const formatProvider = (provider, method) => {
  if (provider === 'venue') return `Desk (${method || 'cash'})`;
  if (provider === 'manual_transfer') return 'Bank Transfer';
  return provider || method || 'Paystack';
};

const formatSyncState = (state) => {
  const map = {
    verified_gateway: 'Paystack Verified',
    verified_venue: 'Desk Settled',
    verified_manual: 'Staff Verified',
    awaiting_review: 'Needs Staff Review',
    pending_gateway: 'Awaiting Gateway',
    refunded: 'Fully Refunded',
    partially_refunded: 'Partial Refund',
    failed: 'Failed / Rejected',
  };
  return map[state] || state || 'Pending';
};

const syncLabelClass = (state) => {
  if (String(state).startsWith('verified')) return 'text-emerald-500';
  if (state === 'awaiting_review' || state === 'pending_gateway') return 'text-amber-500';
  if (state === 'failed') return 'text-rose-500';
  return 'text-sky-500';
};

const statusBadgeClass = (status) => {
  if (['successful', 'verified'].includes(status)) return 'bg-emerald-500/15 text-emerald-500';
  if (['refunded', 'partially_refunded'].includes(status)) return 'bg-sky-500/15 text-sky-500';
  if (['failed', 'rejected', 'abandoned', 'expired'].includes(status)) return 'bg-rose-500/15 text-rose-500';
  return 'bg-amber-500/15 text-amber-500';
};
</script>
