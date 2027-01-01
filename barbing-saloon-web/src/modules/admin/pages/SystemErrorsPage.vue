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

      <!-- Classification Focus Tabs (keeps all errors, lets operators separate bugs vs traffic spikes vs user mistakes) -->
      <div
        data-test="error-classification-tabs"
        class="flex flex-wrap items-center gap-2"
      >
        <button
          v-for="tab in [
            { value: '', label: 'All Captured', count: stats.open },
            { value: 'system', label: 'System & Infra Bugs', count: stats.systemBugsOpen },
            { value: 'rate_limit', label: 'Rate Limits & Spikes', count: stats.rateLimitOpen },
            { value: 'user_auth', label: 'User & Auth Events', count: stats.userEventsOpen },
          ]"
          :key="tab.value || 'all'"
          type="button"
          :data-test="`group-tab-${tab.value || 'all'}`"
          class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-semibold transition-colors cursor-pointer"
          :class="
            groupTypeFilter === tab.value
              ? 'border-rose-500/45 bg-rose-500/12 text-rose-700 dark:text-rose-300'
              : 'border-theme-border bg-theme-surface text-theme-muted hover:text-theme-text'
          "
          @click="groupTypeFilter = tab.value"
        >
          <span>{{ tab.label }}</span>
          <span
            v-if="tab.count > 0"
            class="px-1.5 py-0.2 rounded-md bg-[var(--color-bg-tertiary)] text-[10px] font-mono font-bold text-theme-text"
          >
            {{ tab.count }}
          </span>
        </button>
      </div>

      <!-- Search & Classification Filters -->
      <SystemErrorsFilters
        v-model:search="search"
        v-model:status-filter="statusFilter"
        v-model:severity-filter="severityFilter"
        v-model:category-filter="categoryFilter"
        @clear-filters="clearFilters"
      />

      <!-- Active Rate-Limit & Request Spike Forensics -->
      <section
        v-if="rateLimitSpikes.length > 0"
        data-test="rate-limit-spikes-panel"
        class="rounded-2xl bg-theme-surface border border-amber-500/35 p-4 sm:p-5 space-y-3 shadow-sm"
      >
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div>
            <h2 class="text-sm font-bold text-theme-text tracking-tight">
              Traffic Spikes &amp; Too Many Requests (24h)
            </h2>
            <p class="text-xs text-theme-muted" style="text-align: left; hyphens: none;">
              Shows who triggered rate limits, which endpoint they hit, and why it happened.
            </p>
          </div>
          <span class="px-2.5 py-1 rounded-lg border border-amber-500/35 bg-amber-500/10 text-[11px] font-mono font-bold text-amber-800 dark:text-amber-300">
            {{ rateLimitSpikes.length }} actor spike(s)
          </span>
        </div>

        <div class="space-y-2.5">
          <article
            v-for="spike in rateLimitSpikes"
            :key="`${spike.group_id}-${spike.actor_label}-${spike.route_uri}`"
            data-test="rate-limit-spike-row"
            class="rounded-xl border border-theme-border bg-[var(--color-bg-primary)] p-3.5 flex flex-col lg:flex-row lg:items-center justify-between gap-3"
          >
            <div class="min-w-0 flex-1 space-y-1">
              <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="font-bold text-theme-text">
                  {{ spike.actor_label }}
                </span>
                <span
                  v-if="spike.user_role"
                  class="px-2 py-0.5 rounded-md border border-theme-border bg-theme-surface-subtle text-[10px] font-mono uppercase text-theme-muted"
                >
                  {{ spike.user_role }}
                </span>
                <span class="px-2 py-0.5 rounded-md border border-rose-500/30 bg-rose-500/10 text-[10px] font-mono font-bold text-rose-700 dark:text-rose-300">
                  {{ spike.hits_window }}x blocked
                </span>
                <span class="px-2 py-0.5 rounded-md border border-amber-500/30 bg-amber-500/10 text-[10px] font-mono font-semibold text-amber-800 dark:text-amber-300">
                  {{ spike.probable_cause }}
                </span>
              </div>

              <p class="text-[11px] font-mono text-theme-muted break-all" style="text-align: left; hyphens: none;">
                {{ spike.method }} /{{ String(spike.route_uri || '').replace(/^\/+/, '') }}
                <span v-if="spike.limit"> · Limit {{ spike.limit }}/min</span>
              </p>

              <p class="text-xs text-theme-text leading-relaxed" style="text-align: left; hyphens: none;">
                <strong class="font-semibold">Why:</strong> {{ spike.why_it_happened }}
              </p>
              <p v-if="spike.recommended_action" class="text-[11px] text-theme-muted" style="text-align: left; hyphens: none;">
                {{ spike.recommended_action }}
              </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
              <button
                v-if="spike.group_id"
                type="button"
                data-test="spike-clear-btn"
                :disabled="remediatingId === spike.group_id"
                class="px-2.5 py-1.5 rounded-lg border border-sky-500/35 bg-sky-500/10 text-[11px] font-semibold text-sky-700 dark:text-sky-300 hover:bg-sky-600 hover:text-white disabled:opacity-50 cursor-pointer"
                @click="remediateIncident({ id: spike.group_id })"
              >
                {{ remediatingId === spike.group_id ? 'Clearing…' : 'Clear Cooldown' }}
              </button>
              <button
                v-if="spike.group_id"
                type="button"
                data-test="spike-inspect-btn"
                class="px-2.5 py-1.5 rounded-lg border border-theme-border bg-theme-surface-subtle text-[11px] font-semibold text-theme-text hover:border-rose-500/40 cursor-pointer"
                @click="openErrorDetail({ id: spike.group_id })"
              >
                Inspect Forensics
              </button>
            </div>
          </article>
        </div>
      </section>

      <!-- Preloading Shimmer Skeleton on Initial Load -->
      <SystemErrorsSkeleton v-if="loading && !errors.length" />

      <!-- Paginated Error Incident Groups List -->
      <SystemErrorsList
        v-else
        :errors="errors"
        :selected-ids="selectedIds"
        :quick-busy-id="quickBusyId"
        :remediating-id="remediatingId"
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
        @remediate="remediateIncident"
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
        :remediating-id="remediatingId"
        :remediation-output="remediationOutput"
        :severity-color="severityColor"
        :status-color="statusColor"
        :format-time="formatTime"
        @close-drawer="closeDrawer"
        @update-status="updateStatus"
        @remediate="remediateIncident"
        @trace-request="traceRequestId"
      />
    </div>
  </AdminLayout>
</template>
