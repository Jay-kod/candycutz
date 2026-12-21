<template>
  <component :is="layoutComponent">
    <div class="max-w-7xl mx-auto p-4 sm:p-6 space-y-6 animate-fade-in">
      <!-- Page Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <p class="text-[11px] font-mono uppercase tracking-widest text-admin font-bold">Live Financial Operations</p>
          <h1 class="text-2xl sm:text-3xl font-bold text-theme-text">Payments &amp; Refunds Monitor</h1>
          <p class="text-xs sm:text-sm text-theme-text-muted mt-0.5">
            Live Paystack verification, manual transfer review, walk-in cash/POS ledger, and refund reconciliation.
          </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <RouterLink
            :to="isSuperAdminPortal ? '/superadmin/bank-details' : '/admin/bank-details'"
            class="rounded-xl border border-theme-border bg-theme-surface hover:bg-theme-surface-hover px-3.5 py-2 text-xs font-semibold text-theme-text"
          >
            Bank &amp; Keys Setup
          </RouterLink>
          <RouterLink
            :to="isSuperAdminPortal ? '/superadmin/refunds' : '/admin/refunds'"
            class="rounded-xl border border-theme-border bg-theme-surface hover:bg-theme-surface-hover px-3.5 py-2 text-xs font-semibold text-theme-text"
          >
            Refund Policy Rules
          </RouterLink>
        </div>
      </div>

      <!-- Connection & Gateway Health -->
      <FinanceConnectionBar
        :connections="overview.connections"
        :synced-at="overview.synced_at"
        :probing="probingGateway"
        :reconciling="reconciling"
        @probe="fetchOverview(true, true)"
        @reconcile="reconcileAllPending"
      />

      <!-- Canonical KPIs & Queue Quick Filters -->
      <FinanceKpiGrid
        :kpis="overview.kpis"
        :queues="overview.queues"
        :outcomes="overview.outcomes || {}"
        @quick-filter="applyQuickFilter"
      />

      <!-- Navigation Tabs -->
      <div class="flex flex-wrap items-center gap-2 border-b border-theme-border pb-3">
        <button
          v-for="tab in tabs"
          :key="tab.id"
          type="button"
          @click="switchTab(tab.id)"
          class="rounded-xl px-4 py-2 text-xs font-bold transition-all cursor-pointer flex items-center gap-2"
          :class="activeTab === tab.id
            ? 'bg-admin text-white shadow-sm'
            : 'bg-theme-surface border border-theme-border text-theme-text-muted hover:text-theme-text'"
        >
          <span>{{ tab.label }}</span>
          <span
            v-if="tab.badge > 0"
            class="rounded-full px-1.5 py-0.2 text-[10px] font-mono"
            :class="activeTab === tab.id ? 'bg-white/20 text-white' : 'bg-admin/15 text-admin'"
          >
            {{ tab.badge }}
          </span>
        </button>
      </div>

      <!-- Tab 1 & Tab 2: Live Payments Ledger / Transfer Queue -->
      <PaymentsLedgerTab
        v-if="activeTab === 'ledger' || activeTab === 'transfers'"
        :payments="payments"
        :meta="paymentsMeta"
        :filters="filters"
        :outcomes="overview.outcomes || {}"
        :loading="loadingPayments"
        :acting-id="actingPaymentId"
        :lock-status="activeTab === 'transfers'"
        @update:filter="onLedgerFilter"
        @refresh="refreshAll(false)"
        @inspect="openPaymentDetail"
        @verify="verifyPayment"
        @sync="syncWithGateway"
        @page="fetchPayments"
      />

      <!-- Tab 3: Refunds & Payouts Queue (synced with RefundRequest backend) -->
      <RefundQueueTable
        v-else-if="activeTab === 'refunds'"
        :refunds="refunds"
        :loading="loadingRefunds"
        :acting-id="actingRefundId"
        :syncing-id="syncingRefundId"
        :status-filter="refundStatusFilter"
        :type-filter="refundTypeFilter"
        :channel-filter="refundChannelFilter"
        :search="refundSearch"
        :meta="refundsMeta"
        @update:status-filter="onRefundStatusChange"
        @update:type-filter="onRefundTypeChange"
        @update:channel-filter="onRefundChannelChange"
        @update:search="onRefundSearchChange"
        @page="fetchRefunds"
        @review="openRefundModal($event, 'review')"
        @complete-manual="openRefundModal($event, 'manual')"
        @sync-paystack="handleSyncPaystackRefund"
        @retry-paystack="handleRetryPaystackRefund"
        @view-evidence="viewRefundEvidence"
      />

      <!-- Tab 4: Gateway Webhooks -->
      <WebhookEventsTab
        v-else-if="activeTab === 'webhooks'"
        :webhooks="webhooks"
        :loading="loadingWebhooks"
        :replaying-id="replayingWebhookId"
        :status-filter="webhookFilterStatus"
        @update:status-filter="webhookFilterStatus = $event; fetchWebhooks(1)"
        @refresh="fetchWebhooks(webhooksMeta.current_page)"
        @replay="replayWebhook"
      />

      <!-- Payment Detail Side Drawer -->
      <PaymentDetailDrawer
        :payment="selectedPayment"
        :barbers="barbers"
        :acting-id="actingPaymentId"
        @close="selectedPayment = null"
        @verify="verifyPayment"
        @reject="rejectPayment($event.id, $event.reason)"
        @sync="syncWithGateway"
        @refund="handleMonitorRefund"
        @reassign-barber="reassignPaymentBarber($event.id, $event.barberId)"
      />

      <!-- Refund Decision Modal -->
      <RefundDecisionModal
        :refund="modalRefund"
        :mode="modalMode"
        :submitting="actingRefundId !== null"
        @close="modalRefund = null"
        @submit-decision="handleRefundDecision"
        @submit-manual="handleRefundManual"
      />
    </div>
  </component>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute, RouterLink } from 'vue-router';
import AdminLayout from '@/portals/admin/layouts/AdminLayout.vue';
import SuperAdminLayout from '@/portals/superadmin/layouts/SuperAdminLayout.vue';
import { useFinanceMonitor } from '../composables/useFinanceMonitor';
import FinanceConnectionBar from '../components/FinanceConnectionBar.vue';
import FinanceKpiGrid from '../components/FinanceKpiGrid.vue';
import PaymentsLedgerTab from '../components/PaymentsLedgerTab.vue';
import PaymentDetailDrawer from '../components/PaymentDetailDrawer.vue';
import WebhookEventsTab from '../components/WebhookEventsTab.vue';
import { useAdminRefunds } from '@/features/refunds/composables/useAdminRefunds';
import { refundApi } from '@/features/refunds/api/refundApi';
import RefundQueueTable from '@/features/refunds/components/RefundQueueTable.vue';
import RefundDecisionModal from '@/features/refunds/components/RefundDecisionModal.vue';
import { useToast } from '@/core/composables/useToast';

const route = useRoute();
const toast = useToast();
const isSuperAdminPortal = computed(() => route.path.startsWith('/superadmin'));
const layoutComponent = computed(() => (isSuperAdminPortal.value ? SuperAdminLayout : AdminLayout));

const {
  loadingPayments,
  loadingWebhooks,
  probingGateway,
  reconciling,
  actingPaymentId,
  replayingWebhookId,
  overview,
  payments,
  paymentsMeta,
  webhooks,
  webhooksMeta,
  barbers,
  selectedPayment,
  filters,
  webhookFilterStatus,
  fetchOverview,
  fetchPayments,
  fetchWebhooks,
  openPaymentDetail,
  refreshAll,
  verifyPayment,
  rejectPayment,
  syncWithGateway,
  reconcileAllPending,
  refundFromMonitor,
  reassignPaymentBarber,
  replayWebhook,
} = useFinanceMonitor();

const {
  refunds,
  meta: refundsMeta,
  loading: loadingRefunds,
  actingId: actingRefundId,
  syncingId: syncingRefundId,
  statusFilter: refundStatusFilter,
  typeFilter: refundTypeFilter,
  channelFilter: refundChannelFilter,
  searchQuery: refundSearch,
  fetchRefunds,
  decideRefund,
  completeManual,
  syncSinglePaystack,
  retryPaystack,
} = useAdminRefunds();

const activeTab = ref('ledger');
const modalRefund = ref(null);
const modalMode = ref('review');

const tabs = computed(() => [
  { id: 'ledger', label: 'Live Payments Ledger', badge: 0 },
  { id: 'transfers', label: 'Transfer Queue', badge: overview.value.queues?.awaiting_verification || 0 },
  { id: 'refunds', label: 'Refunds & Payouts', badge: (overview.value.queues?.pending_refunds || 0) + (overview.value.queues?.processing_manual_refunds || 0) },
  { id: 'webhooks', label: 'Gateway Webhooks', badge: overview.value.queues?.failed_webhooks || 0 },
]);

function switchTab(tabId) {
  activeTab.value = tabId;
  if (tabId === 'transfers') {
    filters.value.status = 'awaiting_review';
    fetchPayments(1);
  } else if (tabId === 'ledger') {
    if (filters.value.status === 'awaiting_review') filters.value.status = '';
    fetchPayments(1);
  } else if (tabId === 'refunds') {
    fetchRefunds(1);
  } else if (tabId === 'webhooks') {
    fetchWebhooks(1);
  }
}

function applyQuickFilter({ tab, status, outcome }) {
  activeTab.value = tab;
  if (tab === 'refunds') {
    refundStatusFilter.value = status || 'all';
    fetchRefunds(1);
  } else if (tab === 'webhooks') {
    webhookFilterStatus.value = status || '';
    fetchWebhooks(1);
  } else {
    filters.value.status = status || '';
    filters.value.outcome = outcome || '';
    fetchPayments(1);
  }
}

function onLedgerFilter({ key, value }) {
  filters.value[key] = value;
  fetchPayments(1);
}

function onRefundStatusChange(val) {
  refundStatusFilter.value = val;
  fetchRefunds(1);
}

function onRefundTypeChange(val) {
  refundTypeFilter.value = val;
  fetchRefunds(1);
}

function onRefundChannelChange(val) {
  refundChannelFilter.value = val;
  fetchRefunds(1);
}

function onRefundSearchChange(val) {
  refundSearch.value = val;
  fetchRefunds(1);
}

async function handleSyncPaystackRefund(item) {
  const ok = await syncSinglePaystack(item.id);
  if (ok) await refreshAll(false);
}

async function handleRetryPaystackRefund(item) {
  const ok = await retryPaystack(item.id);
  if (ok) await refreshAll(false);
}

function openRefundModal(refund, mode) {
  modalRefund.value = refund;
  modalMode.value = mode;
}

async function handleRefundDecision(payload) {
  if (!modalRefund.value) return;
  const ok = await decideRefund(modalRefund.value.id, payload);
  if (ok) {
    modalRefund.value = null;
    await refreshAll(false);
  }
}

async function handleRefundManual(payload) {
  if (!modalRefund.value) return;
  const ok = await completeManual(modalRefund.value.id, payload);
  if (ok) {
    modalRefund.value = null;
    await refreshAll(false);
  }
}

async function handleMonitorRefund({ id, payload }) {
  await refundFromMonitor(id, payload);
}

async function viewRefundEvidence(refund) {
  try {
    const blob = await refundApi.fetchEvidenceBlob(refund.id);
    const url = URL.createObjectURL(blob);
    window.open(url, '_blank', 'noopener');
    setTimeout(() => URL.revokeObjectURL(url), 60000);
  } catch {
    toast.error('Could not load encrypted evidence document.');
  }
}

onMounted(() => {
  const queryTab = typeof route.query?.tab === 'string' ? route.query.tab : '';
  const queryStatus = typeof route.query?.status === 'string' ? route.query.status : '';
  const validTabs = ['ledger', 'transfers', 'refunds', 'webhooks'];

  fetchRefunds(1);

  if (validTabs.includes(queryTab)) {
    if (queryTab === 'webhooks' && queryStatus === 'failed') {
      webhookFilterStatus.value = 'failed';
    }
    switchTab(queryTab);
  }
});
</script>
