import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { useRoute } from 'vue-router'
import client from '@/shared/api/client'
import { useToast } from '@/core/composables/useToast'

const SEVERITY_COLORS = {
  critical: 'bg-rose-500/10 text-rose-700 dark:text-rose-400 border-rose-500/25',
  error: 'bg-orange-500/10 text-orange-700 dark:text-orange-400 border-orange-500/25',
  warning: 'bg-amber-500/10 text-amber-800 dark:text-amber-400 border-amber-500/25',
  info: 'bg-blue-500/10 text-blue-700 dark:text-blue-400 border-blue-500/25',
}

const STATUS_COLORS = {
  open: 'bg-rose-500/10 text-rose-700 dark:text-rose-400 border-rose-500/25',
  acknowledged: 'bg-amber-500/10 text-amber-800 dark:text-amber-400 border-amber-500/25',
  resolved: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border-emerald-500/25',
  ignored: 'bg-zinc-500/10 text-zinc-600 dark:text-zinc-400 border-zinc-500/25',
}

export function useAdminSystemErrors() {
  const toast = useToast()
  let route = null
  try {
    route = typeof useRoute === 'function' ? useRoute() : null
  } catch {
    route = null
  }

  const isSuperAdminPortal = computed(() => Boolean(route?.path?.startsWith('/superadmin')))

  // ── List, Summary & Failed Queue State ──
  const errors = ref([])
  const failedJobs = ref([])
  const rateLimitSpikes = ref([])
  const loading = ref(true)
  const totalPages = ref(1)
  const currentPage = ref(1)
  const totalCount = ref(0)
  const summaryMeta = ref(null)

  // ── Multi-Select & Inline / Bulk Triage State ──
  const selectedIds = ref([])
  const quickBusyId = ref(null)
  const remediatingId = ref(null)
  const remediationOutput = ref(null)
  const bulkBusy = ref(false)
  const resolvingAll = ref(false)
  const jobBusyKey = ref('')

  // ── Filters State ──
  const search = ref('')
  const statusFilter = ref('')
  const severityFilter = ref('')
  const categoryFilter = ref('')
  const groupTypeFilter = ref('')

  // ── Drawer State ──
  const drawerOpen = ref(false)
  const drawerLoading = ref(false)
  const selectedGroup = ref(null)
  const selectedEvents = ref([])
  const statusUpdating = ref(false)

  // ── Trace State ──
  const traceId = ref('')
  const traceLoading = ref(false)
  const traceResults = ref(null)
  const showTracePanel = ref(false)

  // ── Fetch Errors (supports both ApiResponse::paginated and nested paginator shapes) ──
  const fetchErrors = async () => {
    loading.value = true
    try {
      const params = { page: currentPage.value }
      if (search.value.trim()) params.q = search.value.trim()
      if (statusFilter.value) params.status = statusFilter.value
      if (severityFilter.value) params.severity = severityFilter.value
      if (categoryFilter.value) params.category = categoryFilter.value
      if (groupTypeFilter.value) params.group_type = groupTypeFilter.value

      const res = await client.get('/admin/system/errors', { params })
      const body = res?.data || {}
      const payloadData = body.data

      if (Array.isArray(payloadData)) {
        errors.value = payloadData
        const meta = body.meta || {}
        totalPages.value = meta.last_page || 1
        currentPage.value = meta.current_page || 1
        totalCount.value = meta.total ?? payloadData.length
        summaryMeta.value = meta.summary || null
        failedJobs.value = Array.isArray(meta.failed_jobs) ? meta.failed_jobs : []
        rateLimitSpikes.value = Array.isArray(meta.rate_limit_spikes) ? meta.rate_limit_spikes : []
      } else {
        const inner = payloadData && typeof payloadData === 'object' ? payloadData : {}
        const items = Array.isArray(inner.data) ? inner.data : []
        errors.value = items
        totalPages.value = inner.last_page || 1
        currentPage.value = inner.current_page || 1
        totalCount.value = inner.total ?? items.length
        summaryMeta.value = inner.summary || null
        failedJobs.value = Array.isArray(inner.failed_jobs) ? inner.failed_jobs : []
        rateLimitSpikes.value = Array.isArray(inner.rate_limit_spikes) ? inner.rate_limit_spikes : []
      }

      // Prune stale selections not on current page
      const currentPageIds = new Set(errors.value.map((e) => e.id))
      selectedIds.value = selectedIds.value.filter((id) => currentPageIds.has(id))
    } catch (err) {
      toast.error('Failed to load incident error groups')
      console.error('System errors fetch failed:', err)
    } finally {
      loading.value = false
    }
  }

  // ── Selection Helpers ──
  const toggleSelection = (id) => {
    if (selectedIds.value.includes(id)) {
      selectedIds.value = selectedIds.value.filter((x) => x !== id)
    } else {
      selectedIds.value = [...selectedIds.value, id]
    }
  }

  const toggleSelectAll = () => {
    const pageIds = errors.value.map((e) => e.id)
    const allSelected = pageIds.length > 0 && pageIds.every((id) => selectedIds.value.includes(id))
    selectedIds.value = allSelected ? [] : pageIds
  }

  // ── Drawer Actions ──
  const openErrorDetail = async (group) => {
    drawerOpen.value = true
    drawerLoading.value = true
    selectedGroup.value = group
    selectedEvents.value = []
    try {
      const res = await client.get(`/admin/system/errors/${group.id}`)
      const data = res.data?.data || {}
      selectedGroup.value = data.group || group
      selectedEvents.value = data.events || []
    } catch (err) {
      toast.error('Failed to load error event records')
      console.error('Error detail fetch failed:', err)
    } finally {
      drawerLoading.value = false
    }
  }

  const closeDrawer = () => {
    drawerOpen.value = false
    selectedGroup.value = null
    selectedEvents.value = []
    remediationOutput.value = null
  }

  const updateStatus = async (newStatus, note = null) => {
    if (!selectedGroup.value) return
    statusUpdating.value = true
    try {
      const payload = { status: newStatus }
      if (note !== null) payload.resolution_note = note
      await client.patch(`/admin/system/errors/${selectedGroup.value.id}`, payload)
      selectedGroup.value.status = newStatus
      if (note !== null) selectedGroup.value.resolution_note = note
      toast.success(`Incident status updated to: ${newStatus}`)
      await fetchErrors()
    } catch (err) {
      toast.error('Failed to update incident status')
      console.error('Error status update failed:', err)
    } finally {
      statusUpdating.value = false
    }
  }

  const quickUpdateStatus = async (group, newStatus) => {
    if (!group?.id || group.status === newStatus) return
    quickBusyId.value = group.id
    try {
      await client.patch(`/admin/system/errors/${group.id}`, {
        status: newStatus,
        ...(newStatus === 'resolved'
          ? { resolution_note: 'Resolved directly from incident triage list.' }
          : {}),
      })
      toast.success(`Incident ${group.error_code || '#' + group.id} marked ${newStatus}`)
      await fetchErrors()
    } catch (err) {
      toast.error('Failed to update incident status')
      console.error('Quick status update failed:', err)
    } finally {
      quickBusyId.value = null
    }
  }

  const remediateIncident = async (group) => {
    if (!group?.id) return
    remediatingId.value = group.id
    try {
      const res = await client.post(`/admin/system/errors/${group.id}/remediate`)
      const data = res?.data?.data || {}
      remediationOutput.value = { groupId: group.id, ...data }
      if (data.group && selectedGroup.value?.id === group.id) {
        selectedGroup.value = data.group
      }
      if (data.ok) {
        toast.success(data.message || 'Verification passed and incident resolved.')
      } else {
        toast.error(data.message || 'Verification did not pass — manual action required.')
      }
      await fetchErrors()
    } catch (err) {
      const msg = err?.response?.data?.message || 'Unable to execute incident remediation.'
      remediationOutput.value = { groupId: group.id, ok: false, resolved: false, message: msg, details: {} }
      toast.error(msg)
    } finally {
      remediatingId.value = null
    }
  }

  const bulkUpdateStatus = async ({ status, ids = null, allOpen = false, note = null }) => {
    const targetIds = Array.isArray(ids) ? ids : selectedIds.value
    if (!allOpen && targetIds.length === 0) return
    if (allOpen) {
      resolvingAll.value = true
    } else {
      bulkBusy.value = true
    }

    try {
      const payload = { status, ...(allOpen ? { all_open: true } : { ids: targetIds }) }
      if (note) payload.resolution_note = note
      const res = await client.post('/admin/system/errors/bulk-update', payload)
      const count = res.data?.data?.updated_count ?? targetIds.length
      toast.success(res.data?.message || `${count} incident(s) updated to ${status}`)
      selectedIds.value = []
      await fetchErrors()
    } catch (err) {
      toast.error(err?.response?.data?.message || 'Bulk incident update failed')
    } finally {
      bulkBusy.value = false
      resolvingAll.value = false
    }
  }

  // ── Failed Jobs Queue Controls ──
  const retryFailedJob = async (jobId) => {
    jobBusyKey.value = `retry:${jobId}`
    try {
      await client.post(`/admin/system/failed-jobs/${jobId}/retry`)
      toast.success(`Queued job #${jobId} for retry`)
      await fetchErrors()
    } catch (err) {
      toast.error(err?.response?.data?.message || 'Failed to retry job')
    } finally {
      jobBusyKey.value = ''
    }
  }

  const dismissFailedJob = async (jobId) => {
    jobBusyKey.value = `dismiss:${jobId}`
    try {
      await client.delete(`/admin/system/failed-jobs/${jobId}`)
      toast.success(`Dismissed failed job #${jobId}`)
      await fetchErrors()
    } catch (err) {
      toast.error(err?.response?.data?.message || 'Failed to dismiss job')
    } finally {
      jobBusyKey.value = ''
    }
  }

  const retryAllFailedJobs = async () => {
    jobBusyKey.value = 'retry_all'
    try {
      const res = await client.post('/admin/system/failed-jobs/retry-all')
      toast.success(res.data?.message || 'All failed jobs dispatched for retry')
      await fetchErrors()
    } catch (err) {
      toast.error(err?.response?.data?.message || 'Failed to retry queued jobs')
    } finally {
      jobBusyKey.value = ''
    }
  }

  const clearAllFailedJobs = async () => {
    jobBusyKey.value = 'clear_all'
    try {
      const res = await client.delete('/admin/system/failed-jobs')
      toast.success(res.data?.message || 'Cleared dead-letter queue')
      await fetchErrors()
    } catch (err) {
      toast.error(err?.response?.data?.message || 'Failed to clear queue')
    } finally {
      jobBusyKey.value = ''
    }
  }

  // ── Trace Actions ──
  const executeTrace = async () => {
    const q = traceId.value.trim()
    if (!q) {
      toast.error('Please enter a valid request ID to trace')
      return
    }
    traceLoading.value = true
    traceResults.value = null
    showTracePanel.value = true
    try {
      const res = await client.get(`/admin/system/trace/${encodeURIComponent(q)}`)
      traceResults.value = res.data?.data || null
    } catch (err) {
      toast.error('Trace lookup failed')
      console.error('Request trace failed:', err)
    } finally {
      traceLoading.value = false
    }
  }

  const traceRequestId = async (reqId) => {
    if (!reqId) return
    traceId.value = reqId
    closeDrawer()
    await executeTrace()
  }

  const closeTrace = () => {
    showTracePanel.value = false
    traceResults.value = null
  }

  // ── Helpers ──
  const severityColor = (sev) => SEVERITY_COLORS[sev] || 'bg-zinc-500/10 text-zinc-600 dark:text-zinc-400 border-zinc-500/25'
  const statusColor = (s) => STATUS_COLORS[s] || 'bg-zinc-500/10 text-zinc-600 dark:text-zinc-400 border-zinc-500/25'

  const formatTime = (iso) => iso ? new Date(iso).toLocaleString('en-US', { dateStyle: 'medium', timeStyle: 'short' }) : '—'

  const timeAgo = (iso) => {
    if (!iso) return ''
    const diff = Date.now() - new Date(iso).getTime()
    const mins = Math.floor(diff / 60000)
    if (mins < 1) return 'just now'
    if (mins < 60) return `${mins}m ago`
    const hours = Math.floor(mins / 60)
    if (hours < 24) return `${hours}h ago`
    const days = Math.floor(hours / 24)
    return `${days}d ago`
  }

  const goToPage = (page) => {
    if (page >= 1 && page <= totalPages.value) {
      currentPage.value = page
      fetchErrors()
    }
  }

  const clearFilters = () => {
    search.value = ''
    statusFilter.value = ''
    severityFilter.value = ''
    categoryFilter.value = ''
    groupTypeFilter.value = ''
    currentPage.value = 1
    fetchErrors()
  }

  // ── Computed Stats (prefers DB-wide meta.summary over single-page fallback) ──
  const stats = computed(() => {
    if (summaryMeta.value) {
      return {
        total: Number(summaryMeta.value.total ?? totalCount.value),
        open: Number(summaryMeta.value.open ?? 0),
        critical: Number(summaryMeta.value.critical ?? 0),
        resolved: Number(summaryMeta.value.resolved ?? 0),
        systemBugsOpen: Number(summaryMeta.value.system_bugs_open ?? 0),
        rateLimitOpen: Number(summaryMeta.value.rate_limit_open ?? 0),
        userEventsOpen: Number(summaryMeta.value.user_events_open ?? 0),
        autoFixableOpen: Number(summaryMeta.value.auto_fixable_open ?? 0),
      }
    }
    const list = errors.value || []
    return {
      total: totalCount.value,
      open: list.filter(e => e.status === 'open').length,
      critical: list.filter(e => e.severity === 'critical').length,
      resolved: list.filter(e => e.status === 'resolved').length,
      systemBugsOpen: 0,
      rateLimitOpen: 0,
      userEventsOpen: 0,
      autoFixableOpen: 0,
    }
  })

  // ── Watchers & Lifecycle ──
  let searchTimeout = null
  watch(search, () => {
    clearTimeout(searchTimeout)
    searchTimeout = setTimeout(() => {
      currentPage.value = 1
      fetchErrors()
    }, 400)
  })

  watch([statusFilter, severityFilter, categoryFilter, groupTypeFilter], () => {
    currentPage.value = 1
    fetchErrors()
  })

  watch(
    () => route?.query?.error_id,
    async (newId, oldId) => {
      if (newId === oldId) return
      const parsedErrorId = Number(newId)
      if (Number.isInteger(parsedErrorId) && parsedErrorId > 0) {
        await openErrorDetail({ id: parsedErrorId })
      }
    }
  )

  onMounted(async () => {
    const querySearch = route?.query?.q
    if (typeof querySearch === 'string' && querySearch.trim() !== '') {
      search.value = querySearch.trim()
    }
    await fetchErrors()
    const rawErrorId = route?.query?.error_id
    const parsedErrorId = Number(rawErrorId)
    if (Number.isInteger(parsedErrorId) && parsedErrorId > 0) {
      await openErrorDetail({ id: parsedErrorId })
    }
    const rawTrace = route?.query?.trace
    if (typeof rawTrace === 'string' && rawTrace.trim() !== '') {
      traceId.value = rawTrace.trim()
      await executeTrace()
    }
  })

  onUnmounted(() => {
    clearTimeout(searchTimeout)
  })

  return {
    isSuperAdminPortal,
    errors,
    failedJobs,
    rateLimitSpikes,
    loading,
    totalPages,
    currentPage,
    totalCount,
    selectedIds,
    quickBusyId,
    remediatingId,
    remediationOutput,
    bulkBusy,
    resolvingAll,
    jobBusyKey,
    search,
    statusFilter,
    severityFilter,
    categoryFilter,
    groupTypeFilter,
    drawerOpen,
    drawerLoading,
    selectedGroup,
    selectedEvents,
    statusUpdating,
    traceId,
    traceLoading,
    traceResults,
    showTracePanel,
    stats,
    fetchErrors,
    toggleSelection,
    toggleSelectAll,
    openErrorDetail,
    closeDrawer,
    updateStatus,
    quickUpdateStatus,
    remediateIncident,
    bulkUpdateStatus,
    retryFailedJob,
    dismissFailedJob,
    retryAllFailedJobs,
    clearAllFailedJobs,
    executeTrace,
    traceRequestId,
    closeTrace,
    severityColor,
    statusColor,
    formatTime,
    timeAgo,
    goToPage,
    clearFilters,
  }
}
