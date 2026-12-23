<template>
  <div class="space-y-3.5 w-full min-w-0">
    <div v-for="item in normalizedItems" :key="item.label" class="group min-w-0">
      <div class="flex items-center justify-between gap-2 text-xs sm:text-sm mb-1.5 min-w-0">
        <span class="text-[var(--color-text-primary)] font-medium truncate">{{ item.label }}</span>
        <span class="font-bold tabular-nums shrink-0" :class="valueClass">{{ item.value }} {{ unit }}</span>
      </div>
      <div class="h-2 w-full bg-[var(--color-bg-tertiary)] rounded-full overflow-hidden border border-[var(--color-border-subtle)]">
        <div class="h-full rounded-full transition-all duration-700 ease-out"
             :class="barClass"
             :style="{ width: `${item.percentage}%` }"></div>
      </div>
    </div>
    <div v-if="normalizedItems.length === 0" class="p-6 sm:p-8 text-center text-[var(--color-text-muted)] text-xs sm:text-sm">
      {{ emptyMessage }}
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  items: {
    type: Array,
    default: () => []
  },
  labelKey: {
    type: String,
    required: true
  },
  valueKey: {
    type: String,
    required: true
  },
  unit: {
    type: String,
    default: 'appts'
  },
  emptyMessage: {
    type: String,
    default: 'No data available.'
  },
  valueClass: {
    type: String,
    default: 'text-gold'
  },
  barClass: {
    type: String,
    default: 'bg-gold'
  }
});

const normalizedItems = computed(() => {
  if (props.items.length === 0) return [];
  
  const max = Math.max(...props.items.map(item => Number(item[props.valueKey])), 1);
  return props.items.map(item => ({
    label: item[props.labelKey],
    value: item[props.valueKey],
    percentage: (Number(item[props.valueKey]) / max) * 100
  }));
});
</script>
