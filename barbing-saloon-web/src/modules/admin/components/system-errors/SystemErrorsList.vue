<script setup>
import {
  ExclamationCircleIcon,
  CheckCircleIcon,
  ArrowPathIcon,
  EyeIcon,
  ChevronLeftIcon,
  ChevronRightIcon,
} from '@heroicons/vue/24/outline'

defineProps({
  errors: {
    type: Array,
    default: () => [],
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

defineEmits(['selectError', 'goToPage'])
</script>

<template>
  <div class="rounded-2xl bg-theme-surface border border-theme-border overflow-hidden shadow-xl">
    <!-- Header -->
    <div class="px-5 py-4 border-b border-theme-border flex items-center justify-between bg-theme-surface/[0.02]">
      <div class="flex items-center gap-3">
        <div class="w-8 h-8 rounded-lg bg-rose-500/10 border border-rose-500/20 flex items-center justify-center">
          <ExclamationCircleIcon class="w-4 h-4 text-rose-700 dark:text-rose-400" />
        </div>
        <div>
          <h2 class="text-sm font-bold text-theme-text tracking-tight">Active Incident Signatures</h2>
          <p class="text-xs text-theme-muted">Classified error clusters recorded by platform observability</p>
        </div>
      </div>
      <span class="text-xs font-mono text-theme-muted font-medium">
        {{ totalCount }} Total Records
      </span>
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
    <div v-else class="divide-y divide-white/[0.06]">
      <div
        v-for="err in errors"
        :key="err.id"
        @click="$emit('selectError', err)"
        class="px-5 py-4 flex items-center justify-between gap-4 hover:bg-theme-surface/[0.02] transition-colors cursor-pointer group"
      >
        <div class="flex-1 min-w-0">
          <div class="flex items-center gap-2 mb-1.5">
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
          </div>

          <p class="text-xs text-theme-text truncate max-w-2xl font-mono mb-1.5" :title="err.sample_message">
            {{ err.sample_message }}
          </p>

          <div class="flex items-center gap-3 text-[11px] text-theme-muted">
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

        <div class="flex items-center gap-2 shrink-0">
          <span class="text-[11px] text-theme-muted group-hover:text-theme-text transition-colors hidden sm:inline-block">
            Inspect
          </span>
          <EyeIcon class="w-4 h-4 text-theme-muted group-hover:text-theme-text transition-colors" />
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
          class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-theme-surface-subtle border border-theme-border text-theme-text hover:text-theme-text hover:bg-theme-surface-subtle transition-colors disabled:opacity-30 disabled:cursor-not-allowed"
        >
          <ChevronLeftIcon class="w-3.5 h-3.5" />
          <span>Previous</span>
        </button>
        <button
          type="button"
          @click="$emit('goToPage', currentPage + 1)"
          :disabled="currentPage >= totalPages"
          class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-theme-surface-subtle border border-theme-border text-theme-text hover:text-theme-text hover:bg-theme-surface-subtle transition-colors disabled:opacity-30 disabled:cursor-not-allowed"
        >
          <span>Next</span>
          <ChevronRightIcon class="w-3.5 h-3.5" />
        </button>
      </div>
    </div>
  </div>
</template>

