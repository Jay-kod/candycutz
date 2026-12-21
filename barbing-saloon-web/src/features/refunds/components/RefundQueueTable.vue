<template>
  <div class="overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
    <div class="space-y-3 border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="text-base font-bold text-zinc-900 dark:text-white">Refund Requests Queue</h2>
          <p class="text-xs text-zinc-500 dark:text-zinc-400">Review claims, sync Paystack settlement states, retry failed reversals, and complete manual bank transfers.</p>
        </div>

        <div class="flex flex-wrap items-center gap-1.5">
          <button
            v-for="ch in channelTabs"
            :key="ch.value"
            type="button"
            class="rounded-lg border px-2.5 py-1 text-[11px] font-semibold transition cursor-pointer"
            :class="channelFilter === ch.value
              ? 'border-amber-500 bg-amber-600 text-white'
              : 'border-zinc-300 text-zinc-600 hover:text-zinc-900 dark:border-zinc-700 dark:text-zinc-300'"
            @click="$emit('update:channelFilter', ch.value)"
          >
            {{ ch.label }}
          </button>
        </div>
      </div>

      <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
        <input
          v-model="localSearch"
          type="search"
          placeholder="Search booking ref, customer, email, or Paystack ref..."
          class="flex-1 rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-xs text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
        />
        <select
          :value="statusFilter"
          class="rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-xs text-zinc-800 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
          @change="$emit('update:statusFilter', $event.target.value)"
        >
          <option value="all">All Statuses</option>
          <option value="pending">Pending Review</option>
          <option value="paystack_processing">Paystack Processing</option>
          <option value="paystack_queued">Paystack Queued</option>
          <option value="manual_queue">Manual Transfer Queue</option>
          <option value="processing">All Processing</option>
          <option value="overdue">SLA Overdue</option>
          <option value="completed">Completed</option>
          <option value="rejected">Rejected</option>
          <option value="failed">Failed</option>
        </select>
        <select
          :value="typeFilter"
          class="rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-xs text-zinc-800 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
          @change="$emit('update:typeFilter', $event.target.value)"
        >
          <option value="all">All Types</option>
          <option value="standard">Time-Based Standard</option>
          <option value="compassionate">Compassionate (Illness / Emergency)</option>
          <option value="no_show_dispute">No-Show Appeal Refund</option>
          <option value="barber_cancelled">Barber / Salon Cancelled</option>
        </select>
      </div>
    </div>

    <div v-if="loading" class="p-8 text-center text-sm text-zinc-500">Loading refund requests...</div>
    <div v-else-if="!refunds.length" class="p-8 text-center text-sm text-zinc-500">No refund requests match the selected filters.</div>

    <div v-else class="overflow-x-auto">
      <table class="min-w-full divide-y divide-zinc-200 text-left text-xs dark:divide-zinc-800">
        <thead class="bg-zinc-50 text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:bg-zinc-950 dark:text-zinc-400">
          <tr>
            <th class="px-4 py-3">Booking</th>
            <th class="px-4 py-3">Customer</th>
            <th class="px-4 py-3">Type &amp; Reason</th>
            <th class="px-4 py-3">Barber Note</th>
            <th class="px-4 py-3">Channel &amp; Amount</th>
            <th class="px-4 py-3">Status &amp; SLA</th>
            <th class="px-4 py-3 text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
          <tr
            v-for="item in refunds"
            :key="item.id"
            class="hover:bg-zinc-50/70 dark:hover:bg-zinc-800/40"
            :class="item.is_overdue ? 'bg-rose-500/[0.03]' : ''"
          >
            <td class="px-4 py-3">
              <p class="font-semibold text-zinc-900 dark:text-white">{{ item.appointment?.booking_reference || `#${item.appointment_id}` }}</p>
              <p class="text-[11px] text-zinc-500">{{ item.appointment?.service_name || 'Service' }}</p>
            </td>
            <td class="px-4 py-3">
              <p class="font-medium text-zinc-900 dark:text-white">{{ item.customer?.name || 'Client' }}</p>
              <p class="text-[11px] text-zinc-500">{{ item.customer?.email || '' }}</p>
            </td>
            <td class="px-4 py-3">
              <span class="inline-block rounded-full bg-zinc-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                {{ item.type }} • {{ item.reason_category }}
              </span>
              <p v-if="item.reason_text" class="mt-1 max-w-xs truncate text-[11px] text-zinc-600 dark:text-zinc-400" :title="item.reason_text">
                {{ item.reason_text }}
              </p>
              <button
                v-if="item.has_evidence"
                type="button"
                class="mt-1 text-[11px] font-medium text-amber-600 underline hover:text-amber-700 cursor-pointer"
                @click="$emit('view-evidence', item)"
              >
                View supporting evidence
              </button>
            </td>
            <td class="px-4 py-3">
              <template v-if="item.barber_recommendation">
                <span :class="recommendationClass(item.barber_recommendation)" class="inline-block rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase">
                  {{ formatRecommendation(item.barber_recommendation) }}
                </span>
                <p v-if="item.barber_note" class="mt-1 max-w-[180px] truncate text-[11px] text-zinc-600 dark:text-zinc-400" :title="item.barber_note">
                  {{ item.barber_note }}
                </p>
              </template>
              <span v-else-if="item.status === 'pending'" class="text-[11px] italic text-zinc-400">
                Awaiting barber note
              </span>
              <span v-else class="text-[11px] text-zinc-400">—</span>
            </td>
            <td class="px-4 py-3">
              <p class="font-semibold text-zinc-900 dark:text-white">₦{{ Number(item.refund_amount || 0).toLocaleString() }} ({{ item.refund_percentage }}%)</p>
              <p class="text-[11px] text-zinc-500">Paid: ₦{{ Number(item.original_amount || 0).toLocaleString() }}</p>
              <p v-if="Number(item.gateway_fee || 0) > 0" class="text-[10px] text-zinc-400">Fee: ₦{{ Number(item.gateway_fee || 0).toLocaleString() }}</p>
              <span
                class="mt-1 inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase"
                :class="isPaystackItem(item)
                  ? 'bg-sky-500/10 text-sky-700 dark:text-sky-300'
                  : 'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300'"
              >
                {{ isPaystackItem(item) ? 'Paystack' : 'Manual Bank' }}
              </span>
              <p
                v-if="!isPaystackItem(item)"
                class="mt-0.5 text-[10px]"
                :class="item.has_payout_details ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400'"
              >
                {{ item.has_payout_details ? `Bank: ${item.payout_bank_name}` : 'No customer bank yet' }}
              </p>
            </td>
            <td class="px-4 py-3">
              <div class="flex flex-wrap items-center gap-1">
                <span :class="badgeClass(item.status)" class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold capitalize">
                  {{ item.status }}
                </span>
                <span
                  v-if="item.is_overdue"
                  class="rounded-full bg-rose-600 px-2 py-0.5 text-[9px] font-bold uppercase text-white"
                >
                  SLA Overdue
                </span>
              </div>
              <p v-if="item.gateway_status" class="mt-0.5 text-[10px] uppercase text-zinc-500">{{ item.gateway_status }}</p>
              <p v-if="item.sla_deadline_at && ['pending', 'approved', 'processing'].includes(item.status)" class="mt-0.5 text-[10px] text-zinc-500">
                SLA: {{ new Date(item.sla_deadline_at).toLocaleDateString() }}
              </p>
              <p v-if="item.gateway_refund_ref" class="mt-1 font-mono text-[10px] text-zinc-400">{{ item.gateway_refund_ref }}</p>
            </td>
            <td class="px-4 py-3 text-right">
              <div class="inline-flex flex-wrap justify-end gap-1.5">
                <button
                  v-if="item.can_decide"
                  type="button"
                  :disabled="actingId === item.id"
                  class="rounded-md bg-amber-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-amber-700 disabled:opacity-50 cursor-pointer"
                  @click="$emit('review', item)"
                >
                  Review
                </button>
                <button
                  v-if="item.can_sync_paystack"
                  type="button"
                  :disabled="syncingId === item.id"
                  class="rounded-md bg-sky-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-sky-700 disabled:opacity-50 cursor-pointer"
                  @click="$emit('sync-paystack', item)"
                >
                  {{ syncingId === item.id ? 'Syncing…' : 'Sync Paystack' }}
                </button>
                <button
                  v-if="item.can_retry_paystack"
                  type="button"
                  :disabled="actingId === item.id"
                  class="rounded-md bg-indigo-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-indigo-700 disabled:opacity-50 cursor-pointer"
                  @click="$emit('retry-paystack', item)"
                >
                  {{ item.status === 'approved' ? 'Send via Paystack' : 'Retry Paystack' }}
                </button>
                <button
                  v-if="item.can_complete_manual"
                  type="button"
                  :disabled="actingId === item.id"
                  class="rounded-md bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700 disabled:opacity-50 cursor-pointer"
                  @click="$emit('complete-manual', item)"
                >
                  Mark Transferred
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div
      v-if="meta && meta.last_page > 1"
      class="flex items-center justify-between border-t border-zinc-200 px-5 py-3 text-xs text-zinc-500 dark:border-zinc-800 dark:text-zinc-400"
    >
      <span>Page {{ meta.current_page }} of {{ meta.last_page }} ({{ meta.total }} total)</span>
      <div class="flex gap-2">
        <button
          type="button"
          :disabled="meta.current_page <= 1"
          class="rounded-lg border border-zinc-300 px-3 py-1 font-semibold text-zinc-700 disabled:opacity-40 dark:border-zinc-700 dark:text-zinc-200 cursor-pointer"
          @click="$emit('page', meta.current_page - 1)"
        >
          Previous
        </button>
        <button
          type="button"
          :disabled="meta.current_page >= meta.last_page"
          class="rounded-lg border border-zinc-300 px-3 py-1 font-semibold text-zinc-700 disabled:opacity-40 dark:border-zinc-700 dark:text-zinc-200 cursor-pointer"
          @click="$emit('page', meta.current_page + 1)"
        >
          Next
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, watch, onUnmounted } from 'vue'

const props = defineProps({
  refunds: { type: Array, required: true },
  loading: { type: Boolean, default: false },
  actingId: { type: Number, default: null },
  syncingId: { type: Number, default: null },
  statusFilter: { type: String, default: 'all' },
  typeFilter: { type: String, default: 'all' },
  channelFilter: { type: String, default: 'all' },
  search: { type: String, default: '' },
  meta: { type: Object, default: () => ({ current_page: 1, last_page: 1, total: 0 }) },
})

const emit = defineEmits([
  'update:statusFilter',
  'update:typeFilter',
  'update:channelFilter',
  'update:search',
  'page',
  'review',
  'complete-manual',
  'sync-paystack',
  'retry-paystack',
  'view-evidence',
])

const channelTabs = [
  { value: 'all', label: 'All Channels' },
  { value: 'paystack', label: 'Paystack' },
  { value: 'manual', label: 'Manual Bank' },
]

const localSearch = ref(props.search || '')
let debounceTimer = null

watch(
  () => props.search,
  (val) => {
    if (val !== localSearch.value) localSearch.value = val || ''
  }
)

watch(localSearch, (val) => {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => {
    emit('update:search', val)
  }, 300)
})

onUnmounted(() => {
  clearTimeout(debounceTimer)
})

function isPaystackItem(item) {
  if (typeof item?.is_paystack === 'boolean') return item.is_paystack
  const provider = String(item?.payment?.provider || 'manual_transfer').toLowerCase()
  return provider === 'paystack'
}

function formatRecommendation(rec) {
  return String(rec || '').replace(/_/g, ' ')
}

function recommendationClass(rec) {
  if (rec === 'confirm_refund') return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300'
  if (rec === 'dispute') return 'bg-rose-100 text-rose-800 dark:bg-rose-950/50 dark:text-rose-300'
  return 'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300'
}

function badgeClass(status) {
  switch (status) {
    case 'completed':
      return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300'
    case 'processing':
      return 'bg-sky-100 text-sky-800 dark:bg-sky-950/50 dark:text-sky-300'
    case 'approved':
      return 'bg-indigo-100 text-indigo-800 dark:bg-indigo-950/50 dark:text-indigo-300'
    case 'pending':
      return 'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300'
    case 'rejected':
    case 'failed':
      return 'bg-rose-100 text-rose-800 dark:bg-rose-950/50 dark:text-rose-300'
    default:
      return 'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300'
  }
}
</script>
