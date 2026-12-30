<template>
  <section data-test="railway-metrics-section" class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] shadow-sm overflow-hidden">
    <div class="flex flex-col gap-3 border-b border-[var(--color-border-subtle)] px-4 sm:px-5 py-3.5 lg:flex-row lg:items-center lg:justify-between">
      <div class="flex items-center gap-2.5 min-w-0">
        <div class="h-9 w-9 rounded-xl bg-sky-500/12 border border-sky-500/25 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
          <PresentationChartLineIcon class="h-4.5 w-4.5" />
        </div>
        <div class="min-w-0">
          <h2 class="font-display text-base font-semibold text-[var(--color-text-primary)] truncate">
            Live Telemetry Trends
          </h2>
          <p class="text-[11px] text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
            Time-series CPU, memory, and network usage across containers
          </p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <div class="inline-flex rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] p-1">
          <button
            v-for="r in ranges"
            :key="r"
            type="button"
            :data-test="`metrics-range-${r}`"
            @click="$emit('change-range', r)"
            class="px-2.5 py-1 rounded-lg text-xs font-bold uppercase cursor-pointer transition-colors"
            :class="range === r ? 'bg-sky-600 text-white' : 'text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)]'"
          >
            {{ r }}
          </button>
        </div>

        <select
          :value="serviceId || ''"
          data-test="metrics-service-select"
          aria-label="Filter metrics by service"
          @change="$emit('change-service', $event.target.value || null)"
          class="min-h-[34px] rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-input)] px-2.5 py-1 text-base sm:text-xs font-semibold text-[var(--color-text-primary)] outline-none focus:border-sky-500"
        >
          <option value="">All Services</option>
          <option v-for="svc in services" :key="svc.id" :value="svc.id">
            {{ svc.name }}
          </option>
        </select>
      </div>
    </div>

    <div class="p-4 sm:p-5">
      <div v-if="loading && !hasAnyPoints" class="grid grid-cols-1 md:grid-cols-3 gap-3 animate-pulse">
        <div v-for="n in 3" :key="n" class="h-44 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/50"></div>
      </div>

      <div v-else class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <article
          v-for="card in chartCards"
          :key="card.key"
          :data-test="`metrics-chart-${card.key}`"
          class="rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/40 p-3.5 space-y-2.5 min-w-0"
        >
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-muted)]">
                {{ card.label }}
              </p>
              <p class="mt-0.5 text-lg font-mono font-bold tabular-nums" :class="card.textClass">
                {{ formatMetric(activePoint(card)?.value ?? card.series.current, card.decimals) }}
                <span class="text-xs font-normal text-[var(--color-text-muted)]">{{ card.series.unit }}</span>
              </p>
            </div>
            <div class="text-right font-mono text-[10px] text-[var(--color-text-muted)] shrink-0">
              <p>Peak {{ formatMetric(card.series.peak, card.decimals) }}</p>
              <p>Avg {{ formatMetric(card.series.avg, card.decimals) }}</p>
            </div>
          </div>

          <div v-if="card.points.length >= 2" class="relative">
            <svg
              viewBox="0 0 320 96"
              class="w-full h-24 overflow-visible"
              role="img"
              :aria-label="`${card.label} chart`"
              @mouseleave="hoveredIndex[card.key] = null"
            >
              <defs>
                <linearGradient :id="`railway-grad-${card.key}`" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="0%" :stop-color="card.stroke" stop-opacity="0.32" />
                  <stop offset="100%" :stop-color="card.stroke" stop-opacity="0.02" />
                </linearGradient>
              </defs>
              <line x1="0" y1="24" x2="320" y2="24" stroke="currentColor" class="text-[var(--color-border-subtle)]" stroke-dasharray="3 3" stroke-width="1" />
              <line x1="0" y1="56" x2="320" y2="56" stroke="currentColor" class="text-[var(--color-border-subtle)]" stroke-dasharray="3 3" stroke-width="1" />
              <path :d="card.areaD" :fill="`url(#railway-grad-${card.key})`" />
              <path :d="card.lineD" fill="none" :stroke="card.stroke" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" />
              <circle
                v-for="(pt, idx) in card.coords"
                :key="idx"
                :cx="pt.x"
                :cy="pt.y"
                :r="hoveredIndex[card.key] === idx ? 4 : 2.5"
                :fill="card.stroke"
                class="cursor-pointer opacity-75 hover:opacity-100"
                @mouseenter="hoveredIndex[card.key] = idx"
                @click="hoveredIndex[card.key] = idx"
              />
            </svg>
            <div class="mt-1 flex items-center justify-between text-[10px] font-mono text-[var(--color-text-muted)]">
              <span>{{ formatTs(card.points[0]?.ts) }}</span>
              <span v-if="activePoint(card)" class="font-semibold text-[var(--color-text-primary)]">
                {{ formatTs(activePoint(card).ts) }} · {{ formatMetric(activePoint(card).value, card.decimals) }}
              </span>
              <span>{{ formatTs(card.points[card.points.length - 1]?.ts) }}</span>
            </div>
          </div>

          <div
            v-else
            class="h-24 rounded-lg border border-dashed border-[var(--color-border)] flex items-center justify-center px-3 text-center"
          >
            <p class="text-[11px] text-[var(--color-text-muted)]" style="text-align: center; hyphens: none;">
              {{ card.points.length === 1 ? `1 sample at ${formatTs(card.points[0].ts)}` : 'Waiting for telemetry samples in this window' }}
            </p>
          </div>
        </article>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed, reactive } from 'vue';
import { PresentationChartLineIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
  metrics: { type: Object, default: null },
  services: { type: Array, default: () => [] },
  range: { type: String, default: '24h' },
  serviceId: { type: String, default: null },
  loading: { type: Boolean, default: false },
});

defineEmits(['change-range', 'change-service']);

const ranges = ['1h', '6h', '24h', '7d'];
const hoveredIndex = reactive({ cpu: null, memory: null, network_tx: null });

const chartCards = computed(() => {
  const s = props.metrics?.series || {};
  const specs = [
    {
      key: 'cpu',
      label: 'CPU Load',
      stroke: '#0ea5e9',
      textClass: 'text-sky-600 dark:text-sky-400',
      decimals: 3,
      series: s.cpu || { unit: 'vCPU', current: 0, peak: 0, avg: 0, points: [] },
    },
    {
      key: 'memory',
      label: 'Memory Footprint',
      stroke: '#10b981',
      textClass: 'text-emerald-600 dark:text-emerald-400',
      decimals: 3,
      series: s.memory || { unit: 'GB', current: 0, peak: 0, avg: 0, points: [] },
    },
    {
      key: 'network_tx',
      label: 'Outbound Network',
      stroke: '#a855f7',
      textClass: 'text-purple-600 dark:text-purple-400',
      decimals: 4,
      series: s.network_tx || { unit: 'GB', current: 0, peak: 0, avg: 0, points: [] },
    },
  ];

  return specs.map((spec) => {
    const points = spec.series.points || [];
    const coords = normalizedCoords(points);
    const lineD = coords.map((pt, i) => `${i === 0 ? 'M' : 'L'}${pt.x} ${pt.y}`).join(' ');
    const areaD = coords.length >= 2
      ? `${lineD} L${coords[coords.length - 1].x} 92 L${coords[0].x} 92 Z`
      : '';
    return { ...spec, points, coords, lineD, areaD };
  });
});

const hasAnyPoints = computed(() => chartCards.value.some((c) => c.points.length > 0));

function activePoint(card) {
  const idx = hoveredIndex[card.key];
  if (idx === null || idx === undefined) return null;
  return card.points[idx] || null;
}

function normalizedCoords(points) {
  if (!points || points.length === 0) return [];
  const vals = points.map((p) => Number(p.value || 0));
  const minVal = Math.min(...vals);
  const maxVal = Math.max(...vals);
  const span = maxVal - minVal || 1;
  const width = 320;
  const topPad = 8;
  const bottomPad = 88;
  const height = bottomPad - topPad;

  return points.map((p, idx) => {
    const x = points.length === 1 ? width / 2 : (idx / (points.length - 1)) * width;
    const ratio = (Number(p.value || 0) - minVal) / span;
    const y = bottomPad - ratio * height;
    return { x: Number(x.toFixed(1)), y: Number(y.toFixed(1)) };
  });
}

function formatMetric(val, decimals = 3) {
  return Number(val || 0).toFixed(decimals);
}

function formatTs(ts) {
  if (!ts) return '--:--';
  const d = new Date(Number(ts) * 1000);
  return Number.isNaN(d.getTime()) ? '--:--' : d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
}
</script>
