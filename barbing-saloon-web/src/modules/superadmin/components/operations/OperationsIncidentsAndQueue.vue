<template>
  <section class="grid gap-4 lg:grid-cols-2">
    <!-- Open Application Errors -->
    <article class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-5">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
          <h2 class="font-display text-base font-bold text-[var(--color-text-primary)]">
            Open Application Errors ({{ openErrors.length }})
          </h2>
          <p class="text-xs text-[var(--color-text-muted)]">
            Jump directly to the exact stack trace or resolve incidents in-place.
          </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <button
            v-if="openErrors.length > 0"
            type="button"
            :disabled="busyKey === 'resolve_all_open_errors:'"
            class="rounded-lg border px-2.5 py-1 text-[11px] font-semibold transition-colors disabled:opacity-60 cursor-pointer"
            :class="confirmResolveAll
              ? 'border-emerald-600 bg-emerald-600 text-white'
              : 'border-emerald-500/35 bg-emerald-500/10 text-emerald-700 hover:bg-emerald-600 hover:text-white dark:text-emerald-400'"
            @click="handleResolveAllClick"
          >
            {{
              busyKey === 'resolve_all_open_errors:'
                ? 'Resolving…'
                : (confirmResolveAll ? 'Confirm Resolve All?' : 'Resolve All Open')
            }}
          </button>
          <RouterLink
            to="/superadmin/system-errors"
            class="text-xs font-semibold text-rose-500 hover:underline"
          >
            View All Errors
          </RouterLink>
        </div>
      </div>

      <div
        v-if="openErrors.length === 0"
        class="mt-4 rounded-xl border border-emerald-500/25 bg-emerald-500/5 p-4 text-xs text-emerald-700 dark:text-emerald-400"
      >
        Zero open application error groups.
      </div>

      <div v-else class="mt-4 space-y-2.5">
        <div
          v-for="err in openErrors"
          :key="err.id"
          class="rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-primary)] p-3"
        >
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
              <span
                class="rounded-full border px-2 py-0.5 text-[10px] font-bold uppercase"
                :class="err.severity === 'critical'
                  ? 'border-rose-500/40 bg-rose-500/10 text-rose-500'
                  : 'border-amber-500/40 bg-amber-500/10 text-amber-600 dark:text-amber-400'"
              >
                {{ err.severity }}
              </span>
              <code class="text-[11px] font-semibold text-[var(--color-text-primary)]">
                {{ err.error_code }}
              </code>
            </div>
            <span class="text-[10px] tabular-nums text-[var(--color-text-muted)]">
              {{ err.occurrences }}× seen
            </span>
          </div>

          <p class="mt-1.5 break-words text-xs font-medium text-[var(--color-text-secondary)]">
            {{ err.sample_message }}
          </p>
          <p v-if="err.how_to_fix?.[0]" class="mt-1 text-[11px] text-[var(--color-text-muted)]">
            Fix hint: {{ err.how_to_fix[0] }}
          </p>

          <div class="mt-2.5 flex flex-wrap items-center gap-2">
            <RouterLink
              :to="err.redirect_to"
              class="inline-flex items-center gap-1 rounded-lg border border-[var(--color-border)] bg-[var(--color-bg-secondary)] px-2.5 py-1 text-[11px] font-semibold text-[var(--color-text-primary)] hover:border-rose-500/40 hover:text-rose-500"
            >
              <span>Inspect Exact Error</span>
              <ArrowTopRightOnSquareIcon class="h-3 w-3" />
            </RouterLink>
            <RouterLink
              v-if="err.last_request_id"
              :to="`/superadmin/system-errors?trace=${encodeURIComponent(err.last_request_id)}`"
              class="inline-flex items-center gap-1 rounded-lg border border-indigo-500/30 bg-indigo-500/10 px-2.5 py-1 text-[11px] font-semibold text-indigo-600 hover:bg-indigo-600 hover:text-white dark:text-indigo-300"
            >
              <span>Trace {{ err.last_request_id }}</span>
            </RouterLink>
            <button
              type="button"
              :disabled="busyKey === `resolve_error_group:${err.id}`"
              class="inline-flex items-center gap-1 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-2.5 py-1 text-[11px] font-semibold text-emerald-600 hover:bg-emerald-600 hover:text-white disabled:opacity-60 dark:text-emerald-400 cursor-pointer"
              @click="$emit('remediate', { action: 'resolve_error_group', error_group_id: err.id })"
            >
              <span>{{ busyKey === `resolve_error_group:${err.id}` ? 'Resolving…' : 'Mark Resolved' }}</span>
            </button>
          </div>
        </div>
      </div>
    </article>

    <!-- Failed Background Jobs -->
    <article class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-5">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
          <h2 class="font-display text-base font-bold text-[var(--color-text-primary)]">
            Failed Background Jobs ({{ failedJobs.length }})
          </h2>
          <p class="text-xs text-[var(--color-text-muted)]">
            Dead-letter queue jobs that can be retried or cleared safely.
          </p>
        </div>

        <div v-if="failedJobs.length > 0" class="flex flex-wrap items-center gap-2">
          <button
            type="button"
            :disabled="busyKey === 'retry_all_failed_jobs:'"
            class="rounded-lg bg-rose-600 px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-rose-500 disabled:opacity-60 cursor-pointer"
            @click="$emit('remediate', { action: 'retry_all_failed_jobs' })"
          >
            {{ busyKey === 'retry_all_failed_jobs:' ? 'Retrying…' : 'Retry All' }}
          </button>
          <button
            type="button"
            :disabled="busyKey === 'clear_all_failed_jobs:'"
            class="rounded-lg border px-2.5 py-1.5 text-[11px] font-semibold transition-colors disabled:opacity-60 cursor-pointer"
            :class="confirmClearAllJobs
              ? 'border-rose-500 bg-rose-600 text-white'
              : 'border-[var(--color-border)] text-[var(--color-text-muted)] hover:border-rose-500/40 hover:text-rose-500'"
            @click="handleClearAllJobsClick"
          >
            {{
              busyKey === 'clear_all_failed_jobs:'
                ? 'Clearing…'
                : (confirmClearAllJobs ? 'Confirm Clear All?' : 'Clear All')
            }}
          </button>
        </div>
      </div>

      <div
        v-if="failedJobs.length === 0"
        class="mt-4 rounded-xl border border-emerald-500/25 bg-emerald-500/5 p-4 text-xs text-emerald-700 dark:text-emerald-400"
      >
        Background queue is clean — zero failed jobs.
      </div>

      <div v-else class="mt-4 space-y-2.5">
        <div
          v-for="job in failedJobs"
          :key="job.id"
          class="rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-primary)] p-3"
        >
          <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="text-xs font-bold text-[var(--color-text-primary)]">
              #{{ job.id }} · {{ job.command_name }}
            </span>
            <span class="text-[10px] text-[var(--color-text-muted)]">
              queue: {{ job.queue }}
            </span>
          </div>
          <code class="mt-1 block break-words font-mono text-[11px] text-rose-600 dark:text-rose-300">
            {{ job.error_summary }}
          </code>
          <div class="mt-2.5 flex flex-wrap items-center gap-2">
            <button
              type="button"
              :disabled="busyKey === `retry_failed_job:${job.id}`"
              class="rounded-lg border border-indigo-500/30 bg-indigo-500/10 px-2.5 py-1 text-[11px] font-semibold text-indigo-600 hover:bg-indigo-600 hover:text-white disabled:opacity-60 dark:text-indigo-400 cursor-pointer"
              @click="$emit('remediate', { action: 'retry_failed_job', job_id: job.id })"
            >
              {{ busyKey === `retry_failed_job:${job.id}` ? 'Retrying…' : 'Retry Job' }}
            </button>
            <button
              type="button"
              :disabled="busyKey === `dismiss_failed_job:${job.id}`"
              class="rounded-lg border px-2.5 py-1 text-[11px] font-semibold transition-colors disabled:opacity-60 cursor-pointer"
              :class="pendingDismissId === job.id
                ? 'border-rose-500 bg-rose-600 text-white hover:bg-rose-500'
                : 'border-[var(--color-border)] text-[var(--color-text-muted)] hover:border-rose-500/40 hover:text-rose-500'"
              @click="handleDismissClick(job.id)"
            >
              {{
                busyKey === `dismiss_failed_job:${job.id}`
                  ? 'Removing…'
                  : (pendingDismissId === job.id ? 'Confirm Dismiss?' : 'Dismiss')
              }}
            </button>
          </div>
        </div>
      </div>
    </article>
  </section>
</template>

<script setup>
import { ref, onUnmounted } from 'vue';
import { RouterLink } from 'vue-router';
import { ArrowTopRightOnSquareIcon } from '@heroicons/vue/24/outline';

defineProps({
  openErrors: { type: Array, default: () => [] },
  failedJobs: { type: Array, default: () => [] },
  busyKey: { type: String, default: '' },
});

const emit = defineEmits(['remediate']);

const pendingDismissId = ref(null);
const confirmResolveAll = ref(false);
const confirmClearAllJobs = ref(false);
let dismissTimer = null;
let resolveAllTimer = null;
let clearAllTimer = null;

function handleDismissClick(jobId) {
  if (pendingDismissId.value === jobId) {
    clearTimeout(dismissTimer);
    pendingDismissId.value = null;
    emit('remediate', { action: 'dismiss_failed_job', job_id: jobId });
    return;
  }

  pendingDismissId.value = jobId;
  clearTimeout(dismissTimer);
  dismissTimer = setTimeout(() => {
    pendingDismissId.value = null;
  }, 4000);
}

function handleResolveAllClick() {
  if (confirmResolveAll.value) {
    clearTimeout(resolveAllTimer);
    confirmResolveAll.value = false;
    emit('remediate', { action: 'resolve_all_open_errors' });
    return;
  }

  confirmResolveAll.value = true;
  clearTimeout(resolveAllTimer);
  resolveAllTimer = setTimeout(() => {
    confirmResolveAll.value = false;
  }, 4000);
}

function handleClearAllJobsClick() {
  if (confirmClearAllJobs.value) {
    clearTimeout(clearAllTimer);
    confirmClearAllJobs.value = false;
    emit('remediate', { action: 'clear_all_failed_jobs' });
    return;
  }

  confirmClearAllJobs.value = true;
  clearTimeout(clearAllTimer);
  clearAllTimer = setTimeout(() => {
    confirmClearAllJobs.value = false;
  }, 4000);
}

onUnmounted(() => {
  clearTimeout(dismissTimer);
  clearTimeout(resolveAllTimer);
  clearTimeout(clearAllTimer);
});
</script>
