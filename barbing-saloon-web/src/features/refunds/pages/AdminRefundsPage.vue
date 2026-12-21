<template>
  <component :is="layoutComponent">
    <div class="space-y-6 p-4 sm:p-6 max-w-[1600px] mx-auto">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-amber-600 dark:text-amber-400">
            {{ isSuperAdminPortal ? 'Super Admin · Revenue Governance' : 'Admin · Financial Controls' }}
          </p>
          <h1 class="text-2xl font-bold text-zinc-900 dark:text-white">Refunds &amp; Cancellation Policy</h1>
          <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Manage refund tiers, Paystack reversals, compassionate requests, and manual bank payouts.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <RouterLink
            v-if="isSuperAdminPortal"
            to="/superadmin/operations"
            class="rounded-lg border border-indigo-500/35 bg-indigo-500/10 px-3 py-2 text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:bg-indigo-600 hover:text-white transition"
          >
            Operations Center
          </RouterLink>
          <RouterLink
            :to="isSuperAdminPortal ? '/superadmin/payments?tab=webhooks' : '/admin/payments?tab=webhooks'"
            class="rounded-lg border border-zinc-300 px-3 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800"
          >
            Webhook Events
          </RouterLink>
          <button
            type="button"
            class="rounded-lg border border-zinc-300 px-3 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800 cursor-pointer"
            @click="exportCsv"
          >
            Export CSV
          </button>
          <button
            type="button"
            class="rounded-lg border border-zinc-300 px-3.5 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800 cursor-pointer"
            @click="loadAll(true)"
          >
            Refresh
          </button>
        </div>
      </div>

      <!-- Clickable KPI Strip -->
      <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
        <button
          v-for="card in kpiCards"
          :key="card.key"
          type="button"
          class="rounded-xl border border-zinc-200 bg-white p-4 text-left transition hover:border-amber-500/50 dark:border-zinc-800 dark:bg-zinc-900 cursor-pointer"
          :class="card.filterStatus && statusFilter === card.filterStatus ? 'ring-2 ring-amber-500/60' : ''"
          @click="card.filterStatus && onStatusChange(card.filterStatus)"
        >
          <p class="text-[11px] font-medium uppercase text-zinc-500">{{ card.label }}</p>
          <p class="mt-1 text-2xl font-bold tabular-nums" :class="card.valueClass">{{ card.value }}</p>
          <p v-if="card.sub" class="mt-0.5 text-[10px] text-zinc-400">{{ card.sub }}</p>
        </button>
      </div>

      <PaystackRefundReadinessCard
        :status="paystackStatus"
        :loading="loadingPaystack"
        :syncing-all="syncingAll"
        :bank-details-route="isSuperAdminPortal ? '/superadmin/bank-details' : '/admin/bank-details'"
        @refresh="fetchPaystackStatus(true)"
        @sync-all="syncAllPaystack"
      />

      <RefundPolicyForm :policy="policy" :saving="savingPolicy" @save="savePolicy" />

      <RefundQueueTable
        :refunds="refunds"
        :loading="loading"
        :acting-id="actingId"
        :syncing-id="syncingId"
        :status-filter="statusFilter"
        :type-filter="typeFilter"
        :channel-filter="channelFilter"
        :search="searchQuery"
        :meta="meta"
        @update:status-filter="onStatusChange"
        @update:type-filter="onTypeChange"
        @update:channel-filter="onChannelChange"
        @update:search="onSearchChange"
        @page="fetchRefunds"
        @review="openModal($event, 'review')"
        @complete-manual="openModal($event, 'manual')"
        @sync-paystack="handleSyncSingle"
        @retry-paystack="handleRetryPaystack"
        @view-evidence="viewEvidence"
      />

      <RefundDecisionModal
        :refund="modalRefund"
        :mode="modalMode"
        :submitting="actingId !== null"
        :paystack-status="paystackStatus"
        :auto-execute-paystack="Boolean(policy.refund_auto_execute_paystack)"
        @close="modalRefund = null"
        @submit-decision="handleDecision"
        @submit-manual="handleManualComplete"
      />
    </div>
  </component>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, RouterLink } from 'vue-router'
import AdminLayout from '@/portals/admin/layouts/AdminLayout.vue'
import SuperAdminLayout from '@/portals/superadmin/layouts/SuperAdminLayout.vue'
import { refundApi } from '../api/refundApi'
import { useAdminRefunds } from '../composables/useAdminRefunds'
import PaystackRefundReadinessCard from '../components/PaystackRefundReadinessCard.vue'
import RefundPolicyForm from '../components/RefundPolicyForm.vue'
import RefundQueueTable from '../components/RefundQueueTable.vue'
import RefundDecisionModal from '../components/RefundDecisionModal.vue'
import { useToast } from '@/core/composables/useToast'

const route = useRoute()
const toast = useToast()
const isSuperAdminPortal = computed(() => route.path.startsWith('/superadmin'))
const layoutComponent = computed(() => (isSuperAdminPortal.value ? SuperAdminLayout : AdminLayout))

const {
  refunds,
  stats,
  meta,
  policy,
  paystackStatus,
  loadingPaystack,
  syncingAll,
  syncingId,
  loading,
  savingPolicy,
  actingId,
  statusFilter,
  typeFilter,
  channelFilter,
  searchQuery,
  fetchRefunds,
  fetchPaystackStatus,
  loadAll,
  savePolicy,
  decideRefund,
  completeManual,
  syncSinglePaystack,
  syncAllPaystack,
  retryPaystack,
} = useAdminRefunds()

const modalRefund = ref(null)
const modalMode = ref('review')

const kpiCards = computed(() => [
  {
    key: 'pending',
    label: 'Pending Review',
    value: stats.value.pending ?? 0,
    sub: 'Awaiting decision',
    valueClass: 'text-amber-600',
    filterStatus: 'pending',
  },
  {
    key: 'paystack_processing',
    label: 'Paystack Processing',
    value: stats.value.paystack_processing ?? 0,
    sub: `${stats.value.paystack_queued ?? 0} queued`,
    valueClass: 'text-sky-600',
    filterStatus: 'paystack_processing',
  },
  {
    key: 'manual_queue',
    label: 'Manual Queue',
    value: stats.value.manual_queue ?? stats.value.processing ?? 0,
    sub: 'Bank transfer payout',
    valueClass: 'text-indigo-600',
    filterStatus: 'manual_queue',
  },
  {
    key: 'failed_overdue',
    label: 'Failed / Overdue',
    value: (stats.value.failed ?? 0) + (stats.value.overdue_sla ?? 0),
    sub: `${stats.value.failed ?? 0} failed · ${stats.value.overdue_sla ?? 0} overdue`,
    valueClass: 'text-rose-600',
    filterStatus: (stats.value.failed ?? 0) > 0 ? 'failed' : 'overdue',
  },
  {
    key: 'completed',
    label: 'Completed',
    value: stats.value.completed ?? 0,
    sub: `${stats.value.rejected ?? 0} declined`,
    valueClass: 'text-emerald-600',
    filterStatus: 'completed',
  },
  {
    key: 'total_refunded',
    label: 'Total Refunded',
    value: `₦${Math.round((stats.value.total_refunded_minor || 0) / 100).toLocaleString()}`,
    sub: `Pending: ₦${Math.round((stats.value.pending_amount_minor || 0) / 100).toLocaleString()}`,
    valueClass: 'text-zinc-900 dark:text-white',
    filterStatus: 'all',
  },
])

onMounted(() => loadAll(false))

function onStatusChange(value) {
  statusFilter.value = value
  fetchRefunds(1)
}

function onTypeChange(value) {
  typeFilter.value = value
  fetchRefunds(1)
}

function onChannelChange(value) {
  channelFilter.value = value
  fetchRefunds(1)
}

function onSearchChange(value) {
  searchQuery.value = value
  fetchRefunds(1)
}

function openModal(item, mode) {
  modalRefund.value = item
  modalMode.value = mode
}

async function handleDecision(payload) {
  if (!modalRefund.value) return
  const ok = await decideRefund(modalRefund.value.id, payload)
  if (ok) modalRefund.value = null
}

async function handleManualComplete(payload) {
  if (!modalRefund.value) return
  const ok = await completeManual(modalRefund.value.id, payload)
  if (ok) modalRefund.value = null
}

async function handleSyncSingle(item) {
  await syncSinglePaystack(item.id)
}

async function handleRetryPaystack(item) {
  await retryPaystack(item.id)
}

function exportCsv() {
  if (!refunds.value.length) {
    toast.error('No refund rows to export.')
    return
  }
  const headers = ['ID', 'Booking Ref', 'Customer', 'Channel', 'Type', 'Paid (NGN)', 'Refund (NGN)', 'Status', 'Gateway Status', 'Gateway Ref', 'Created At']
  const rows = refunds.value.map((r) => [
    r.id,
    r.appointment?.booking_reference || '',
    r.customer?.name || '',
    r.channel || (r.payment?.provider || 'manual'),
    r.type || '',
    r.original_amount ?? 0,
    r.refund_amount ?? 0,
    r.status || '',
    r.gateway_status || '',
    r.gateway_refund_ref || '',
    r.created_at || '',
  ])
  const csv = [headers, ...rows]
    .map((line) => line.map((cell) => `"${String(cell).replace(/"/g, '""')}"`).join(','))
    .join('\n')

  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' })
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = `candycutz-refunds-${new Date().toISOString().slice(0, 10)}.csv`
  link.click()
  setTimeout(() => URL.revokeObjectURL(url), 5000)
}

async function viewEvidence(item) {
  try {
    const blob = await refundApi.fetchEvidenceBlob(item.id)
    const url = URL.createObjectURL(blob)
    window.open(url, '_blank', 'noopener,noreferrer')
    setTimeout(() => URL.revokeObjectURL(url), 60000)
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Unable to load supporting evidence.')
  }
}
</script>
