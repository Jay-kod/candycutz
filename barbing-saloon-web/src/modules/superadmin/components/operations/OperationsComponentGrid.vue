<template>
  <section class="space-y-4 w-full min-w-0">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div class="min-w-0">
        <h2 class="font-display text-lg font-bold text-[var(--color-text-primary)]">
          System Components ({{ components.length }})
        </h2>
        <p class="text-xs text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
          Click any component to inspect live performance, effectiveness contribution, sub-checks, and fixes.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-1.5">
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

        <button
          v-if="filteredComponents.length > 0"
          type="button"
          data-test="ops-expand-all-btn"
          class="rounded-lg border border-[var(--color-border)] bg-[var(--color-bg-secondary)] px-3 py-1.5 text-xs font-semibold text-[var(--color-text-primary)] hover:border-rose-500/40 cursor-pointer"
          @click="toggleExpandAll"
        >
          {{ allFilteredExpanded ? 'Collapse All' : 'Expand All' }}
        </button>
      </div>
    </div>

    <div class="grid gap-3.5 md:grid-cols-2 xl:grid-cols-3 items-start">
      <article
        v-for="comp in filteredComponents"
        :id="`ops-comp-${comp.id}`"
        :key="comp.id"
        data-test="ops-component-card"
        class="rounded-2xl border bg-[var(--color-bg-secondary)] transition-all overflow-hidden min-w-0"
        :class="[
          comp.id === highlightedId ? 'ring-2 ring-rose-500 border-rose-500' : 'border-[var(--color-border)]',
          comp.status === 'critical' ? 'border-rose-500/45' : '',
          comp.status === 'warning' ? 'border-amber-500/35' : '',
        ]"
      >
        <!-- Clickable Header (Collapsed + Expanded Summary) -->
        <button
          type="button"
          data-test="ops-comp-toggle"
          :aria-expanded="isExpanded(comp.id)"
          class="w-full p-4 sm:p-5 text-left space-y-2.5 cursor-pointer hover:bg-[var(--color-bg-tertiary)]/35 transition-colors"
          @click="toggleExpand(comp.id)"
        >
          <div class="flex items-start justify-between gap-2.5 min-w-0">
            <div class="min-w-0 flex-1">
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
                <span
                  v-if="comp.performance?.effectiveness_band"
                  class="rounded-md border px-1.5 py-0.5 text-[10px] font-semibold"
                  :class="bandClass(comp.performance.effectiveness_band)"
                >
                  {{ comp.performance.effectiveness_band }}
                </span>
                <span
                  v-if="comp.issues?.length"
                  class="rounded-md border border-rose-500/30 bg-rose-500/10 px-1.5 py-0.5 text-[10px] font-bold text-rose-700 dark:text-rose-300"
                >
                  {{ comp.issues.length }} {{ comp.issues.length === 1 ? 'issue' : 'issues' }}
                </span>
              </div>

              <h3 class="mt-1.5 text-sm font-bold text-[var(--color-text-primary)] sm:text-base leading-snug">
                {{ comp.name }}
              </h3>
            </div>

            <div class="flex items-center gap-2 shrink-0">
              <span class="font-display text-xl font-bold tabular-nums text-[var(--color-text-primary)]">
                {{ comp.effectiveness_score }}%
              </span>
              <ChevronDownIcon
                class="h-4 w-4 text-[var(--color-text-muted)] transition-transform duration-200 shrink-0"
                :class="isExpanded(comp.id) ? 'rotate-180 text-rose-500' : ''"
              />
            </div>
          </div>

          <!-- Effectiveness Progress Bar -->
          <div class="h-1.5 w-full rounded-full bg-[var(--color-bg-tertiary)] overflow-hidden">
            <div
              class="h-full rounded-full transition-all"
              :class="barClass(comp.status)"
              :style="{ width: `${Math.min(100, Math.max(0, Number(comp.effectiveness_score || 0)))}%` }"
            ></div>
          </div>

          <p class="text-xs text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
            {{ comp.impact_summary }}
          </p>

          <!-- Compact Metric Preview Strip when Collapsed -->
          <div
            v-if="!isExpanded(comp.id) && previewMetrics(comp).length > 0"
            class="flex flex-wrap items-center gap-1.5 pt-0.5"
          >
            <span
              v-for="[key, val] in previewMetrics(comp)"
              :key="key"
              class="inline-flex items-center gap-1 rounded-md border border-[var(--color-border)] bg-[var(--color-bg-primary)] px-2 py-0.5 text-[10px] font-mono text-[var(--color-text-secondary)] max-w-full truncate"
            >
              <span class="uppercase text-[var(--color-text-muted)]">{{ formatMetricKey(key) }}:</span>
              <strong class="text-[var(--color-text-primary)]">{{ val }}</strong>
            </span>
          </div>
        </button>

        <!-- Expanded Deep Performance & Effectiveness Panel -->
        <div
          v-if="isExpanded(comp.id)"
          data-test="ops-comp-details"
          class="border-t border-[var(--color-border)] bg-[var(--color-bg-primary)]/50 p-4 sm:p-5 space-y-3.5"
        >
          <!-- Effectiveness & Diagnostic Latency Summary -->
          <div
            v-if="comp.performance"
            data-test="ops-comp-performance"
            class="rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-3 space-y-2"
          >
            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
              <div class="flex flex-wrap items-center gap-2 font-mono">
                <span class="font-bold text-[var(--color-text-primary)]">
                  Score Contribution: {{ comp.performance.weighted_contribution }} / {{ comp.performance.max_contribution }} pts
                </span>
                <span
                  v-if="Number(comp.performance.points_lost || 0) > 0"
                  class="px-1.5 py-0.5 rounded bg-rose-500/12 border border-rose-500/30 text-[10px] font-bold text-rose-700 dark:text-rose-300"
                >
                  -{{ comp.performance.points_lost }} pts drag
                </span>
              </div>
              <span class="font-mono text-[10px] text-[var(--color-text-muted)]">
                Check latency: {{ comp.performance.check_duration_ms }} ms
              </span>
            </div>

            <p class="text-xs text-[var(--color-text-secondary)] leading-relaxed" style="text-align: left; hyphens: none;">
              {{ comp.performance.efficiency_summary }}
            </p>
          </div>

          <!-- Sub-Check Breakdown -->
          <div v-if="comp.performance?.breakdown?.length" class="space-y-1.5">
            <p class="text-[10px] font-bold uppercase tracking-wider text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
              Performance Sub-Checks
            </p>
            <div class="space-y-1.5">
              <div
                v-for="(item, idx) in comp.performance.breakdown"
                :key="`${comp.id}-chk-${idx}`"
                class="rounded-lg border border-[var(--color-border)] bg-[var(--color-bg-secondary)] px-2.5 py-2 flex items-start justify-between gap-2 text-[11px]"
              >
                <div class="flex items-start gap-2 min-w-0">
                  <span
                    class="mt-1 h-2 w-2 rounded-full shrink-0"
                    :class="breakdownDotClass(item.status)"
                  ></span>
                  <div class="min-w-0">
                    <p class="font-semibold text-[var(--color-text-primary)] leading-tight" style="text-align: left; hyphens: none;">
                      {{ item.label }}
                    </p>
                    <p v-if="item.note" class="text-[10px] text-[var(--color-text-muted)] mt-0.5" style="text-align: left; hyphens: none;">
                      {{ item.note }}
                    </p>
                  </div>
                </div>
                <span class="font-mono font-bold text-[10px] text-[var(--color-text-primary)] shrink-0">
                  {{ item.value }}
                </span>
              </div>
            </div>
          </div>

          <!-- Full Live Telemetry Metrics -->
          <div v-if="Object.keys(comp.metrics || {}).length > 0" class="space-y-1.5">
            <p class="text-[10px] font-bold uppercase tracking-wider text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
              Live Telemetry Metrics
            </p>
            <dl class="grid grid-cols-2 gap-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-2.5 text-[11px]">
              <div v-for="(val, key) in comp.metrics" :key="key" class="min-w-0">
                <dt class="truncate text-[10px] uppercase tracking-wider text-[var(--color-text-muted)]">
                  {{ formatMetricKey(key) }}
                </dt>
                <dd class="truncate font-semibold tabular-nums text-[var(--color-text-primary)]">
                  {{ val }}
                </dd>
              </div>
            </dl>
          </div>

          <!-- Impacted Pillars -->
          <div v-if="comp.performance?.affected_pillars?.length" class="space-y-1.5">
            <p class="text-[10px] font-bold uppercase tracking-wider text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
              Impacts Platform Pillars
            </p>
            <div class="flex flex-wrap gap-1.5">
              <span
                v-for="pillar in comp.performance.affected_pillars"
                :key="pillar"
                class="rounded-md border border-[var(--color-border)] bg-[var(--color-bg-secondary)] px-2 py-0.5 text-[10px] font-semibold text-[var(--color-text-secondary)]"
              >
                {{ pillar }}
              </span>
            </div>
          </div>

          <!-- Active Issues & How-To-Fix Steps -->
          <div v-if="comp.issues?.length" class="space-y-2">
            <p class="text-[10px] font-bold uppercase tracking-wider text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
              Active Issues &amp; Resolution Steps
            </p>
            <div
              v-for="issue in comp.issues"
              :key="issue.id"
              class="rounded-xl border px-3 py-2.5 text-[11px] space-y-1.5"
              :class="issue.severity === 'critical'
                ? 'border-rose-500/35 bg-rose-500/10 text-rose-800 dark:text-rose-200'
                : 'border-amber-500/35 bg-amber-500/10 text-amber-900 dark:text-amber-200'"
            >
              <p class="font-bold">{{ issue.title }}</p>
              <p class="break-words font-mono text-[10px] opacity-90">{{ issue.specific_error }}</p>
              <p v-if="issue.effectiveness_impact" class="text-[10px] opacity-85" style="text-align: left; hyphens: none;">
                <strong>Impact:</strong> {{ issue.effectiveness_impact }}
              </p>
              <ol v-if="issue.how_to_fix?.length" class="list-decimal list-inside space-y-0.5 text-[10px] opacity-95 pt-1">
                <li v-for="(step, sIdx) in issue.how_to_fix" :key="sIdx">{{ step }}</li>
              </ol>
            </div>
          </div>

          <!-- Direct Remediation & Management Actions -->
          <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-[var(--color-border)]">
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
              class="ml-auto inline-flex items-center gap-1 rounded-lg border border-[var(--color-border)] bg-[var(--color-bg-secondary)] px-2.5 py-1.5 text-[11px] font-semibold text-[var(--color-text-secondary)] transition-colors hover:border-rose-500/40 hover:text-rose-500"
            >
              <span>{{ comp.fix_label || 'Open Source' }}</span>
              <ArrowTopRightOnSquareIcon class="h-3 w-3" />
            </RouterLink>
          </div>
        </div>
      </article>
    </div>
  </section>
</template>

<script setup>
import { ref, reactive, computed, watch } from 'vue';
import { RouterLink } from 'vue-router';
import { ArrowTopRightOnSquareIcon, ChevronDownIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
  components: { type: Array, default: () => [] },
  busyKey: { type: String, default: '' },
  highlightedId: { type: String, default: '' },
});

defineEmits(['remediate']);

const filter = ref('all');
const expandedMap = reactive({});

watch(
  () => props.highlightedId,
  (id) => {
    if (id) {
      if (!filteredComponents.value.some((c) => c.id === id)) {
        filter.value = 'all';
      }
      expandedMap[id] = true;
    }
  },
);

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

const allFilteredExpanded = computed(() => {
  return filteredComponents.value.length > 0
    && filteredComponents.value.every((c) => Boolean(expandedMap[c.id]));
});

function isExpanded(id) {
  return Boolean(expandedMap[id]);
}

function toggleExpand(id) {
  expandedMap[id] = !expandedMap[id];
}

function toggleExpandAll() {
  const nextState = !allFilteredExpanded.value;
  for (const c of filteredComponents.value) {
    expandedMap[c.id] = nextState;
  }
}

function previewMetrics(comp) {
  return Object.entries(comp?.metrics || {}).slice(0, 2);
}

function statusClass(status) {
  if (status === 'healthy') return 'border-emerald-500/30 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400';
  if (status === 'critical') return 'border-rose-500/35 bg-rose-500/10 text-rose-600 dark:text-rose-400';
  return 'border-amber-500/35 bg-amber-500/10 text-amber-700 dark:text-amber-400';
}

function bandClass(band) {
  if (band === 'Optimal') return 'border-emerald-500/25 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300';
  if (band === 'Good') return 'border-sky-500/25 bg-sky-500/10 text-sky-700 dark:text-sky-300';
  if (band === 'Critical') return 'border-rose-500/30 bg-rose-500/10 text-rose-700 dark:text-rose-300';
  return 'border-amber-500/30 bg-amber-500/10 text-amber-800 dark:text-amber-300';
}

function barClass(status) {
  if (status === 'healthy') return 'bg-emerald-500';
  if (status === 'critical') return 'bg-rose-500';
  return 'bg-amber-500';
}

function breakdownDotClass(status) {
  if (status === 'fail') return 'bg-rose-500';
  if (status === 'warn') return 'bg-amber-500';
  return 'bg-emerald-500';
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
