<template>
  <section class="space-y-4">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h2 class="font-display text-lg font-bold text-[var(--color-text-primary)]">
          System Components ({{ components.length }})
        </h2>
        <p class="text-xs text-[var(--color-text-muted)]">
          Individual diagnostics, weighted contribution, live telemetry, and direct fix controls.
        </p>
      </div>

      <div class="flex flex-wrap gap-1.5">
        <button
          v-for="tab in filterTabs"
          :key="tab.value"
          type="button"
          class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition-colors cursor-pointer"
          :class="filter === tab.value
            ? 'border-rose-500 bg-rose-600 text-white'
            : 'border-[var(--color-border)] bg-[var(--color-bg-secondary)] text-[var(--color-text-muted)] hover:text-[var(--color-text-primary)]'"
          @click="filter = tab.value"
        >
          {{ tab.label }}
        </button>
      </div>
    </div>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
      <article
        v-for="comp in filteredComponents"
        :id="`ops-comp-${comp.id}`"
        :key="comp.id"
        class="flex flex-col justify-between rounded-2xl border bg-[var(--color-bg-secondary)] p-4 transition-all sm:p-5"
        :class="[
          comp.id === highlightedId ? 'ring-2 ring-rose-500 border-rose-500' : 'border-[var(--color-border)]',
          comp.status === 'critical' ? 'border-rose-500/45' : '',
          comp.status === 'warning' ? 'border-amber-500/35' : '',
        ]"
      >
        <div class="space-y-3">
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-1.5">
                <span
                  class="rounded-full border px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider"
                  :class="statusClass(comp.status)"
                >
                  {{ comp.status }}
                </span>
                <span class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-text-muted)]">
                  Weight {{ comp.weight }}%
                </span>
              </div>
              <h3 class="mt-1.5 text-sm font-bold text-[var(--color-text-primary)] sm:text-base">
                {{ comp.name }}
              </h3>
            </div>
            <span class="font-display text-xl font-bold tabular-nums text-[var(--color-text-primary)]">
              {{ comp.effectiveness_score }}%
            </span>
          </div>

          <p class="text-xs text-[var(--color-text-muted)]">
            {{ comp.impact_summary }}
          </p>

          <dl class="grid grid-cols-2 gap-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-primary)] p-2.5 text-[11px]">
            <div v-for="(val, key) in comp.metrics" :key="key" class="min-w-0">
              <dt class="truncate text-[10px] uppercase tracking-wider text-[var(--color-text-muted)]">
                {{ formatMetricKey(key) }}
              </dt>
              <dd class="truncate font-semibold tabular-nums text-[var(--color-text-primary)]">
                {{ val }}
              </dd>
            </div>
          </dl>

          <div v-if="comp.issues?.length" class="space-y-1.5">
            <div
              v-for="issue in comp.issues"
              :key="issue.id"
              class="rounded-lg border px-2.5 py-2 text-[11px]"
              :class="issue.severity === 'critical'
                ? 'border-rose-500/35 bg-rose-500/10 text-rose-700 dark:text-rose-300'
                : 'border-amber-500/35 bg-amber-500/10 text-amber-800 dark:text-amber-300'"
            >
              <p class="font-bold">{{ issue.title }}</p>
              <p class="mt-0.5 break-words font-mono text-[10px] opacity-90">{{ issue.specific_error }}</p>
            </div>
          </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-[var(--color-border)] pt-3">
          <button
            v-for="act in comp.remediation_actions"
            :key="`${comp.id}-${act.action}-${act.params?.target || ''}`"
            type="button"
            :disabled="isBusy(act)"
            class="inline-flex items-center gap-1 rounded-lg border border-rose-500/30 bg-rose-500/10 px-2.5 py-1.5 text-[11px] font-semibold text-rose-600 transition-colors hover:bg-rose-600 hover:text-white disabled:opacity-60 dark:text-rose-400 cursor-pointer"
            @click="$emit('remediate', { action: act.action, ...(act.params || {}) })"
          >
            <span>{{ isBusy(act) ? 'Running…' : act.label }}</span>
          </button>

          <RouterLink
            v-if="comp.fix_route"
            :to="comp.fix_route"
            class="ml-auto inline-flex items-center gap-1 rounded-lg border border-[var(--color-border)] bg-[var(--color-bg-primary)] px-2.5 py-1.5 text-[11px] font-semibold text-[var(--color-text-secondary)] transition-colors hover:border-rose-500/40 hover:text-rose-500"
          >
            <span>{{ comp.fix_label || 'Open Source' }}</span>
            <ArrowTopRightOnSquareIcon class="h-3 w-3" />
          </RouterLink>
        </div>
      </article>
    </div>
  </section>
</template>

<script setup>
import { ref, computed } from 'vue';
import { RouterLink } from 'vue-router';
import { ArrowTopRightOnSquareIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
  components: { type: Array, default: () => [] },
  busyKey: { type: String, default: '' },
  highlightedId: { type: String, default: '' },
});

defineEmits(['remediate']);

const filter = ref('all');

const attentionCount = computed(
  () => props.components.filter((c) => c.status !== 'healthy').length,
);
const healthyCount = computed(
  () => props.components.filter((c) => c.status === 'healthy').length,
);

const filterTabs = computed(() => [
  { value: 'all', label: `All (${props.components.length})` },
  { value: 'attention', label: `Needs Attention (${attentionCount.value})` },
  { value: 'healthy', label: `Healthy (${healthyCount.value})` },
]);

const filteredComponents = computed(() => {
  if (filter.value === 'attention') {
    return props.components.filter((c) => c.status !== 'healthy');
  }
  if (filter.value === 'healthy') {
    return props.components.filter((c) => c.status === 'healthy');
  }
  return props.components;
});

function statusClass(status) {
  if (status === 'healthy') return 'border-emerald-500/30 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400';
  if (status === 'critical') return 'border-rose-500/35 bg-rose-500/10 text-rose-600 dark:text-rose-400';
  return 'border-amber-500/35 bg-amber-500/10 text-amber-700 dark:text-amber-400';
}

function formatMetricKey(key) {
  return String(key).replace(/_/g, ' ');
}

function isBusy(act) {
  if (!props.busyKey || !act) return false;
  const params = act.params || {};
  const key = `${act.action}:${params.target || params.job_id || params.error_group_id || ''}`;
  return props.busyKey === key;
}
</script>
