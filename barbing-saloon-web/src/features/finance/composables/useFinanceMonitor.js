import { ref, onMounted, onUnmounted } from 'vue';
import { financeApi } from '../api/financeApi';
import { useToast } from '@/core/composables/useToast';

export function useFinanceMonitor() {
  const toast = useToast();

  const loadingOverview = ref(true);
  const loadingPayments = ref(false);
  const loadingWebhooks = ref(false);
  const probingGateway = ref(false);
  const reconciling = ref(false);
  const actingPaymentId = ref(null);
  const replayingWebhookId = ref(null);

  const overview = ref({
    connections: {
      database: { status: 'connected', latency_ms: 0 },
      paystack: { configured: false, mode: 'unconfigured', circuit_state: 'closed', reachable: null, latency_ms: null, balance_ngn: null, status_label: 'Checking...' },
      webhooks: { failed_count: 0, processed_24h: 0, last_received_at: null },
      manual_transfer_auto_confirm: false,
    },
    kpis: {
      gross_collected: 0,
      gateway_fees: 0,
      service_principal: 0,
      total_refunded: 0,
      pending_refund_amount: 0,
      net_salon_revenue: 0,
      walk_in_revenue: 0,
      online_revenue: 0,
    },
    queues: {
      awaiting_verification: 0,
      pending_gateway: 0,
      pending_refunds: 0,
      processing_manual_refunds: 0,
      processing_gateway_refunds: 0,
      failed_webhooks: 0,
      unpaid_walk_ins_today: 0,
    },
    outcomes: {
      session_completed: 0,
      scheduled_clean: 0,
      has_issue: 0,
      refunded: 0,
    },
    synced_at: null,
  });

  const payments = ref([]);
  const paymentsMeta = ref({ current_page: 1, last_page: 1, total: 0 });
  const webhooks = ref([]);
  const webhooksMeta = ref({ current_page: 1, last_page: 1, total: 0 });
  const barbers = ref([]);

  const selectedPayment = ref(null);
  const loadingDetail = ref(false);

  const filters = ref({
    status: '',
    provider: '',
    source: '',
    outcome: '',
    search: '',
    date_from: '',
    date_to: '',
    page: 1,
  });

  const webhookFilterStatus = ref('');

  let pollTimer = null;

  async function fetchOverview(probe = false, force = false) {
    if (probe) probingGateway.value = true;
    try {
      const res = await financeApi.getOverview({
        probe: probe ? 1 : 0,
        force: force ? 1 : 0,
      });
      if (res.data?.data) {
        overview.value = res.data.data;
      }
      if (probe) {
        const ps = overview.value.connections?.paystack;
        if (ps?.reachable) {
          toast.success(`Paystack live probe succeeded (${ps.latency_ms}ms)`);
        } else if (ps?.configured) {
          toast.warning(ps?.error || ps?.status_label || 'Paystack probe returned an alert.');
        } else {
          toast.info('Paystack secret key is not configured yet.');
        }
      }
    } catch (err) {
      if (probe) {
        toast.error(err.response?.data?.message || 'Gateway connection check failed.');
      }
    } finally {
      loadingOverview.value = false;
      probingGateway.value = false;
    }
  }

  async function fetchPayments(page = filters.value.page) {
    filters.value.page = page;
    loadingPayments.value = true;
    try {
      const params = { page, per_page: 20 };
      if (filters.value.status) params.status = filters.value.status;
      if (filters.value.provider) params.provider = filters.value.provider;
      if (filters.value.source) params.source = filters.value.source;
      if (filters.value.outcome) params.outcome = filters.value.outcome;
      if (filters.value.search?.trim()) params.search = filters.value.search.trim();
      if (filters.value.date_from) params.date_from = filters.value.date_from;
      if (filters.value.date_to) params.date_to = filters.value.date_to;

      const res = await financeApi.listPayments(params);
      const paginator = res.data?.data || {};
      payments.value = paginator.data || [];
      paymentsMeta.value = {
        current_page: paginator.current_page || 1,
        last_page: paginator.last_page || 1,
        total: paginator.total || 0,
      };
    } catch (err) {
      toast.error(err.response?.data?.message || 'Failed to load payments ledger.');
    } finally {
      loadingPayments.value = false;
    }
  }

  async function fetchWebhooks(page = 1) {
    loadingWebhooks.value = true;
    try {
      const params = { page, per_page: 20 };
      if (webhookFilterStatus.value) params.status = webhookFilterStatus.value;
      const res = await financeApi.listWebhooks(params);
      const paginator = res.data?.data || {};
      webhooks.value = paginator.data || [];
      webhooksMeta.value = {
        current_page: paginator.current_page || 1,
        last_page: paginator.last_page || 1,
        total: paginator.total || 0,
      };
    } catch {
      webhooks.value = [];
    } finally {
      loadingWebhooks.value = false;
    }
  }

  async function fetchBarbers() {
    try {
      const res = await financeApi.listBarbers();
      const list = res.data?.data || [];
      barbers.value = list.map((b) => ({
        id: b.id,
        name: b.name || b.user?.name || `Barber #${b.id}`,
      }));
    } catch {
      barbers.value = [];
    }
  }

  async function openPaymentDetail(paymentOrId) {
    const id = typeof paymentOrId === 'object' ? paymentOrId.id : paymentOrId;
    if (!id) return;
    loadingDetail.value = true;
    selectedPayment.value = typeof paymentOrId === 'object' ? { ...paymentOrId } : { id };
    try {
      const res = await financeApi.getPayment(id);
      if (res.data?.data) {
        selectedPayment.value = res.data.data;
      }
    } catch (err) {
      toast.error(err.response?.data?.message || 'Could not load payment details.');
    } finally {
      loadingDetail.value = false;
    }
  }

  async function refreshAll(probe = false) {
    await Promise.all([
      fetchOverview(probe, probe),
      fetchPayments(filters.value.page),
      fetchWebhooks(webhooksMeta.value.current_page),
    ]);
  }

  async function verifyPayment(id) {
    actingPaymentId.value = id;
    try {
      const res = await financeApi.verifyPayment(id);
      toast.success('Payment verified and synced across appointment & revenue ledger.');
      if (selectedPayment.value?.id === id && res.data?.data) {
        selectedPayment.value = res.data.data;
      }
      await refreshAll(false);
    } catch (err) {
      toast.error(err.response?.data?.message || 'Verification failed.');
    } finally {
      actingPaymentId.value = null;
    }
  }

  async function rejectPayment(id, reason) {
    actingPaymentId.value = id;
    try {
      const res = await financeApi.rejectPayment(id, reason);
      toast.warning('Payment marked rejected and appointment reverted to unpaid.');
      if (selectedPayment.value?.id === id && res.data?.data) {
        selectedPayment.value = res.data.data;
      }
      await refreshAll(false);
    } catch (err) {
      toast.error(err.response?.data?.message || 'Rejection failed.');
    } finally {
      actingPaymentId.value = null;
    }
  }

  async function syncWithGateway(id) {
    actingPaymentId.value = id;
    try {
      const res = await financeApi.reverifyPayment(id);
      toast.success('Synchronized transaction status with Paystack.');
      if (selectedPayment.value?.id === id && res.data?.data) {
        selectedPayment.value = res.data.data;
      }
      await refreshAll(false);
    } catch (err) {
      toast.error(err.response?.data?.message || 'Paystack sync failed.');
    } finally {
      actingPaymentId.value = null;
    }
  }

  async function reconcileAllPending() {
    reconciling.value = true;
    try {
      const res = await financeApi.reconcileGateway();
      const s = res.data?.data || {};
      toast.success(`Synced ${s.checked_payments ?? 0} charges (${s.confirmed_payments ?? 0} confirmed) & ${s.checked_refunds ?? 0} refunds (${s.completed_refunds ?? 0} settled).`);
      await refreshAll(true);
    } catch (err) {
      toast.error(err.response?.data?.message || 'Batch reconciliation failed.');
    } finally {
      reconciling.value = false;
    }
  }

  async function refundFromMonitor(id, payload) {
    actingPaymentId.value = id;
    try {
      const res = await financeApi.refundPayment(id, payload);
      toast.success(res.data?.message || 'Refund initiated cleanly.');
      if (selectedPayment.value?.id === id && res.data?.data) {
        selectedPayment.value = res.data.data;
      }
      await refreshAll(false);
      return true;
    } catch (err) {
      toast.error(err.response?.data?.message || 'Refund execution failed.');
      return false;
    } finally {
      actingPaymentId.value = null;
    }
  }

  async function reassignPaymentBarber(id, barberId) {
    actingPaymentId.value = id;
    try {
      const res = await financeApi.reassignBarber(id, barberId);
      toast.success('Barber reassigned cleanly.');
      if (selectedPayment.value?.id === id && res.data?.data) {
        selectedPayment.value = res.data.data;
      }
      await fetchPayments(filters.value.page);
    } catch (err) {
      toast.error(err.response?.data?.message || 'Barber reassignment failed.');
    } finally {
      actingPaymentId.value = null;
    }
  }

  async function replayWebhook(id) {
    replayingWebhookId.value = id;
    try {
      await financeApi.replayWebhook(id);
      toast.success('Webhook event replayed and reconciled.');
      await refreshAll(false);
    } catch (err) {
      toast.error(err.response?.data?.message || 'Webhook replay failed.');
    } finally {
      replayingWebhookId.value = null;
    }
  }

  onMounted(() => {
    refreshAll(false);
    fetchBarbers();
    if (typeof window !== 'undefined') {
      pollTimer = setInterval(() => {
        if (typeof document === 'undefined' || document.visibilityState === 'visible') {
          fetchOverview(false, false);
        }
      }, 30000);
    }
  });

  onUnmounted(() => {
    if (pollTimer) clearInterval(pollTimer);
  });

  return {
    loadingOverview,
    loadingPayments,
    loadingWebhooks,
    loadingDetail,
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
  };
}
