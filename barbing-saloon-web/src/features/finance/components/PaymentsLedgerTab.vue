<template>
  <div class="rounded-2xl border border-theme-border bg-theme-surface shadow-sm overflow-hidden">
    <!-- Filter Bar -->
    <div class="p-4 border-b border-theme-border flex flex-col lg:flex-row lg:items-center justify-between gap-3">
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
            <th class="px-4 py-3 text-left font-bold">Channel &amp; Sync</th>
            <th class="px-4 py-3 text-right font-bold">Breakdown (₦)</th>
            <th class="px-4 py-3 text-left font-bold">Status</th>
            <th class="px-4 py-3 text-right font-bold">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-theme-border">
          <tr
            v-for="p in payments"
            :key="p.id"
            class="hover:bg-theme-surface-hover transition-colors cursor-pointer"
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
defineProps({
  payments: { type: Array, default: () => [] },
  meta: { type: Object, default: () => ({ current_page: 1, last_page: 1, total: 0 }) },
  filters: { type: Object, required: true },
  loading: { type: Boolean, default: false },
  actingId: { type: [Number, String], default: null },
  lockStatus: { type: Boolean, default: false },
});

const emit = defineEmits(['update:filter', 'refresh', 'inspect', 'verify', 'sync', 'page']);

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
