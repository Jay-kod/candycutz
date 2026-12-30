<template>
  <section data-test="railway-volumes-section" class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] shadow-sm overflow-hidden">
    <div class="flex items-center justify-between gap-3 border-b border-[var(--color-border-subtle)] px-4 sm:px-5 py-3.5">
      <div class="flex items-center gap-2.5 min-w-0">
        <div class="h-9 w-9 rounded-xl bg-amber-500/12 border border-amber-500/25 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
          <CircleStackIcon class="h-4.5 w-4.5" />
        </div>
        <div class="min-w-0">
          <h2 class="font-display text-base font-semibold text-[var(--color-text-primary)] truncate">
            Persistent Volumes
          </h2>
          <p class="text-[11px] text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
            Attached Railway disk usage and remaining storage
          </p>
        </div>
      </div>
      <span class="rounded-lg border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] px-2.5 py-1 text-[11px] font-bold tabular-nums text-[var(--color-text-secondary)] shrink-0">
        {{ volumes.length }} {{ volumes.length === 1 ? 'volume' : 'volumes' }}
      </span>
    </div>

    <div class="p-4 sm:p-5">
      <div
        v-if="volumes.length === 0"
        class="rounded-xl border border-dashed border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/40 p-6 text-center"
      >
        <p class="text-xs font-medium text-[var(--color-text-muted)]" style="text-align: center; hyphens: none;">
          No persistent volumes attached in this environment.
        </p>
      </div>

      <div v-else class="space-y-3">
        <article
          v-for="vol in volumes"
          :key="vol.id || vol.name"
          data-test="railway-volume-card"
          class="rounded-xl border p-3.5 space-y-2.5"
          :class="getVolumeCardClasses(vol.status)"
        >
          <div class="flex items-start justify-between gap-2 min-w-0">
            <div class="min-w-0 flex-1">
              <div class="flex items-center gap-2 flex-wrap">
                <h3 class="text-sm font-bold text-[var(--color-text-primary)]">
                  {{ vol.name }}
                </h3>
                <span
                  v-if="vol.service_name"
                  class="px-2 py-0.5 rounded-md border border-[var(--color-border)] bg-[var(--color-bg-secondary)] text-[10px] font-semibold text-[var(--color-text-secondary)]"
                >
                  {{ vol.service_name }}
                </span>
              </div>
              <p class="mt-0.5 text-[11px] font-mono text-[var(--color-text-muted)] break-all" style="text-align: left; hyphens: none;">
                {{ vol.mount_path }} <span v-if="vol.region">· {{ vol.region }}</span>
              </p>
            </div>
            <span
              class="shrink-0 px-2 py-0.5 rounded-lg text-[10px] font-bold uppercase tracking-wider border"
              :class="getBadgeClasses(vol.status)"
            >
              {{ vol.state || vol.status }}
            </span>
          </div>

          <div class="space-y-1">
            <div class="flex items-center justify-between gap-2 text-[11px] font-mono">
              <span class="font-semibold text-[var(--color-text-primary)]">
                {{ Number(vol.used_mb || 0).toFixed(1) }} MB / {{ vol.size_mb || 0 }} MB
              </span>
              <span
                class="font-bold"
                :class="vol.status === 'critical' ? 'text-rose-600 dark:text-rose-400' : vol.status === 'warning' ? 'text-amber-600 dark:text-amber-300' : 'text-emerald-600 dark:text-emerald-400'"
              >
                {{ Number(vol.used_percent || 0).toFixed(1) }}% used
              </span>
            </div>
            <div class="h-2 w-full rounded-full bg-[var(--color-bg-tertiary)] overflow-hidden">
              <div
                class="h-full rounded-full transition-all"
                :class="vol.status === 'critical' ? 'bg-rose-500' : vol.status === 'warning' ? 'bg-amber-500' : 'bg-emerald-500'"
                :style="{ width: `${Math.min(100, Number(vol.used_percent || 0))}%` }"
              ></div>
            </div>
          </div>
        </article>
      </div>
    </div>
  </section>
</template>

<script setup>
import { CircleStackIcon } from '@heroicons/vue/24/outline';

defineProps({
  volumes: { type: Array, default: () => [] },
});

function getVolumeCardClasses(status) {
  if (status === 'critical') return 'bg-rose-50/75 border-rose-300/70 dark:bg-rose-500/[0.08] dark:border-rose-500/30';
  if (status === 'warning') return 'bg-amber-50/75 border-amber-300/70 dark:bg-amber-500/[0.08] dark:border-amber-500/30';
  return 'bg-[var(--color-bg-tertiary)]/50 border-[var(--color-border)]';
}

function getBadgeClasses(status) {
  if (status === 'critical') return 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border-rose-500/30';
  if (status === 'warning') return 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border-amber-500/30';
  return 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/30';
}
</script>
