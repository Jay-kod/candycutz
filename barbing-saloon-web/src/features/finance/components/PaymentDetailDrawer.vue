<template>
  <div v-if="payment" class="fixed inset-0 z-[9990] flex justify-end bg-black/55 backdrop-blur-[2px]" @click.self="$emit('close')">
    <div class="w-full max-w-lg h-full overflow-y-auto bg-theme-surface border-l border-theme-border p-5 sm:p-6 shadow-2xl space-y-5">
      <div class="flex items-start justify-between gap-3 border-b border-theme-border pb-4">
        <div>
          <p class="text-[10px] font-mono uppercase tracking-widest text-admin font-bold">Payment Inspection</p>
          <h3 class="text-lg font-bold font-mono text-theme-text mt-0.5">{{ payment.reference || `#${payment.id}` }}</h3>
          <p class="text-xs text-theme-text-muted">{{ payment.customer?.name }} • {{ payment.appointment?.booking_reference }}</p>
        </div>
        <button type="button" @click="$emit('close')" class="rounded-lg border border-theme-border px-2.5 py-1 text-xs text-theme-text cursor-pointer">
          Close
        </button>
      </div>

      <!-- Money Breakdown -->
      <div class="rounded-xl border border-theme-border bg-theme-bg p-4 space-y-2 text-xs font-mono">
        <div class="flex justify-between"><span class="text-theme-text-muted">Service Principal</span><span class="font-bold text-theme-text">₦{{ fmt(payment.service_amount) }}</span></div>
        <div class="flex justify-between"><span class="text-theme-text-muted">Customer Paystack Fee</span><span class="text-sky-500">₦{{ fmt(payment.gateway_fee) }}</span></div>
        <div class="flex justify-between"><span class="text-theme-text-muted">Total Paid by Client</span><span class="font-bold text-theme-text">₦{{ fmt(payment.total_paid) }}</span></div>
        <div class="flex justify-between"><span class="text-theme-text-muted">Refunded Amount</span><span class="text-rose-500">-₦{{ fmt(payment.refunded_amount) }}</span></div>
        <div class="flex justify-between border-t border-theme-border pt-2"><span class="font-bold text-theme-text">Net Salon Revenue</span><span class="font-black text-emerald-500">₦{{ fmt(payment.net_amount) }}</span></div>
      </div>

      <!-- Session Outcome Banner (Separates Clean Completed Sessions vs Issues/No-Shows) -->
      <div
        class="rounded-xl border p-3.5 text-xs space-y-1"
        :class="payment.has_issue
          ? 'border-rose-500/35 bg-rose-500/10 text-rose-700 dark:text-rose-300'
          : payment.session_state === 'session_completed'
          ? 'border-emerald-500/35 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
          : payment.session_state === 'refunded'
          ? 'border-slate-400/35 bg-slate-500/10 text-theme-text'
          : 'border-sky-500/35 bg-sky-500/10 text-sky-700 dark:text-sky-300'"
      >
        <p class="font-bold flex items-center gap-1.5">
          <span>{{ payment.has_issue ? '⚠' : payment.session_state === 'session_completed' ? '✓' : payment.session_state === 'refunded' ? '↩' : '●' }}</span>
          <span>{{ payment.session_label || 'Active Record' }}</span>
        </p>
        <p v-if="payment.has_issue && payment.issue_detail" class="opacity-90">{{ payment.issue_detail }}</p>
        <p v-else-if="payment.session_state === 'session_completed'" class="opacity-90">
          Session completed cleanly with no recorded issues. Refund actions are disabled for completed clean bookings.
        </p>
        <p v-else-if="payment.session_state === 'scheduled_clean'" class="opacity-90">
          Booking is active with zero issues reported. Refund controls only appear if a no-show, cancellation, or dispute occurs.
        </p>
      </div>

      <!-- Receipt Preview (Encrypted Vault Stream) -->
      <div v-if="payment.has_receipt" class="rounded-xl border border-theme-border bg-theme-bg p-4 space-y-2">
        <p class="text-xs font-bold text-theme-text">Encrypted Transfer Receipt Proof</p>
        <div v-if="loadingReceipt" class="text-xs text-theme-text-muted">Decrypting receipt preview...</div>
        <img v-else-if="receiptBlobUrl && !isPdfReceipt" :src="receiptBlobUrl" alt="Payment receipt" class="max-h-64 w-full object-contain rounded-lg border border-theme-border" />
        <a v-else-if="receiptBlobUrl" :href="receiptBlobUrl" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-admin underline">
          Open Decrypted Receipt PDF
        </a>
      </div>

      <!-- Barber Reassignment -->
      <div v-if="payment.appointment" class="rounded-xl border border-theme-border bg-theme-bg p-4 space-y-2">
        <label class="block text-xs font-bold text-theme-text">Assigned Stylist</label>
        <div class="flex gap-2">
          <select v-model="selectedBarberId" class="flex-1 rounded-xl border border-theme-border bg-theme-surface px-3 py-2 text-xs text-theme-text">
            <option v-for="b in barbers" :key="b.id" :value="b.id">{{ b.name }}</option>
          </select>
          <button
            type="button"
            :disabled="actingId === payment.id || !selectedBarberId"
            @click="$emit('reassign-barber', { id: payment.id, barberId: Number(selectedBarberId) })"
            class="rounded-xl border border-theme-border bg-theme-surface hover:bg-theme-surface-hover px-3 py-2 text-xs font-semibold text-theme-text cursor-pointer disabled:opacity-50"
          >
            Reassign
          </button>
        </div>
      </div>

      <!-- Primary Staff Actions -->
      <div class="flex flex-wrap gap-2">
        <button
          v-if="['pending', 'awaiting_verification', 'receipt_uploaded', 'under_review', 'awaiting_transfer'].includes(payment.status)"
          type="button"
          :disabled="actingId === payment.id"
          @click="$emit('verify', payment.id)"
          class="flex-1 rounded-xl bg-emerald-600 hover:bg-emerald-500 px-3 py-2.5 text-xs font-bold text-white cursor-pointer disabled:opacity-50"
        >
          Approve &amp; Mark Paid
        </button>
        <button
          v-if="['pending', 'awaiting_verification', 'receipt_uploaded', 'under_review', 'awaiting_transfer'].includes(payment.status)"
          type="button"
          :disabled="actingId === payment.id"
          @click="handleReject"
          class="rounded-xl bg-rose-600 hover:bg-rose-500 px-3 py-2.5 text-xs font-bold text-white cursor-pointer disabled:opacity-50"
        >
          Reject
        </button>
        <button
          v-if="payment.provider === 'paystack'"
          type="button"
          :disabled="actingId === payment.id"
          @click="$emit('sync', payment.id)"
          class="rounded-xl border border-sky-500/40 bg-sky-500/10 hover:bg-sky-500/20 px-3 py-2.5 text-xs font-bold text-sky-500 cursor-pointer disabled:opacity-50"
        >
          Sync with Paystack
        </button>
      </div>

      <!-- Direct Step-Up Refund Trigger (Only visible for No-Show / Cancelled / Flagged / Issue rows) -->
      <div v-if="payment.can_refund === true" class="rounded-xl border border-rose-500/30 bg-rose-500/5 p-4 space-y-2.5">
        <p class="text-xs font-bold text-rose-500">Issue Refund (Protected by 2FA Step-Up)</p>
        <div class="grid grid-cols-2 gap-2">
          <input v-model.number="refundNaira" type="number" min="1" placeholder="Amount (₦)" class="rounded-xl border border-theme-border bg-theme-surface px-3 py-2 text-xs font-mono text-theme-text" />
          <input v-model="refundReason" type="text" placeholder="Refund reason" class="rounded-xl border border-theme-border bg-theme-surface px-3 py-2 text-xs text-theme-text" />
        </div>
        <button
          type="button"
          :disabled="actingId === payment.id || !refundNaira"
          @click="handleRefund"
          class="w-full rounded-xl bg-rose-600 hover:bg-rose-500 px-3 py-2 text-xs font-bold text-white cursor-pointer disabled:opacity-50"
        >
          {{ actingId === payment.id ? 'Executing Refund...' : `Refund ₦${fmt(refundNaira)}` }}
        </button>
      </div>

      <!-- Transaction Audit Trail -->
      <div v-if="payment.transactions?.length" class="space-y-2">
        <p class="text-xs font-bold text-theme-text">Ledger Transactions</p>
        <div v-for="tx in payment.transactions" :key="tx.id" class="flex items-center justify-between rounded-xl border border-theme-border bg-theme-bg p-2.5 text-[11px] font-mono">
          <div>
            <span class="font-bold uppercase text-theme-text">{{ tx.transaction_type }}</span>
            <span class="text-theme-text-muted ml-2">{{ tx.gateway_event_id }}</span>
          </div>
          <span class="font-bold" :class="tx.transaction_type === 'refund' ? 'text-rose-500' : 'text-emerald-500'">
            ₦{{ fmt(tx.amount) }} ({{ tx.status }})
          </span>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, watch, onUnmounted } from 'vue';
import { financeApi } from '../api/financeApi';

const props = defineProps({
  payment: { type: Object, default: null },
  barbers: { type: Array, default: () => [] },
  actingId: { type: [Number, String], default: null },
});

const emit = defineEmits(['close', 'verify', 'reject', 'sync', 'refund', 'reassign-barber']);

const selectedBarberId = ref('');
const refundNaira = ref(0);
const refundReason = ref('');
const receiptBlobUrl = ref(null);
const isPdfReceipt = ref(false);
const loadingReceipt = ref(false);

const fmt = (val) => Number(val || 0).toLocaleString('en-NG', { maximumFractionDigits: 2 });

function revokeBlob() {
  if (receiptBlobUrl.value) {
    URL.revokeObjectURL(receiptBlobUrl.value);
    receiptBlobUrl.value = null;
  }
}

watch(
  () => props.payment,
  async (p) => {
    revokeBlob();
    if (!p) return;
    selectedBarberId.value = p.appointment?.barber?.id || '';
    refundNaira.value = Number(p.service_amount || p.total_paid || 0);
    refundReason.value = '';
    if (p.has_receipt && p.appointment_id) {
      loadingReceipt.value = true;
      try {
        const res = await financeApi.fetchReceiptBlob(p.appointment_id);
        isPdfReceipt.value = String(res.data?.type || '').includes('pdf');
        receiptBlobUrl.value = URL.createObjectURL(res.data);
      } catch {
        receiptBlobUrl.value = null;
      } finally {
        loadingReceipt.value = false;
      }
    }
  },
  { immediate: true }
);

onUnmounted(revokeBlob);

const handleReject = () => {
  if (!props.payment) return;
  emit('reject', { id: props.payment.id, reason: 'Transfer verification rejected by staff' });
};

const handleRefund = () => {
  if (!props.payment || !refundNaira.value) return;
  emit('refund', {
    id: props.payment.id,
    payload: {
      amount_minor: Math.round(Number(refundNaira.value) * 100),
      reason: refundReason.value.trim() || 'Refund processed via Payments Monitor',
    },
  });
};
</script>
