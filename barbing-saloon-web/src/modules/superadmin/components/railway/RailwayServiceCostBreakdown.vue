<template>
  <section data-test="railway-cost-breakdown" class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] shadow-sm overflow-hidden">
    <div class="flex items-center justify-between gap-3 border-b border-[var(--color-border-subtle)] px-4 sm:px-5 py-3.5">
      <div class="flex items-center gap-2.5 min-w-0">
        <div class="h-9 w-9 rounded-xl bg-purple-500/12 border border-purple-500/25 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0">
          <ChartBarIcon class="h-4.5 w-4.5" />
        </div>
        <div class="min-w-0">
          <h2 class="font-display text-base font-semibold text-[var(--color-text-primary)] truncate">
            Cost &amp; Usage by Service
          </h2>
          <p class="text-[11px] text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
            Current billing-cycle share across project services
          </p>
        </div>
      </div>
      <span class="rounded-lg border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] px-2.5 py-1 text-[11px] font-mono font-bold tabular-nums text-[var(--color-text-secondary)] shrink-0">
        {{ serviceUsage.length }} tracked
      </span>
    </div>

    <div class="p-4 sm:p-5">
      <div
        v-if="serviceUsage.length === 0"
        class="rounded-xl border border-dashed border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/40 p-6 text-center"
      >
        <p class="text-xs font-medium text-[var(--color-text-muted)]" style="text-align: center; hyphens: none;">
          Per-service usage breakdown will appear once Railway records metered samples.
        </p>
      </div>

      <div v-else class="space-y-3">
        <article
          v-for="item in serviceUsage"
          :key="item.service_id || item.service_name"
          data-test="railway-service-cost-row"
          class="rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/45 p-3.5 space-y-2"
        >
          <div class="flex items-center justify-between gap-2 min-w-0">
            <span class="text-sm font-bold text-[var(--color-text-primary)] truncate">
              {{ item.service_name }}
            </span>
            <div class="flex items-center gap-2 shrink-0 font-mono">
              <span class="text-xs font-bold text-[var(--color-text-primary)]">
                ${{ Number(item.current_spend_usd || 0).toFixed(2) }}
              </span>
              <span class="px-1.5 py-0.5 rounded bg-[var(--color-bg-secondary)] border border-[var(--color-border)] text-[10px] font-bold text-[var(--color-text-muted)]">
                {{ Number(item.share_percent || 0).toFixed(1) }}%
              </span>
            </div>
          </div>

          <div class="h-1.5 w-full rounded-full bg-[var(--color-bg-secondary)] overflow-hidden">
            <div
              class="h-full rounded-full bg-gradient-to-r from-sky-500 to-purple-500 transition-all"
              :style="{ width: `${Math.min(100, Number(item.share_percent || 0))}%` }"
            ></div>
          </div>

          <div class="flex flex-wrap gap-1.5 text-[10px] font-mono text-[var(--color-text-muted)]">
            <span class="px-2 py-0.5 rounded-md bg-[var(--color-bg-secondary)] border border-[var(--color-border-subtle)]">
              {{ Number(item.cpu_vcpu_min || 0).toLocaleString() }} vCPUm
            </span>
            <span class="px-2 py-0.5 rounded-md bg-[var(--color-bg-secondary)] border border-[var(--color-border-subtle)]">
              {{ Number(item.memory_gb_min || 0).toLocaleString() }} GBm RAM
            </span>
            <span class="px-2 py-0.5 rounded-md bg-[var(--color-bg-secondary)] border border-[var(--color-border-subtle)]">
              {{ Number(item.network_tx_gb || 0).toFixed(2) }} GB TX
            </span>
            <span class="px-2 py-0.5 rounded-md bg-[var(--color-bg-secondary)] border border-[var(--color-border-subtle)]">
              {{ Number(item.disk_gb_min || 0).toLocaleString() }} GBm Disk
            </span>
          </div>
        </article>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ChartBarIcon } from '@heroicons/vue/24/outline';

defineProps({
  serviceUsage: { type: Array, default: () => [] },
});
</script>
