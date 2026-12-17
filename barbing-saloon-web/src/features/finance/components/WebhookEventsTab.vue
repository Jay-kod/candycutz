<template>
  <div class="rounded-2xl border border-theme-border bg-theme-surface shadow-sm overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 p-4 border-b border-theme-border">
      <div>
        <h3 class="text-sm font-bold text-theme-text">Paystack &amp; Gateway Webhook Log</h3>
        <p class="text-xs text-theme-text-muted">Signature-verified charge and refund webhook deliveries with 1-click replay.</p>
      </div>
      <div class="flex items-center gap-2">
        <select
          :value="statusFilter"
          @change="$emit('update:statusFilter', $event.target.value)"
          class="rounded-xl border border-theme-border bg-theme-bg px-3 py-2 text-xs text-theme-text"
        >
          <option value="">All Statuses</option>
          <option value="processed">Processed</option>
          <option value="failed">Failed</option>
          <option value="received">Received</option>
        </select>
        <button
          type="button"
          @click="$emit('refresh')"
          class="rounded-xl border border-theme-border bg-theme-bg hover:bg-theme-surface-hover px-3 py-2 text-xs font-semibold text-theme-text cursor-pointer"
        >
          Refresh
        </button>
      </div>
    </div>

    <div v-if="loading" class="p-8 text-center text-xs text-theme-text-muted">Loading webhook stream...</div>
    <div v-else-if="webhooks.length === 0" class="p-8 text-center text-xs text-theme-text-muted">
      No webhook events match this filter yet.
    </div>

    <div v-else class="overflow-x-auto">
      <table class="min-w-full divide-y divide-theme-border text-xs">
        <thead class="bg-theme-bg text-[10px] uppercase tracking-wider text-theme-text-muted">
          <tr>
            <th class="px-4 py-3 text-left font-bold">Event</th>
            <th class="px-4 py-3 text-left font-bold">Signature</th>
            <th class="px-4 py-3 text-left font-bold">Status</th>
            <th class="px-4 py-3 text-left font-bold">Received</th>
            <th class="px-4 py-3 text-right font-bold">Action</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-theme-border">
          <tr v-for="ev in webhooks" :key="ev.id" class="hover:bg-theme-surface-hover">
            <td class="px-4 py-3 font-mono font-semibold text-theme-text">
              <div>{{ ev.event }}</div>
              <div class="text-[10px] text-theme-text-muted truncate max-w-[220px]">{{ ev.provider_event_key }}</div>
            </td>
            <td class="px-4 py-3">
              <span
                class="inline-flex rounded-lg px-2 py-0.5 text-[10px] font-bold"
                :class="ev.signature_valid ? 'bg-emerald-500/15 text-emerald-500' : 'bg-rose-500/15 text-rose-500'"
              >
                {{ ev.signature_valid ? 'HMAC Valid' : 'Invalid' }}
              </span>
            </td>
            <td class="px-4 py-3">
              <span
                class="inline-flex rounded-lg px-2 py-0.5 text-[10px] font-bold uppercase"
                :class="ev.status === 'processed'
                  ? 'bg-emerald-500/15 text-emerald-500'
                  : ev.status === 'failed'
                  ? 'bg-rose-500/15 text-rose-500'
                  : 'bg-amber-500/15 text-amber-500'"
              >
                {{ ev.status }}
              </span>
              <p v-if="ev.error" class="mt-0.5 text-[10px] text-rose-500 truncate max-w-[240px]">{{ ev.error }}</p>
            </td>
            <td class="px-4 py-3 font-mono text-theme-text-muted">
              {{ ev.received_at ? new Date(ev.received_at).toLocaleString() : '—' }}
            </td>
            <td class="px-4 py-3 text-right">
              <button
                type="button"
                :disabled="replayingId === ev.id"
                @click="$emit('replay', ev.id)"
                class="rounded-lg border border-admin/40 bg-admin/10 hover:bg-admin/20 px-2.5 py-1 text-[11px] font-bold text-admin cursor-pointer disabled:opacity-50"
              >
                {{ replayingId === ev.id ? 'Replaying...' : 'Replay' }}
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup>
defineProps({
  webhooks: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  replayingId: { type: [Number, String], default: null },
  statusFilter: { type: String, default: '' },
});

defineEmits(['update:statusFilter', 'refresh', 'replay']);
</script>
