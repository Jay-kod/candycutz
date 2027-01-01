<script setup>
import { computed } from 'vue'
import {
  ExclamationCircleIcon,
  CheckCircleIcon,
  ArrowPathIcon,
  EyeIcon,
  ChevronLeftIcon,
  ChevronRightIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({
  errors: {
    type: Array,
    default: () => [],
  },
  selectedIds: {
    type: Array,
    default: () => [],
  },
  quickBusyId: {
    type: [Number, String, null],
    default: null,
  },
  remediatingId: {
    type: [Number, String, null],
    default: null,
  },
  bulkBusy: {
    type: Boolean,
    default: false,
  },
  loading: {
    type: Boolean,
    default: false,
  },
  currentPage: {
    type: Number,
    default: 1,
  },
  totalPages: {
    type: Number,
    default: 1,
  },
  totalCount: {
    type: Number,
    default: 0,
  },
  severityColor: {
    type: Function,
    required: true,
  },
  statusColor: {
    type: Function,
    required: true,
  },
  timeAgo: {
    type: Function,
    required: true,
  },
})

defineEmits([
  'selectError',
  'goToPage',
  'toggleSelect',
  'toggleSelectAll',
  'quickStatus',
  'remediate',
  'bulkStatus',
])

function actionabilityClasses(actionability) {
  switch (actionability) {
    case 'auto_fixable':
      return 'bg-sky-500/12 text-sky-700 dark:text-sky-300 border-sky-500/30'
    case 'verify_only':
      return 'bg-amber-500/12 text-amber-800 dark:text-amber-300 border-amber-500/30'
    case 'code_fix_required':
      return 'bg-violet-500/12 text-violet-700 dark:text-violet-300 border-violet-500/30'
    case 'user_action':
      return 'bg-zinc-500/10 text-zinc-700 dark:text-zinc-300 border-zinc-500/25'
    default:
      return 'bg-theme-surface-subtle text-theme-muted border-theme-border'
  }
}

const allSelected = computed(() => {
  return props.errors.length > 0 && props.errors.every((e) => props.selectedIds.includes(e.id))
})
</script>

<template>
  <div class="rounded-2xl bg-theme-surface border border-theme-border overflow-hidden shadow-xl">
    <!-- Header -->
    <div class="px-4 sm:px-5 py-4 border-b border-theme-border flex flex-wrap items-center justify-between gap-3 bg-theme-surface/[0.02]">
      <div class="flex items-center gap-3 min-w-0">
        <input
          v-if="errors.length > 0"
          type="checkbox"
          :checked="allSelected"
          aria-label="Select all errors on page"
          class="h-4 w-4 rounded border-theme-border accent-rose-600 cursor-pointer"
          @change="$emit('toggleSelectAll')"
        />
        <div class="w-8 h-8 rounded-lg bg-rose-500/10 border border-rose-500/20 flex items-center justify-center shrink-0">
          <ExclamationCircleIcon class="w-4 h-4 text-rose-700 dark:text-rose-400" />
        </div>
        <div class="min-w-0">
          <h2 class="text-sm font-bold text-theme-text tracking-tight">Active Incident Signatures</h2>
          <p class="text-xs text-theme-muted">Classified error clusters recorded by platform observability</p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <template v-if="selectedIds.length > 0">
          <span class="text-xs font-semibold text-theme-text">
            {{ selectedIds.length }} selected
          </span>
          <button
            type="button"
            :disabled="bulkBusy"
            class="px-2.5 py-1 rounded-lg text-[11px] font-semibold border border-amber-500/35 bg-amber-500/10 text-amber-800 dark:text-amber-300 hover:bg-amber-500/20 disabled:opacity-50 cursor-pointer"
            @click="$emit('bulkStatus', 'acknowledged')"
          >
            Acknowledge
          </button>
          <button
            type="button"
            :disabled="bulkBusy"
            class="px-2.5 py-1 rounded-lg text-[11px] font-semibold border border-emerald-500/35 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-600 hover:text-white disabled:opacity-50 cursor-pointer"
            @click="$emit('bulkStatus', 'resolved')"
          >
            Resolve Selected
          </button>
        </template>
        <span class="text-xs font-mono text-theme-muted font-medium">
          {{ totalCount }} Total Records
        </span>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="p-12 flex flex-col items-center justify-center gap-3">
      <ArrowPathIcon class="w-7 h-7 text-rose-700 dark:text-rose-400 animate-spin" />
      <p class="text-xs text-theme-muted">Querying incident registry…</p>
    </div>

    <!-- Empty State -->
    <div v-else-if="!errors.length" class="p-12 text-center flex flex-col items-center justify-center">
      <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center mb-3 text-emerald-700 dark:text-emerald-400">
        <CheckCircleIcon class="w-6 h-6" />
      </div>
      <h3 class="text-sm font-bold text-theme-text mb-1">Zero Incident Matches</h3>
      <p class="text-xs text-theme-muted max-w-sm">
        No active error signatures match the current filter parameters. All monitored subsystems are operational.
      </p>
    </div>

    <!-- Error Groups List -->
    <div v-else class="divide-y divide-[var(--color-border)]">
      <div
        v-for="err in errors"
        :key="err.id"
        @click="$emit('selectError', err)"
        class="px-4 sm:px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-theme-surface-subtle/50 transition-colors cursor-pointer group"
      >
        <div class="flex items-start gap-3 flex-1 min-w-0">
          <input
            type="checkbox"
            :checked="selectedIds.includes(err.id)"
            :aria-label="`Select ${err.error_code}`"
            class="mt-1 h-4 w-4 rounded border-theme-border accent-rose-600 cursor-pointer shrink-0"
            @click.stop
            @change="$emit('toggleSelect', err.id)"
          />

          <div class="flex-1 min-w-0">
            <div class="flex flex-wrap items-center gap-2 mb-1.5">
              <span class="text-xs text-theme-text font-mono font-bold tracking-tight group-hover:text-rose-700 dark:group-hover:text-rose-400 transition-colors">
                {{ err.error_code }}
              </span>
              <span :class="['text-[10px] px-2 py-0.5 rounded-full border font-bold uppercase tracking-wider', severityColor(err.severity)]">
                {{ err.severity }}
              </span>
              <span :class="['text-[10px] px-2 py-0.5 rounded-full border font-bold uppercase tracking-wider', statusColor(err.status)]">
                {{ err.status }}
              </span>
              <span v-if="err.category" class="text-[10px] px-2 py-0.5 rounded-full bg-theme-surface-subtle text-theme-muted border border-theme-border font-mono">
                {{ err.category }}
              </span>
              <span
                v-if="err.triage?.actionability_label"
                data-test="error-actionability-badge"
                :class="['text-[10px] px-2 py-0.5 rounded-full border font-semibold', actionabilityClasses(err.triage.actionability)]"
              >
                {{ err.triage.actionability_label }}
              </span>
            </div>

            <p class="text-xs text-theme-text truncate max-w-2xl font-mono mb-1.5" :title="err.sample_message">
              {{ err.sample_message }}
            </p>

            <div class="flex flex-wrap items-center gap-2 sm:gap-3 text-[11px] text-theme-muted">
              <span v-if="err.exception_class" class="font-mono text-theme-muted truncate max-w-[240px]">
                {{ err.exception_class }}
              </span>
              <span v-if="err.exception_class" class="text-theme-muted">·</span>
              <span>
                <strong class="text-theme-text font-mono">{{ err.occurrences }}</strong> occurrences
              </span>
              <span class="text-theme-muted">·</span>
              <span>Last seen {{ timeAgo(err.last_seen_at) }}</span>
            </div>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0 pl-7 sm:pl-0" @click.stop>
          <button
            v-if="err.triage?.can_remediate && err.status !== 'resolved'"
            type="button"
            data-test="remediate-error-btn"
            :disabled="remediatingId === err.id"
            class="px-2.5 py-1 rounded-lg border border-sky-500/35 bg-sky-500/10 text-[11px] font-semibold text-sky-700 dark:text-sky-300 hover:bg-sky-600 hover:text-white disabled:opacity-50 cursor-pointer"
            @click="$emit('remediate', err)"
          >
            {{ remediatingId === err.id ? 'Fixing…' : (err.triage.remediation_label || 'Fix & Verify') }}
          </button>
          <button
            v-if="err.status === 'open'"
            type="button"
            :disabled="quickBusyId === err.id"
            class="px-2.5 py-1 rounded-lg border border-amber-500/35 bg-amber-500/10 text-[11px] font-semibold text-amber-800 dark:text-amber-300 hover:bg-amber-500/20 disabled:opacity-50 cursor-pointer"
            @click="$emit('quickStatus', err, 'acknowledged')"
          >
            Ack
          </button>
          <button
            v-if="err.status !== 'resolved'"
            type="button"
            :disabled="quickBusyId === err.id"
            class="px-2.5 py-1 rounded-lg border border-emerald-500/35 bg-emerald-500/10 text-[11px] font-semibold text-emerald-700 dark:text-emerald-300 hover:bg-emerald-600 hover:text-white disabled:opacity-50 cursor-pointer"
            @click="$emit('quickStatus', err, 'resolved')"
          >
            {{ quickBusyId === err.id ? 'Saving…' : 'Resolve' }}
          </button>
          <button
            type="button"
            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-theme-border bg-theme-surface-subtle text-[11px] font-semibold text-theme-text hover:border-rose-500/40 cursor-pointer"
            @click="$emit('selectError', err)"
          >
            <span>Inspect</span>
            <EyeIcon class="w-3.5 h-3.5" />
          </button>
        </div>
      </div>
    </div>

    <!-- Pagination Controls -->
    <div v-if="totalPages > 1" class="px-5 py-3 border-t border-theme-border flex items-center justify-between text-xs bg-theme-surface/[0.01]">
      <span class="text-theme-muted font-mono">
        Page {{ currentPage }} of {{ totalPages }}
      </span>
      <div class="flex items-center gap-2">
        <button
          type="button"
          @click="$emit('goToPage', currentPage - 1)"
          :disabled="currentPage <= 1"
          class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-theme-surface-subtle border border-theme-border text-theme-text hover:text-theme-text hover:bg-theme-surface-subtle transition-colors disabled:opacity-30 disabled:cursor-not-allowed cursor-pointer"
        >
          <ChevronLeftIcon class="w-3.5 h-3.5" />
          <span>Previous</span>
        </button>
        <button
          type="button"
          @click="$emit('goToPage', currentPage + 1)"
          :disabled="currentPage >= totalPages"
          class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-theme-surface-subtle border border-theme-border text-theme-text hover:text-theme-text hover:bg-theme-surface-subtle transition-colors disabled:opacity-30 disabled:cursor-not-allowed cursor-pointer"
        >
          <span>Next</span>
          <ChevronRightIcon class="w-3.5 h-3.5" />
        </button>
      </div>
    </div>
  </div>
</template>
