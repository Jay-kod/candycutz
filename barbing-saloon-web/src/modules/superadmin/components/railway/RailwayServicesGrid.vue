<template>
  <section class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] shadow-sm overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--color-border-subtle)] px-4 sm:px-5 py-3.5">
      <div class="flex items-center gap-2.5 min-w-0">
        <div class="h-9 w-9 rounded-xl bg-rose-500/12 border border-rose-500/25 text-rose-500 flex items-center justify-center shrink-0">
          <CubeIcon class="h-4.5 w-4.5" />
        </div>
        <div class="min-w-0">
          <h2 class="font-display text-base font-semibold text-[var(--color-text-primary)] truncate">
            Active Services
          </h2>
          <p class="text-[11px] text-[var(--color-text-muted)] truncate" style="text-align: left; hyphens: none;">
            Current deployment status, endpoint health, and remote controls
          </p>
        </div>
      </div>

      <div class="flex items-center gap-2 shrink-0">
        <button
          v-if="services.length > 0"
          type="button"
          data-test="railway-probe-btn"
          :disabled="probing"
          @click="$emit('probe-services')"
          class="min-h-[32px] px-3 py-1 rounded-xl border border-emerald-500/35 bg-emerald-500/10 hover:bg-emerald-500/20 text-[11px] font-bold text-emerald-700 dark:text-emerald-300 cursor-pointer transition-colors disabled:opacity-60"
        >
          {{ probing ? 'Checking...' : 'Check Health' }}
        </button>
        <span class="rounded-lg border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] px-2.5 py-1 text-[11px] font-bold tabular-nums text-[var(--color-text-secondary)]">
          {{ services.length }} services
        </span>
      </div>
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
            <div class="flex items-center gap-1.5 shrink-0">
              <span
                v-if="probesByService[svc.id]"
                data-test="service-probe-badge"
                class="inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-mono font-bold border"
                :class="probesByService[svc.id].ok
                  ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/30'
                  : 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border-rose-500/30'"
              >
                {{ probesByService[svc.id].ok
                  ? `${probesByService[svc.id].status_code} · ${probesByService[svc.id].latency_ms}ms`
                  : (probesByService[svc.id].error || 'ERR') }}
              </span>
              <span
                class="inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-bold uppercase tracking-wider border"
                :class="getStatusPillClasses(svc.status)"
              >
                {{ svc.status || 'UNKNOWN' }}
              </span>
            </div>
          </div>

          <p
            v-if="svc.commit_message"
            class="text-xs text-[var(--color-text-secondary)] line-clamp-2"
            style="text-align: left; hyphens: none;"
          >
            {{ svc.commit_message }}
          </p>

          <div
            v-if="svc.usage || svc.ships_count !== undefined"
            class="flex flex-wrap items-center gap-2 text-[10px] font-mono text-[var(--color-text-muted)]"
          >
            <template v-if="svc.usage">
              <span class="font-bold text-[var(--color-text-primary)]">${{ Number(svc.usage.current_spend_usd || 0).toFixed(2) }}</span>
              <span>·</span>
              <span>{{ Number(svc.usage.cpu_vcpu_min || 0).toLocaleString() }} vCPUm</span>
              <span>·</span>
              <span>{{ Number(svc.usage.memory_gb_min || 0).toLocaleString() }} GBm RAM</span>
            </template>
            <span
              v-if="svc.ships_count !== undefined && svc.ships_count !== null"
              data-test="service-ships-badge"
              class="px-1.5 py-0.5 rounded bg-[var(--color-bg-secondary)] border border-[var(--color-border)] font-bold text-[var(--color-text-secondary)]"
            >
              {{ svc.ships_count }} {{ Number(svc.ships_count) === 1 ? 'ship' : 'ships' }}
            </span>
          </div>

          <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-black/10 dark:border-white/10">
            <a
              v-if="svc.url"
              :href="normalizeUrl(svc.url)"
              target="_blank"
              rel="noopener noreferrer"
              class="min-w-0 flex-1 text-[11px] font-mono text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)] truncate"
            >
              {{ svc.url }}
            </a>
            <span v-else class="text-[11px] text-[var(--color-text-muted)] flex-1">Internal service</span>

            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
              <button
                v-if="svc.latest_deployment_id"
                type="button"
                data-test="view-service-logs"
                @click="$emit('view-logs', { id: svc.latest_deployment_id, serviceName: svc.name, type: 'runtime' })"
                class="min-h-[30px] px-2.5 py-1 rounded-lg border border-[var(--color-border)] bg-[var(--color-bg-secondary)] hover:border-rose-500/45 text-[11px] font-bold text-[var(--color-text-primary)] cursor-pointer transition-colors"
              >
                View Logs
              </button>
              <button
                v-if="svc.latest_deployment_id"
                type="button"
                data-test="restart-service-btn"
                :disabled="busyServiceKey === `restart:${svc.latest_deployment_id}`"
                @click="$emit('restart-deployment', { id: svc.latest_deployment_id, serviceName: svc.name })"
                class="min-h-[30px] px-2.5 py-1 rounded-lg border border-amber-500/35 bg-amber-500/10 hover:bg-amber-500/20 text-[11px] font-bold text-amber-800 dark:text-amber-300 cursor-pointer transition-colors disabled:opacity-60"
              >
                {{ busyServiceKey === `restart:${svc.latest_deployment_id}` ? 'Restarting...' : 'Restart' }}
              </button>
              <button
                v-if="svc.id"
                type="button"
                data-test="redeploy-service-btn"
                :disabled="busyServiceKey === `redeploy:${svc.id}`"
                @click="$emit('redeploy-service', { id: svc.id, serviceName: svc.name })"
                class="min-h-[30px] px-2.5 py-1 rounded-lg border border-sky-500/35 bg-sky-500/10 hover:bg-sky-500/20 text-[11px] font-bold text-sky-700 dark:text-sky-300 cursor-pointer transition-colors disabled:opacity-60"
              >
                {{ busyServiceKey === `redeploy:${svc.id}` ? 'Redeploying...' : 'Redeploy' }}
              </button>
            </div>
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
  probesByService: { type: Object, default: () => ({}) },
  probing: { type: Boolean, default: false },
  busyServiceKey: { type: String, default: '' },
});

defineEmits(['view-logs', 'restart-deployment', 'redeploy-service', 'probe-services']);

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
