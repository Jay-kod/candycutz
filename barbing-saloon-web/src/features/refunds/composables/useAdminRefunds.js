import { ref } from 'vue'
import { refundApi } from '../api/refundApi'
import { useToast } from '@/core/composables/useToast'

export function useAdminRefunds() {
  const toast = useToast()

  const refunds = ref([])
  const stats = ref({
    pending: 0,
    processing: 0,
    completed: 0,
    rejected: 0,
    failed: 0,
    paystack_processing: 0,
    paystack_queued: 0,
    manual_queue: 0,
    overdue_sla: 0,
    pending_amount_minor: 0,
    total_refunded_minor: 0,
  })
  const meta = ref({ current_page: 1, last_page: 1, total: 0 })
  const policy = ref({
    refund_full_hours: 24,
    refund_partial_hours: 6,
    refund_partial_percent: 50,
    refund_compassionate_enabled: true,
    refund_sla_hours: 48,
    refund_require_evidence_for_compassionate: false,
    refund_auto_execute_paystack: true,
    refund_paystack_fee_policy: 'customer_bears_fee',
    refund_window_days_after_payment: 30,
  })

  const paystackStatus = ref(null)
  const loadingPaystack = ref(false)
  const syncingAll = ref(false)
  const syncingId = ref(null)

  const loading = ref(false)
  const savingPolicy = ref(false)
  const actingId = ref(null)
  const statusFilter = ref('all')
  const typeFilter = ref('all')
  const channelFilter = ref('all')
  const searchQuery = ref('')

  async function fetchRefunds(page = 1) {
    loading.value = true
    try {
      const data = await refundApi.listAdminRefunds({
        page,
        status: statusFilter.value,
        type: typeFilter.value,
        channel: channelFilter.value !== 'all' ? channelFilter.value : undefined,
        search: searchQuery.value.trim() || undefined,
      })
      refunds.value = data?.items ?? []
      meta.value = data?.meta ?? { current_page: 1, last_page: 1, total: 0 }
      stats.value = { ...stats.value, ...(data?.stats ?? {}) }
    } catch (err) {
      toast.error(err?.response?.data?.message || 'Failed to load refund queue')
    } finally {
      loading.value = false
    }
  }

  async function fetchPolicy() {
    try {
      const data = await refundApi.getAdminPolicy()
      if (data) {
        policy.value = {
          refund_full_hours: Number(data.refund_full_hours ?? 24),
          refund_partial_hours: Number(data.refund_partial_hours ?? 6),
          refund_partial_percent: Number(data.refund_partial_percent ?? 50),
          refund_compassionate_enabled: Boolean(data.refund_compassionate_enabled ?? true),
          refund_sla_hours: Number(data.refund_sla_hours ?? 48),
          refund_require_evidence_for_compassionate: Boolean(data.refund_require_evidence_for_compassionate ?? false),
          refund_auto_execute_paystack: Boolean(data.refund_auto_execute_paystack ?? true),
          refund_paystack_fee_policy: data.refund_paystack_fee_policy === 'salon_absorbs_fee' ? 'salon_absorbs_fee' : 'customer_bears_fee',
          refund_window_days_after_payment: Number(data.refund_window_days_after_payment ?? 30),
        }
      }
    } catch (err) {
      toast.error(err?.response?.data?.message || 'Failed to load refund policy')
    }
  }

  async function fetchPaystackStatus(force = false) {
    loadingPaystack.value = true
    try {
      const data = await refundApi.getPaystackRefundStatus(force ? { force: 1 } : {})
      if (data) {
        paystackStatus.value = data
      }
    } catch {
      // Keep non-blocking so the refund queue still renders cleanly
    } finally {
      loadingPaystack.value = false
    }
  }

  async function loadAll(forcePaystack = false) {
    await Promise.all([fetchRefunds(1), fetchPolicy(), fetchPaystackStatus(forcePaystack)])
  }

  async function savePolicy(formValues) {
    savingPolicy.value = true
    try {
      const updated = await refundApi.updateAdminPolicy(formValues)
      if (updated) {
        policy.value = { ...policy.value, ...updated }
      }
      toast.success('Refund policy settings updated.')
    } catch (err) {
      toast.error(err?.response?.data?.message || 'Could not save refund policy.')
    } finally {
      savingPolicy.value = false
    }
  }

  async function decideRefund(id, payload) {
    actingId.value = id
    try {
      await refundApi.decideRefund(id, payload)
      toast.success(payload.decision === 'approve' ? 'Refund approved and queued/processed.' : 'Refund request declined.')
      await Promise.all([fetchRefunds(meta.value.current_page), fetchPaystackStatus(false)])
      return true
    } catch (err) {
      toast.error(err?.response?.data?.message || 'Failed to update refund request.')
      return false
    } finally {
      actingId.value = null
    }
  }

  async function completeManual(id, payload) {
    actingId.value = id
    try {
      await refundApi.completeManualRefund(id, payload)
      toast.success('Manual refund transfer marked as completed.')
      await fetchRefunds(meta.value.current_page)
      return true
    } catch (err) {
      toast.error(err?.response?.data?.message || 'Failed to complete manual refund.')
      return false
    } finally {
      actingId.value = null
    }
  }

  async function syncSinglePaystack(id) {
    syncingId.value = id
    try {
      const res = await refundApi.syncPaystackRefund(id)
      const item = res?.data
      const msg = res?.message || 'Paystack refund synced.'
      if (item?.status === 'failed') {
        toast.error(msg)
      } else {
        toast.success(msg)
      }
      await Promise.all([fetchRefunds(meta.value.current_page), fetchPaystackStatus(false)])
      return true
    } catch (err) {
      toast.error(err?.response?.data?.message || 'Failed to sync Paystack refund status.')
      return false
    } finally {
      syncingId.value = null
    }
  }

  async function syncAllPaystack() {
    syncingAll.value = true
    try {
      const res = await refundApi.syncAllPaystackRefunds()
      toast.success(res?.message || 'Paystack refund queue synced.')
      await Promise.all([fetchRefunds(meta.value.current_page), fetchPaystackStatus(true)])
      return true
    } catch (err) {
      toast.error(err?.response?.data?.message || 'Failed to sync Paystack refunds.')
      return false
    } finally {
      syncingAll.value = false
    }
  }

  async function retryPaystack(id) {
    actingId.value = id
    try {
      const res = await refundApi.retryPaystackRefund(id)
      const item = res?.data
      const msg = res?.message || 'Paystack refund executed.'
      if (item?.status === 'failed') {
        toast.error(msg)
      } else {
        toast.success(msg)
      }
      await Promise.all([fetchRefunds(meta.value.current_page), fetchPaystackStatus(true)])
      return true
    } catch (err) {
      toast.error(err?.response?.data?.message || 'Paystack refund retry failed.')
      return false
    } finally {
      actingId.value = null
    }
  }

  return {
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
  }
}
