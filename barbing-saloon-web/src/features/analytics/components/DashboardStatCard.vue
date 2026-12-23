<template>
  <div class="group relative min-w-0 overflow-hidden rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-6 shadow-sm transition-colors duration-300" :class="hoverBorder">
    
    <div class="relative z-10 flex flex-col gap-2.5 sm:gap-4 min-w-0">
      <div class="flex items-center gap-2 sm:gap-3 min-w-0">
        <component :is="icon" class="w-4.5 h-4.5 sm:w-5 sm:h-5 shrink-0" :class="iconClass" />
        <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider text-[var(--color-text-muted)] truncate" style="text-align: left; hyphens: none;">
          {{ label }}
        </p>
      </div>
      <p class="font-display text-2xl sm:text-3xl font-bold text-[var(--color-text-primary)] tabular-nums leading-tight transition-colors truncate" :class="valueClass" style="text-align: left; hyphens: none;">
        <span v-if="prefix">{{ prefix }}</span>{{ formattedValue }}<span v-if="suffix">{{ suffix }}</span>
      </p>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  label: String,
  value: [String, Number],
  icon: Object,
  colorClass: {
    type: String,
    default: 'text-gold'
  },
  hoverBorder: {
    type: String,
    default: 'hover:border-gold/30'
  },
  prefix: String,
  suffix: String,
  isCurrency: Boolean,
  formatNumber: {
    type: Boolean,
    default: true
  }
});

const iconClass = computed(() => props.colorClass);
const valueClass = computed(() => `group-hover:${props.colorClass}`);

const formattedValue = computed(() => {
  if (!props.value && props.value !== 0) return 0;
  if (!props.formatNumber) return props.value;
  return new Intl.NumberFormat('en-NG').format(Number(props.value));
});
</script>
