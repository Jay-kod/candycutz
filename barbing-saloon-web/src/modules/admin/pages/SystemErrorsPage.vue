<script setup>
import AdminLayout from '@/portals/admin/layouts/AdminLayout.vue'
import { useAdminSystemErrors } from '../composables/useAdminSystemErrors'
import SystemErrorsHeader from '../components/system-errors/SystemErrorsHeader.vue'
import SystemErrorsTraceBar from '../components/system-errors/SystemErrorsTraceBar.vue'
import SystemErrorsFilters from '../components/system-errors/SystemErrorsFilters.vue'
import SystemErrorsList from '../components/system-errors/SystemErrorsList.vue'
import SystemErrorDrawer from '../components/system-errors/SystemErrorDrawer.vue'
import SystemErrorsSkeleton from '../components/system-errors/SystemErrorsSkeleton.vue'

const {
  isSuperAdminPortal,
  errors,
  failedJobs,
  loading,
  totalPages,
  currentPage,
  totalCount,
  selectedIds,
  quickBusyId,
  bulkBusy,
  resolvingAll,
  jobBusyKey,
  search,
  statusFilter,
  severityFilter,
  categoryFilter,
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
} = useAdminSystemErrors()
</script>

<template>
  <AdminLayout>
    <div class="space-y-6 animate-fade-in max-w-7xl mx-auto pb-12">
      <!-- Executive Header & Real-time Stats -->
      <SystemErrorsHeader
        :loading="loading"
        :resolving-all="resolvingAll"
        :is-super-admin="isSuperAdminPortal"
        :stats="stats"
        @refresh="fetchErrors"
        @resolve-all-open="bulkUpdateStatus({ status: 'resolved', allOpen: true })"
      />

      <!-- Distributed Request Trace Panel -->
      <SystemErrorsTraceBar
        v-model:trace-id="traceId"
        :trace-loading="traceLoading"
        :trace-results="traceResults"
        :show-trace-panel="showTracePanel"
        :severity-color="severityColor"
        :format-time="formatTime"
        @execute-trace="executeTrace"
        @close-trace="closeTrace"
      />

      <!-- Search & Classification Filters -->
      <SystemErrorsFilters
        v-model:search="search"
        v-model:status-filter="statusFilter"
        v-model:severity-filter="severityFilter"
        v-model:category-filter="categoryFilter"
        @clear-filters="clearFilters"
      />

      <!-- Preloading Shimmer Skeleton on Initial Load -->
      <SystemErrorsSkeleton v-if="loading && !errors.length" />

      <!-- Paginated Error Incident Groups List -->
      <SystemErrorsList
        v-else
        :errors="errors"
        :selected-ids="selectedIds"
        :quick-busy-id="quickBusyId"
        :bulk-busy="bulkBusy"
        :loading="loading"
        :current-page="currentPage"
        :total-pages="totalPages"
        :total-count="totalCount"
        :severity-color="severityColor"
        :status-color="statusColor"
        :time-ago="timeAgo"
        @select-error="openErrorDetail"
        @go-to-page="goToPage"
        @toggle-select="toggleSelection"
        @toggle-select-all="toggleSelectAll"
        @quick-status="quickUpdateStatus"
        @bulk-status="(status) => bulkUpdateStatus({ status })"
      />

      <!-- Dead-Letter Failed Jobs Queue -->
      <section
        v-if="failedJobs.length > 0"
        data-test="dead-letter-queue-panel"
        class="rounded-2xl bg-theme-surface border border-theme-border p-4 sm:p-5 space-y-3.5 shadow-sm"
      >
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 class="text-sm font-bold text-theme-text tracking-tight">
              Dead-Letter Failed Queue Jobs ({{ failedJobs.length }})
            </h2>
            <p class="text-xs text-theme-muted">
              Retry failed background jobs or clear resolved dead-letter records.
            </p>
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <button
              type="button"
              :disabled="Boolean(jobBusyKey)"
              class="rounded-xl bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-rose-500 disabled:opacity-50 cursor-pointer"
              @click="retryAllFailedJobs"
            >
              {{ jobBusyKey === 'retry_all' ? 'Retrying All…' : 'Retry All Jobs' }}
            </button>
            <button
              type="button"
              :disabled="Boolean(jobBusyKey)"
              class="rounded-xl border border-theme-border bg-theme-surface-subtle px-3 py-1.5 text-xs font-semibold text-theme-text hover:border-rose-500/40 hover:text-rose-600 dark:hover:text-rose-400 disabled:opacity-50 cursor-pointer"
              @click="clearAllFailedJobs"
            >
              {{ jobBusyKey === 'clear_all' ? 'Clearing…' : 'Clear Queue' }}
            </button>
          </div>
        </div>

        <div class="space-y-2.5">
          <div
            v-for="job in failedJobs"
            :key="job.id"
            class="rounded-xl border border-theme-border bg-[var(--color-bg-primary)] p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
          >
            <div class="min-w-0 flex-1 space-y-1">
              <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="font-bold text-theme-text">#{{ job.id }} · {{ job.command_name }}</span>
                <span class="rounded-md border border-theme-border px-2 py-0.5 text-[10px] font-mono text-theme-muted">
                  {{ job.queue }}
                </span>
                <span v-if="job.failed_at" class="text-[11px] text-theme-muted">
                  {{ job.failed_at }}
                </span>
              </div>
              <p class="font-mono text-[11px] text-rose-700 dark:text-rose-300 break-words">
                {{ job.error_summary }}
              </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
              <button
                type="button"
                :disabled="jobBusyKey === `retry:${job.id}`"
                class="rounded-lg border border-indigo-500/35 bg-indigo-500/10 px-2.5 py-1 text-[11px] font-semibold text-indigo-700 dark:text-indigo-300 hover:bg-indigo-600 hover:text-white disabled:opacity-50 cursor-pointer"
                @click="retryFailedJob(job.id)"
              >
                {{ jobBusyKey === `retry:${job.id}` ? 'Retrying…' : 'Retry' }}
              </button>
              <button
                type="button"
                :disabled="jobBusyKey === `dismiss:${job.id}`"
                class="rounded-lg border border-theme-border bg-theme-surface-subtle px-2.5 py-1 text-[11px] font-semibold text-theme-muted hover:border-rose-500/40 hover:text-rose-600 dark:hover:text-rose-400 disabled:opacity-50 cursor-pointer"
                @click="dismissFailedJob(job.id)"
              >
                Dismiss
              </button>
            </div>
          </div>
        </div>
      </section>

      <!-- Incident Deep-Dive Slide-Over Drawer -->
      <SystemErrorDrawer
        :drawer-open="drawerOpen"
        :drawer-loading="drawerLoading"
        :selected-group="selectedGroup"
        :selected-events="selectedEvents"
        :status-updating="statusUpdating"
        :severity-color="severityColor"
        :status-color="statusColor"
        :format-time="formatTime"
        @close-drawer="closeDrawer"
        @update-status="updateStatus"
        @trace-request="traceRequestId"
      />
    </div>
  </AdminLayout>
</template>
