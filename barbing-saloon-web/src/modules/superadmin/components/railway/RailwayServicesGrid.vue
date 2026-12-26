<template>
  <section class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] shadow-sm overflow-hidden">
    <div class="flex items-center justify-between gap-3 border-b border-[var(--color-border-subtle)] px-4 sm:px-5 py-3.5">
      <div class="flex items-center gap-2.5 min-w-0">
        <div class="h-9 w-9 rounded-xl bg-rose-500/12 border border-rose-500/25 text-rose-500 flex items-center justify-center shrink-0">
          <CubeIcon class="h-4.5 w-4.5" />
        </div>
        <div class="min-w-0">
          <h2 class="font-display text-base font-semibold text-[var(--color-text-primary)] truncate">
            Active Services
          </h2>
          <p class="text-[11px] text-[var(--color-text-muted)] truncate" style="text-align: left; hyphens: none;">
            Current deployment status per Railway service
          </p>
        </div>
      </div>
      <span class="rounded-lg border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] px-2.5 py-1 text-[11px] font-bold tabular-nums text-[var(--color-text-secondary)]">
        {{ services.length }} services
      </span>
    </div>

    <div class="p-4 sm:p-5">
      <div
        v-if="services.length === 0"
        class="rounded-xl border border-dashed border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/40 p-6 text-center"
      >
        <p class="text-xs font-medium text-[var(--color-text-muted)]" style="text-align: center; hyphens: none;">
          No Railway services found for this environment.
        </p>
      </div>

      <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <article
          v-for="svc in services"
          :key="svc.id || svc.name"
          data-test="railway-service-card"
          class="rounded-2xl border p-3.5 sm:p-4 space-y-2.5 transition-colors"
          :class="getServiceCardClasses(svc.status)"
        >
          <div class="flex items-start justify-between gap-2.5 min-w-0">
            <div class="min-w-0 flex-1">
              <h3 class="text-sm font-bold text-[var(--color-text-primary)] truncate">
                {{ svc.name }}
              </h3>
              <p class="text-[11px] font-mono text-[var(--color-text-muted)] truncate" style="text-align: left; hyphens: none;">
                {{ formatDate(svc.deployed_at) }}
                <span v-if="svc.commit_hash"> · {{ svc.commit_hash }}</span>
              </p>
            </div>
            <span
              class="shrink-0 inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-bold uppercase tracking-wider border"
              :class="getStatusPillClasses(svc.status)"
            >
              {{ svc.status || 'UNKNOWN' }}
            </span>
          </div>

          <p
            v-if="svc.commit_message"
            class="text-xs text-[var(--color-text-secondary)] line-clamp-2"
            style="text-align: left; hyphens: none;"
          >
            {{ svc.commit_message }}
          </p>

          <div class="flex items-center justify-between gap-2 pt-1.5 border-t border-black/10 dark:border-white/10">
            <a
              v-if="svc.url"
              :href="normalizeUrl(svc.url)"
              target="_blank"
              rel="noopener noreferrer"
              class="text-[11px] font-mono text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)] truncate"
            >
              {{ svc.url }}
            </a>
            <span v-else class="text-[11px] text-[var(--color-text-muted)]">Internal service</span>

            <button
              v-if="svc.latest_deployment_id"
              type="button"
              data-test="view-service-logs"
              @click="$emit('view-logs', { id: svc.latest_deployment_id, serviceName: svc.name, type: 'runtime' })"
              class="shrink-0 min-h-[32px] px-3 py-1 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] hover:border-rose-500/45 text-[11px] font-bold text-[var(--color-text-primary)] cursor-pointer transition-colors"
            >
              View Logs
            </button>
          </div>
        </article>
      </div>
    </div>
  </section>
</template>

<script setup>
import { CubeIcon } from '@heroicons/vue/24/outline';

defineProps({
  services: { type: Array, default: () => [] },
});

defineEmits(['view-logs']);

function getServiceCardClasses(status) {
  const s = String(status || '').toUpperCase();
  if (s === 'SUCCESS') return 'bg-emerald-50/75 border-emerald-300/65 dark:bg-emerald-500/[0.08] dark:border-emerald-500/25';
  if (['BUILDING', 'DEPLOYING', 'INITIALIZING', 'WAITING', 'QUEUED'].includes(s)) {
    return 'bg-sky-50/75 border-sky-300/65 dark:bg-sky-500/[0.08] dark:border-sky-500/25';
  }
  if (['FAILED', 'CRASHED', 'REMOVED'].includes(s)) {
    return 'bg-rose-50/80 border-rose-300/70 dark:bg-rose-500/[0.09] dark:border-rose-500/30';
  }
  return 'bg-[var(--color-bg-tertiary)]/55 border-[var(--color-border)]';
}

function getStatusPillClasses(status) {
  const s = String(status || '').toUpperCase();
  if (s === 'SUCCESS') return 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/30';
  if (['BUILDING', 'DEPLOYING', 'INITIALIZING', 'WAITING', 'QUEUED'].includes(s)) {
    return 'bg-sky-500/15 text-sky-700 dark:text-sky-300 border-sky-500/30';
  }
  if (['FAILED', 'CRASHED', 'REMOVED'].includes(s)) {
    return 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border-rose-500/30';
  }
  return 'bg-slate-500/15 text-slate-700 dark:text-slate-300 border-slate-500/25';
}

function formatDate(raw) {
  if (!raw) return 'No deployment yet';
  const d = new Date(raw);
  return Number.isNaN(d.getTime()) ? raw : d.toLocaleString();
}

function normalizeUrl(url) {
  return /^https?:\/\//i.test(url) ? url : `https://${url}`;
}
</script>
