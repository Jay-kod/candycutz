<template>
  <section class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] shadow-sm overflow-hidden">
    <div class="flex items-center justify-between gap-3 border-b border-[var(--color-border-subtle)] px-4 sm:px-5 py-3.5">
      <div class="flex items-center gap-2.5 min-w-0">
        <div class="h-9 w-9 rounded-xl bg-sky-500/12 border border-sky-500/25 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
          <ClockIcon class="h-4.5 w-4.5" />
        </div>
        <div class="min-w-0">
          <h2 class="font-display text-base font-semibold text-[var(--color-text-primary)] truncate">
            Recent Deployments
          </h2>
          <p class="text-[11px] text-[var(--color-text-muted)] truncate" style="text-align: left; hyphens: none;">
            Inspect runtime and build logs across recent rollouts
          </p>
        </div>
      </div>
      <span
        data-test="deployments-count-badge"
        class="rounded-lg border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] px-2.5 py-1 text-[11px] font-bold tabular-nums text-[var(--color-text-secondary)] shrink-0"
      >
        {{ badgeLabel }}
      </span>
    </div>

    <div class="p-4 sm:p-5">
      <div
        v-if="deployments.length === 0"
        class="rounded-xl border border-dashed border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/40 p-6 text-center"
      >
        <p class="text-xs font-medium text-[var(--color-text-muted)]" style="text-align: center; hyphens: none;">
          No recent Railway deployments recorded yet.
        </p>
      </div>

      <div v-else class="space-y-2.5">
        <article
          v-for="dep in deployments"
          :key="dep.id"
          data-test="railway-deployment-row"
          class="rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/45 p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5"
        >
          <div class="min-w-0 flex-1 space-y-0.5">
            <div class="flex items-center gap-2 flex-wrap">
              <span class="text-xs sm:text-sm font-bold text-[var(--color-text-primary)]">
                {{ dep.service_name || 'Service' }}
              </span>
              <span
                class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider border"
                :class="getStatusPillClasses(dep.status)"
              >
                {{ dep.status }}
              </span>
            </div>
            <p class="text-[11px] font-mono text-[var(--color-text-muted)] truncate" style="text-align: left; hyphens: none;">
              {{ dep.id.slice(0, 8) }} · {{ formatDate(dep.created_at) }}
            </p>
          </div>

          <div class="flex items-center gap-2 shrink-0 self-end sm:self-center">
            <button
              type="button"
              data-test="view-deployment-logs"
              @click="$emit('view-logs', { id: dep.id, serviceName: dep.service_name, type: 'runtime' })"
              class="min-h-[32px] px-2.5 py-1 rounded-lg border border-[var(--color-border)] bg-[var(--color-bg-secondary)] hover:border-rose-500/45 text-[11px] font-semibold text-[var(--color-text-primary)] cursor-pointer"
            >
              Runtime Logs
            </button>
            <button
              type="button"
              data-test="view-build-logs"
              @click="$emit('view-logs', { id: dep.id, serviceName: dep.service_name, type: 'build' })"
              class="min-h-[32px] px-2.5 py-1 rounded-lg border border-[var(--color-border)] bg-[var(--color-bg-secondary)] hover:border-sky-500/45 text-[11px] font-semibold text-[var(--color-text-primary)] cursor-pointer"
            >
              Build Logs
            </button>
          </div>
        </article>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed } from 'vue';
import { ClockIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
  deployments: { type: Array, default: () => [] },
  shippingStats: { type: Object, default: () => ({}) },
});

defineEmits(['view-logs']);

const badgeLabel = computed(() => {
  const total = Number(props.shippingStats?.total_ships ?? 0);
  if (total > 0) {
    const totalLabel = props.shippingStats?.has_more ? `${total}+` : String(total);
    return `${props.deployments.length} of ${totalLabel} ships`;
  }
  return `${props.deployments.length} recent`;
});

function getStatusPillClasses(status) {
  const s = String(status || '').toUpperCase();
  if (s === 'SUCCESS') return 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/30';
  if (['BUILDING', 'DEPLOYING', 'INITIALIZING', 'WAITING', 'QUEUED'].includes(s)) {
    return 'bg-sky-500/15 text-sky-700 dark:text-sky-300 border-sky-500/30';
  }
  if (['FAILED', 'CRASHED'].includes(s)) {
    return 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border-rose-500/30';
  }
  return 'bg-slate-500/15 text-slate-700 dark:text-slate-300 border-slate-500/25';
}

function formatDate(raw) {
  if (!raw) return '—';
  const d = new Date(raw);
  return Number.isNaN(d.getTime()) ? raw : d.toLocaleString();
}
</script>
