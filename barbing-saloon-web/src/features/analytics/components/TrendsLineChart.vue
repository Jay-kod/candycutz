<template>
  <div class="relative h-48 sm:h-64 mt-3 sm:mt-4 w-full min-w-0">
    <!-- Grid & Y-axis (Optional, used by Customer) -->
    <div v-if="showYAxis" class="absolute inset-x-0 top-0 bottom-8 flex">
      <div class="w-8 flex flex-col justify-between text-[10px] text-[var(--color-text-muted)] font-bold pb-0.5 tabular-nums">
        <span>{{ maxValue }}</span>
        <span>{{ Math.round(maxValue / 2) }}</span>
        <span>0</span>
      </div>
      <div class="flex-1 flex flex-col justify-between relative pt-1.5 pb-1.5">
        <div class="border-t border-dashed border-[var(--color-border-subtle)] w-full"></div>
        <div class="border-t border-dashed border-[var(--color-border-subtle)] w-full"></div>
        <div class="border-t border-[var(--color-border)] w-full"></div>
      </div>
    </div>

    <!-- Line Graph Container -->
    <div class="absolute z-10" :class="showYAxis ? 'left-8 right-5 top-1.5 bottom-9' : 'left-5 right-5 sm:left-8 sm:right-6 top-5 bottom-10'">
      <svg class="w-full h-full overflow-visible" viewBox="0 0 100 100" preserveAspectRatio="none">
        <!-- Area fill -->
        <path :d="areaPath" fill="url(#lineGradient)" class="transition-all duration-500 ease-out opacity-40" />
        <!-- Line -->
        <path :d="linePath" fill="none" stroke="var(--color-accent)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="transition-all duration-500 ease-out" />
        <defs>
          <linearGradient id="lineGradient" x1="0%" y1="0%" x2="0%" y2="100%">
            <stop offset="0%" stop-color="var(--color-accent)" stop-opacity="0.7" />
            <stop offset="100%" stop-color="var(--color-accent)" stop-opacity="0" />
          </linearGradient>
        </defs>
      </svg>
      
      <!-- Interactive Data Points -->
      <div v-for="(p, idx) in graphPoints" :key="'point-'+idx" 
           class="absolute w-3 h-3 sm:w-3.5 sm:h-3.5 -ml-[6px] -mt-[6px] rounded-full bg-[var(--color-bg-secondary)] border-2 border-[var(--color-accent)] shadow-sm group/point cursor-pointer transition-all duration-300 hover:scale-[1.7] hover:bg-[var(--color-accent)] z-20"
           :style="{ left: `${p.x}%`, top: `${p.y}%` }">
        <!-- Tooltip -->
        <div class="absolute bottom-full left-1/2 -translate-x-1/2 mb-3 opacity-0 group-hover/point:opacity-100 transition-all duration-200 bg-[var(--color-bg-secondary)] border border-[var(--color-accent)]/35 text-xs px-3 py-1.5 rounded-lg shadow-xl text-[var(--color-accent)] font-bold whitespace-nowrap z-30 pointer-events-none scale-50 group-hover/point:scale-100 origin-bottom tabular-nums">
          <span v-if="tooltipPrefix">{{ tooltipPrefix }}</span>{{ Number(p.value).toLocaleString() }}<span v-if="tooltipSuffix"> {{ tooltipSuffix }}{{ p.value === 1 ? '' : 's' }}</span>
        </div>
      </div>

      <!-- X-axis labels -->
      <div v-for="(p, idx) in axisLabels" :key="'label-'+idx"
           data-testid="trend-axis-label"
           class="absolute -bottom-7 w-12 sm:w-16 -ml-6 sm:-ml-8 flex justify-center"
           :style="{ left: `${p.x}%` }">
        <span class="text-[10px] text-[var(--color-text-muted)] uppercase tracking-wider font-bold whitespace-nowrap">{{ p.label }}</span>
      </div>
    </div>
    
    <div v-if="trends.length === 0" class="w-full h-full flex items-center justify-center text-[var(--color-text-muted)] text-xs sm:text-sm absolute inset-0 z-0">
      {{ emptyMessage }}
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  trends: {
    type: Array,
    default: () => []
  },
  valueKey: {
    type: String,
    required: true
  },
  labelKey: {
    type: String,
    default: 'month'
  },
  emptyMessage: {
    type: String,
    default: 'No data available for this range.'
  },
  showYAxis: {
    type: Boolean,
    default: false
  },
  tooltipPrefix: {
    type: String,
    default: ''
  },
  tooltipSuffix: {
    type: String,
    default: ''
  }
});

const maxValue = computed(() => {
  if (props.trends.length === 0) return 0;
  return Math.max(...props.trends.map(t => Number(t[props.valueKey])), 1);
});

const normalizedTrends = computed(() => {
  if (props.trends.length === 0) return [];
  const max = maxValue.value;
  return props.trends.map(t => ({
    label: t[props.labelKey],
    value: t[props.valueKey],
    percentage: Math.max((Number(t[props.valueKey]) / max) * 100, 4) // minimum height
  }));
});

const graphPoints = computed(() => {
  const trends = normalizedTrends.value;
  if (trends.length === 0) return [];
  if (trends.length === 1) {
    return [{ x: 50, y: 100 - trends[0].percentage, value: trends[0].value, label: trends[0].label }];
  }
  
  return trends.map((t, idx) => {
    const x = (idx / (trends.length - 1)) * 100;
    const y = 100 - t.percentage;
    return { x, y, value: t.value, label: t.label };
  });
});

const axisLabels = computed(() => {
  const points = graphPoints.value;
  const maxLabels = 5;

  if (points.length <= maxLabels) return points;

  const lastIndex = points.length - 1;
  return Array.from({ length: maxLabels }, (_, index) => (
    points[Math.round((index * lastIndex) / (maxLabels - 1))]
  ));
});

const linePath = computed(() => {
  const points = graphPoints.value;
  if (points.length === 0) return '';
  if (points.length === 1) return `M 0,${points[0].y} L 100,${points[0].y}`;
  return points.map((p, i) => `${i === 0 ? 'M' : 'L'} ${p.x},${p.y}`).join(' ');
});

const areaPath = computed(() => {
  const points = graphPoints.value;
  if (points.length === 0) return '';
  const path = linePath.value;
  return `${path} L 100,100 L 0,100 Z`;
});
</script>
