<template>
  <section class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <h2 class="font-display text-lg font-bold text-[var(--color-text-primary)]">
          Priority Actionable Issues
        </h2>
        <p class="text-xs text-[var(--color-text-muted)]">
          Exact errors detected, how each affects the system, steps to resolve, and direct fix links.
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <button
          v-if="hasAutoFixableIssues"
          type="button"
          :disabled="busyKey === 'auto_fix_all:'"
          class="inline-flex items-center gap-1.5 rounded-xl bg-rose-600 px-3.5 py-1.5 text-xs font-semibold text-white shadow-xs transition-colors hover:bg-rose-500 disabled:opacity-60 cursor-pointer"
          @click="$emit('remediate', { action: 'auto_fix_all' })"
        >
          <WrenchScrewdriverIcon class="h-3.5 w-3.5" />
          <span>{{ busyKey === 'auto_fix_all:' ? 'Fixing All…' : `Fix All Auto-Fixable (${autoFixableCount})` }}</span>
        </button>
        <span
          v-if="issues.length > 0"
          class="rounded-full border border-rose-500/30 bg-rose-500/10 px-3 py-1 text-xs font-semibold text-rose-600 dark:text-rose-400"
        >
          {{ issues.length }} active {{ issues.length === 1 ? 'issue' : 'issues' }}
        </span>
      </div>
    </div>

    <div
      v-if="issues.length === 0"
      class="flex items-center gap-3 rounded-2xl border border-emerald-500/30 bg-emerald-500/5 p-5"
    >
      <CheckCircleIcon class="h-7 w-7 shrink-0 text-emerald-500" />
      <div>
        <p class="text-sm font-bold text-emerald-700 dark:text-emerald-400">
          All Systems Effective — Zero Active Issues
        </p>
        <p class="text-xs text-[var(--color-text-muted)]">
          Every monitored component passed inspection with no blocking errors or warnings.
        </p>
      </div>
    </div>

    <div v-else class="grid gap-3">
      <article
        v-for="issue in issues"
        :key="issue.id"
        class="rounded-2xl border p-4 sm:p-5 transition-colors"
        :class="issue.severity === 'critical'
          ? 'border-rose-500/40 bg-rose-500/[0.04]'
          : 'border-amber-500/35 bg-amber-500/[0.04]'"
      >
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
          <div class="min-w-0 flex-1 space-y-2.5">
            <div class="flex flex-wrap items-center gap-2">
              <span
                class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider"
                :class="issue.severity === 'critical'
                  ? 'border-rose-500/40 bg-rose-500/15 text-rose-600 dark:text-rose-400'
                  : 'border-amber-500/40 bg-amber-500/15 text-amber-700 dark:text-amber-400'"
              >
                {{ issue.severity }}
              </span>
              <span class="rounded-full border border-[var(--color-border)] bg-[var(--color-bg-secondary)] px-2.5 py-0.5 text-[11px] font-medium text-[var(--color-text-secondary)]">
                {{ issue.component_name }}
              </span>
            </div>

            <h3 class="text-sm font-bold text-[var(--color-text-primary)] sm:text-base">
              {{ issue.title }}
            </h3>

            <p class="text-xs font-medium text-[var(--color-text-secondary)]">
              <span class="font-semibold text-[var(--color-text-primary)]">Impact:</span>
              {{ issue.effectiveness_impact }}
            </p>

            <div class="rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-primary)] px-3 py-2">
              <p class="text-[10px] font-bold uppercase tracking-wider text-[var(--color-text-muted)]">
                Specific Error
              </p>
              <code class="mt-0.5 block break-words font-mono text-xs text-rose-600 dark:text-rose-300">
                {{ issue.specific_error }}
              </code>
            </div>

            <div v-if="issue.how_to_fix?.length" class="space-y-1">
              <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-muted)]">
                How to Fix
              </p>
              <ol class="list-decimal space-y-1 pl-4 text-xs text-[var(--color-text-secondary)]">
                <li v-for="(step, idx) in issue.how_to_fix" :key="idx">
                  {{ step }}
                </li>
              </ol>
            </div>
          </div>

          <div class="flex shrink-0 flex-wrap items-center gap-2 lg:flex-col lg:items-stretch lg:w-52">
            <button
              v-if="issue.quick_fix"
              type="button"
              :disabled="isActionBusy(issue.quick_fix)"
              class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-rose-600 px-3.5 py-2 text-xs font-semibold text-white transition-colors hover:bg-rose-500 disabled:opacity-60 cursor-pointer"
              @click="$emit('remediate', { action: issue.quick_fix.action, ...(issue.quick_fix.params || {}) })"
            >
              <WrenchScrewdriverIcon class="h-4 w-4" />
              <span>{{ isActionBusy(issue.quick_fix) ? 'Applying…' : issue.quick_fix.label }}</span>
            </button>

            <RouterLink
              v-if="issue.redirect_to"
              :to="issue.redirect_to"
              class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] px-3.5 py-2 text-xs font-semibold text-[var(--color-text-primary)] transition-colors hover:border-rose-500/40 hover:text-rose-500"
            >
              <span>{{ issue.redirect_label || 'Go to Error / Source' }}</span>
              <ArrowTopRightOnSquareIcon class="h-3.5 w-3.5" />
            </RouterLink>
          </div>
        </div>
      </article>
    </div>
  </section>
</template>

<script setup>
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import {
  CheckCircleIcon,
  WrenchScrewdriverIcon,
  ArrowTopRightOnSquareIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
  issues: { type: Array, default: () => [] },
  busyKey: { type: String, default: '' },
});

defineEmits(['remediate']);

const autoFixableCount = computed(
  () => props.issues.filter((i) => Boolean(i?.quick_fix?.action)).length,
);
const hasAutoFixableIssues = computed(() => autoFixableCount.value > 0);

function isActionBusy(quickFix) {
  if (!props.busyKey || !quickFix) return false;
  const key = buildActionKey(quickFix.action, quickFix.params || {});
  return props.busyKey === key;
}

function buildActionKey(action, params = {}) {
  return `${action}:${params.target || params.job_id || params.error_group_id || ''}`;
}
</script>
