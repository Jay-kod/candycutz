<template>
  <div class="space-y-3.5 w-full min-w-0">
    <!-- Budget / Quota Early Warning Banner -->
    <div
      v-if="summary.quota_status === 'warning' || summary.quota_status === 'critical'"
      data-test="railway-quota-banner"
      role="alert"
      class="rounded-2xl border p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5"
      :class="
        summary.quota_status === 'critical'
          ? 'border-rose-400/70 bg-rose-50/85 dark:bg-rose-500/12 text-rose-900 dark:text-rose-200'
          : 'border-amber-400/70 bg-amber-50/85 dark:bg-amber-500/12 text-amber-900 dark:text-amber-200'
      "
    >
      <div class="flex items-start gap-2.5 min-w-0">
        <ExclamationTriangleIcon class="h-5 w-5 shrink-0 mt-0.5" aria-hidden="true" />
        <div class="min-w-0">
          <p class="text-xs sm:text-sm font-bold" style="text-align: left; hyphens: none;">
            {{ summary.quota_status === 'critical' ? 'Critical Railway Budget Usage' : 'Railway Resource Usage Warning' }}
            ({{ summary.budget_used_percent }}%)
          </p>
          <p class="text-[11px] sm:text-xs opacity-90" style="text-align: left; hyphens: none;">
            Estimated monthly spend is ${{ Number(summary.estimated_monthly_usd || 0).toFixed(2) }} of ${{ Number(summary.monthly_budget_usd || 0).toFixed(2) }} limit.
            <span v-if="summary.days_until_budget_cap !== null && summary.days_until_budget_cap !== undefined" class="font-semibold">
              {{ summary.days_until_budget_cap === 0 ? 'Limit reached.' : `Projected cap in ~${summary.days_until_budget_cap}d.` }}
            </span>
          </p>
        </div>
      </div>
      <span class="px-2.5 py-1 rounded-lg text-[11px] font-mono font-bold uppercase border border-current/25 shrink-0 self-start sm:self-center">
        {{ summary.quota_status }}
      </span>
    </div>

    <!-- 4-Card KPI Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3.5 w-full min-w-0">
      <div class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-3.5 sm:p-4 min-w-0 flex items-center justify-between gap-2">
        <div class="min-w-0 flex-1">
          <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
            Services Online
          </p>
          <p class="mt-0.5 text-lg sm:text-2xl font-display font-semibold text-emerald-600 dark:text-emerald-400 tabular-nums" style="text-align: left; hyphens: none;">
            {{ summary.healthy_services ?? 0 }} <span class="text-xs font-sans text-[var(--color-text-muted)]">/ {{ summary.total_services ?? 0 }}</span>
          </p>
          <p class="text-[11px] leading-tight text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
            {{ summary.failed_services ? `${summary.failed_services} failed` : `${summary.deploying_services ?? 0} deploying` }}
          </p>
        </div>
        <div class="h-9 w-9 sm:h-10 sm:w-10 rounded-xl bg-emerald-500/12 border border-emerald-500/25 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
          <ServerStackIcon class="h-4.5 w-4.5 sm:h-5 sm:w-5" />
        </div>
      </div>

      <div data-test="railway-kpi-spend" class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-3.5 sm:p-4 min-w-0 space-y-1.5">
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0 flex-1">
            <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
              Spend / Budget
            </p>
            <p class="mt-0.5 text-lg sm:text-2xl font-mono font-bold text-[var(--color-text-primary)] tabular-nums" style="text-align: left; hyphens: none;">
              ${{ Number(summary.current_spend_usd ?? summary.estimated_monthly_usd ?? 0).toFixed(2) }}
            </p>
          </div>
          <div class="h-9 w-9 sm:h-10 sm:w-10 rounded-xl bg-rose-500/12 border border-rose-500/25 text-rose-500 flex items-center justify-center shrink-0">
            <CurrencyDollarIcon class="h-4.5 w-4.5 sm:h-5 sm:w-5" />
          </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-1 text-[10px] sm:text-[11px] font-mono text-[var(--color-text-muted)] leading-tight">
          <span>Est. ${{ Number(summary.estimated_monthly_usd || 0).toFixed(2) }} / ${{ Number(summary.monthly_budget_usd || 0).toFixed(0) }}</span>
          <span
            v-if="summary.days_until_budget_cap !== null && summary.days_until_budget_cap !== undefined"
            class="px-1.5 py-0.5 rounded bg-amber-500/15 text-amber-700 dark:text-amber-300 font-bold"
          >
            {{ summary.days_until_budget_cap === 0 ? 'Cap hit' : `~${summary.days_until_budget_cap}d left` }}
          </span>
        </div>
        <div class="h-1.5 w-full rounded-full bg-[var(--color-bg-tertiary)] overflow-hidden">
          <div
            class="h-full rounded-full transition-all"
            :class="summary.quota_status === 'critical' ? 'bg-rose-500' : summary.quota_status === 'warning' ? 'bg-amber-500' : 'bg-emerald-500'"
            :style="{ width: `${Math.min(100, Number(summary.budget_used_percent || 0))}%` }"
          ></div>
        </div>
      </div>

      <div data-test="railway-kpi-compute" class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-3.5 sm:p-4 min-w-0 flex items-center justify-between gap-2">
        <div class="min-w-0 flex-1">
          <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
            CPU &amp; RAM
          </p>
          <p class="mt-0.5 text-sm sm:text-lg font-mono font-semibold text-sky-600 dark:text-sky-400 tabular-nums leading-tight" style="text-align: left; hyphens: none;">
            {{ formatCompact(usage.cpu_vcpu_min) }} vCPUm
          </p>
          <p class="mt-0.5 text-[11px] font-mono text-[var(--color-text-muted)] leading-tight whitespace-normal" style="text-align: left; hyphens: none;">
            {{ formatCompact(usage.memory_gb_min) }} GBm RAM
          </p>
        </div>
        <div class="h-9 w-9 sm:h-10 sm:w-10 rounded-xl bg-sky-500/12 border border-sky-500/25 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
          <CpuChipIcon class="h-4.5 w-4.5 sm:h-5 sm:w-5" />
        </div>
      </div>

      <div data-test="railway-kpi-network" class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-3.5 sm:p-4 min-w-0 flex items-center justify-between gap-2">
        <div class="min-w-0 flex-1">
          <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
            Net &amp; Disk
          </p>
          <p class="mt-0.5 text-sm sm:text-lg font-mono font-semibold text-purple-600 dark:text-purple-400 tabular-nums leading-tight" style="text-align: left; hyphens: none;">
            {{ Number(usage.network_tx_gb || 0).toFixed(2) }} GB TX
          </p>
          <p class="mt-0.5 text-[11px] font-mono text-[var(--color-text-muted)] leading-tight whitespace-normal" style="text-align: left; hyphens: none;">
            {{ formatCompact(usage.disk_gb_min) }} GBm Disk
          </p>
        </div>
        <div class="h-9 w-9 sm:h-10 sm:w-10 rounded-xl bg-purple-500/12 border border-purple-500/25 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0">
          <GlobeAltIcon class="h-4.5 w-4.5 sm:h-5 sm:w-5" />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { CpuChipIcon, CurrencyDollarIcon, ExclamationTriangleIcon, GlobeAltIcon, ServerStackIcon } from '@heroicons/vue/24/outline';

defineProps({
  summary: { type: Object, default: () => ({}) },
  usage: { type: Object, default: () => ({}) },
});

function formatCompact(value) {
  const n = Number(value || 0);
  if (n >= 100000) return `${(n / 1000).toFixed(0)}k`;
  if (n >= 10000) return `${(n / 1000).toFixed(1)}k`;
  return n.toLocaleString(undefined, { maximumFractionDigits: 2 });
}
</script>
