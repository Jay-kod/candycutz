<template>
  <div class="rounded-2xl border border-theme-border bg-theme-surface p-4 sm:p-5 shadow-sm space-y-4">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
      <!-- Connection Chips -->
      <div class="flex flex-wrap items-center gap-2.5">
        <!-- Database Sync -->
        <div class="inline-flex items-center gap-2 rounded-xl border border-theme-border bg-theme-bg px-3 py-1.5 text-xs">
          <span
            class="h-2 w-2 rounded-full"
            :class="connections?.database?.status === 'connected' ? 'bg-emerald-500 animate-pulse' : 'bg-rose-500'"
          />
          <span class="font-semibold text-theme-text">DB</span>
          <span class="font-mono text-theme-text-muted">{{ connections?.database?.latency_ms || 0 }}ms</span>
        </div>

        <!-- Paystack Mode & Circuit -->
        <div class="inline-flex items-center gap-2 rounded-xl border border-theme-border bg-theme-bg px-3 py-1.5 text-xs">
          <span
            class="h-2 w-2 rounded-full"
            :class="paystackBadgeDot"
          />
          <span class="font-semibold text-theme-text">Paystack</span>
          <span class="font-mono text-theme-text-muted">
            {{ connections?.paystack?.status_label || 'Ready' }}
          </span>
          <span v-if="connections?.paystack?.balance_ngn != null" class="font-mono text-emerald-500 font-bold">
            • ₦{{ Number(connections.paystack.balance_ngn).toLocaleString() }}
          </span>
        </div>

        <!-- Webhooks Health -->
        <div class="inline-flex items-center gap-2 rounded-xl border border-theme-border bg-theme-bg px-3 py-1.5 text-xs">
          <span
            class="h-2 w-2 rounded-full"
            :class="(connections?.webhooks?.failed_count || 0) > 0 ? 'bg-rose-500' : 'bg-emerald-500'"
          />
          <span class="font-semibold text-theme-text">Webhooks</span>
          <span class="font-mono text-theme-text-muted">
            {{ connections?.webhooks?.processed_24h || 0 }} ok (24h)
          </span>
          <span v-if="(connections?.webhooks?.failed_count || 0) > 0" class="font-mono font-bold text-rose-500">
            • {{ connections.webhooks.failed_count }} failed
          </span>
        </div>

        <!-- Manual Transfer Verification Guard -->
        <div class="inline-flex items-center gap-1.5 rounded-xl border border-theme-border bg-theme-bg px-3 py-1.5 text-xs">
          <span class="font-semibold text-theme-text">Transfers:</span>
          <span
            class="font-bold"
            :class="connections?.manual_transfer_auto_confirm ? 'text-amber-500' : 'text-emerald-500'"
          >
            {{ connections?.manual_transfer_auto_confirm ? 'Auto-Confirmed' : 'Staff Review Required' }}
          </span>
        </div>
      </div>

      <!-- Live Gateway Actions -->
      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <span v-if="syncedAtLabel" class="text-[11px] font-mono text-theme-text-muted mr-1">
          Synced {{ syncedAtLabel }}
        </span>
        <button
          type="button"
          :disabled="probing"
          @click="$emit('probe')"
          class="rounded-xl border border-theme-border bg-theme-bg hover:bg-theme-surface-hover px-3 py-2 text-xs font-semibold text-theme-text transition-colors cursor-pointer disabled:opacity-50"
        >
          {{ probing ? 'Probing Paystack...' : 'Verify Gateway' }}
        </button>
        <button
          type="button"
          :disabled="reconciling"
          @click="$emit('reconcile')"
          class="rounded-xl bg-admin hover:bg-admin-light px-3.5 py-2 text-xs font-bold text-white shadow-sm transition-colors cursor-pointer disabled:opacity-50"
        >
          {{ reconciling ? 'Reconciling...' : 'Reconcile Pending with Paystack' }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  connections: { type: Object, required: true },
  syncedAt: { type: String, default: null },
  probing: { type: Boolean, default: false },
  reconciling: { type: Boolean, default: false },
});

defineEmits(['probe', 'reconcile']);

const paystackBadgeDot = computed(() => {
  const ps = props.connections?.paystack;
  if (!ps?.configured || ps?.circuit_state === 'open' || ps?.reachable === false) {
    return 'bg-rose-500';
  }
  if (ps?.mode === 'live' || ps?.reachable === true) {
    return 'bg-emerald-500';
  }
  return 'bg-amber-500';
});

const syncedAtLabel = computed(() => {
  if (!props.syncedAt) return '';
  try {
    return new Date(props.syncedAt).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
  } catch {
    return '';
  }
});
</script>
