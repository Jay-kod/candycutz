<script setup>
import { RouterLink } from 'vue-router'
import {
  BugAntIcon,
  ArrowPathIcon,
  ExclamationCircleIcon,
  ShieldExclamationIcon,
  CheckCircleIcon,
  FireIcon,
  CpuChipIcon,
  CheckBadgeIcon,
} from '@heroicons/vue/24/outline'

defineProps({
  loading: {
    type: Boolean,
    default: false,
  },
  resolvingAll: {
    type: Boolean,
    default: false,
  },
  isSuperAdmin: {
    type: Boolean,
    default: false,
  },
  stats: {
    type: Object,
    default: () => ({ total: 0, open: 0, critical: 0, resolved: 0 }),
  },
})

defineEmits(['refresh', 'resolveAllOpen'])
</script>

<template>
  <div class="space-y-6">
    <!-- Executive Title & Actions Bar -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
      <div class="flex items-center gap-3">
        <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-rose-500/20 via-orange-500/10 to-transparent border border-rose-500/30 flex items-center justify-center shadow-lg shadow-rose-500/10">
          <BugAntIcon class="w-6 h-6 text-rose-700 dark:text-rose-400" />
        </div>
        <div>
          <div class="flex items-center gap-2.5">
            <h1 class="text-2xl font-bold tracking-tight text-theme-text">System Errors & Incidents</h1>
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wider bg-rose-500/10 text-rose-700 dark:text-rose-400 border border-rose-500/25">
              Incident Response
            </span>
          </div>
          <p class="text-xs text-theme-muted mt-0.5">Observability error groups, anomaly patterns, and distributed request tracing</p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <RouterLink
          v-if="isSuperAdmin"
          to="/superadmin/operations"
          class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-theme-surface border border-theme-border text-theme-text hover:border-rose-500/40 hover:text-rose-600 dark:hover:text-rose-400 transition-all text-xs font-semibold shadow-sm"
        >
          <CpuChipIcon class="w-4 h-4 text-rose-500" />
          <span>1-Click Operations Auto-Fix</span>
        </RouterLink>

        <button
          v-if="stats.open > 0"
          type="button"
          :disabled="resolvingAll || loading"
          class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-emerald-500/35 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-600 hover:text-white transition-all text-xs font-semibold disabled:opacity-50 shadow-sm cursor-pointer"
          @click="$emit('resolveAllOpen')"
        >
          <CheckBadgeIcon class="w-4 h-4" />
          <span>{{ resolvingAll ? 'Resolving All…' : `Resolve All Open (${stats.open})` }}</span>
        </button>

        <button
          type="button"
          @click="$emit('refresh')"
          :disabled="loading"
          class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-theme-surface border border-theme-border text-theme-text hover:text-theme-text hover:bg-theme-surface-subtle hover:border-theme-border transition-all text-xs font-semibold disabled:opacity-50 shadow-sm cursor-pointer"
        >
          <ArrowPathIcon class="w-3.5 h-3.5" :class="{ 'animate-spin': loading }" />
          <span>{{ loading ? 'Scanning Records…' : 'Refresh Incidents' }}</span>
        </button>
      </div>
    </div>

    <!-- Quick Incident Counters Grid -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
      <!-- Total Groups -->
      <div class="rounded-2xl p-4 bg-theme-surface border border-theme-border relative overflow-hidden group hover:border-theme-border transition-all">
        <div class="flex items-center justify-between mb-2">
          <span class="text-[11px] font-semibold uppercase tracking-wider text-theme-muted">Total Signatures</span>
          <div class="w-7 h-7 rounded-lg bg-theme-surface-subtle border border-theme-border flex items-center justify-center">
            <ExclamationCircleIcon class="w-4 h-4 text-theme-muted" />
          </div>
        </div>
        <p class="text-2xl font-bold text-theme-text tracking-tight">{{ stats.total }}</p>
        <span class="text-[10px] text-theme-muted mt-1 block">Aggregated error signatures</span>
      </div>

      <!-- Open Incidents -->
      <div class="rounded-2xl p-4 bg-theme-surface border border-rose-500/20 relative overflow-hidden group hover:border-rose-500/40 transition-all">
        <div class="flex items-center justify-between mb-2">
          <span class="text-[11px] font-semibold uppercase tracking-wider text-rose-700 dark:text-rose-400">Active Open</span>
          <div class="w-7 h-7 rounded-lg bg-rose-500/10 border border-rose-500/20 flex items-center justify-center">
            <FireIcon class="w-4 h-4 text-rose-700 dark:text-rose-400" />
          </div>
        </div>
        <p class="text-2xl font-bold text-rose-700 dark:text-rose-400 tracking-tight">{{ stats.open }}</p>
        <span class="text-[10px] text-theme-muted mt-1 block">Require operator triage</span>
      </div>

      <!-- Critical Alarms -->
      <div class="rounded-2xl p-4 bg-theme-surface border border-amber-500/20 relative overflow-hidden group hover:border-amber-500/40 transition-all">
        <div class="flex items-center justify-between mb-2">
          <span class="text-[11px] font-semibold uppercase tracking-wider text-amber-700 dark:text-amber-400">Critical Alarms</span>
          <div class="w-7 h-7 rounded-lg bg-amber-500/10 border border-amber-500/20 flex items-center justify-center">
            <ShieldExclamationIcon class="w-4 h-4 text-amber-700 dark:text-amber-400" />
          </div>
        </div>
        <p class="text-2xl font-bold text-amber-700 dark:text-amber-400 tracking-tight">{{ stats.critical }}</p>
        <span class="text-[10px] text-theme-muted mt-1 block">High impact anomalies</span>
      </div>

      <!-- Resolved -->
      <div class="rounded-2xl p-4 bg-theme-surface border border-emerald-500/20 relative overflow-hidden group hover:border-emerald-500/40 transition-all">
        <div class="flex items-center justify-between mb-2">
          <span class="text-[11px] font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Resolved</span>
          <div class="w-7 h-7 rounded-lg bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center">
            <CheckCircleIcon class="w-4 h-4 text-emerald-700 dark:text-emerald-400" />
          </div>
        </div>
        <p class="text-2xl font-bold text-emerald-700 dark:text-emerald-400 tracking-tight">{{ stats.resolved }}</p>
        <span class="text-[10px] text-theme-muted mt-1 block">Closed incident cycles</span>
      </div>
    </div>
  </div>
</template>
