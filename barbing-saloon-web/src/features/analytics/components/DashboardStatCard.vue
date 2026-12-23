<template>
  <div
    class="group relative h-full min-w-0 overflow-hidden rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-3 sm:p-5 shadow-sm transition-colors duration-200"
    :class="hoverBorder"
  >
    <div class="relative z-10 flex h-full flex-col justify-between gap-2.5 sm:gap-4 min-w-0">
      <div class="flex items-start justify-between gap-2 min-w-0">
        <p
          class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-[var(--color-text-muted)] leading-tight"
          style="text-align: left; hyphens: none;"
        >
          {{ label }}
        </p>
        <div class="flex h-7 w-7 sm:h-9 sm:w-9 shrink-0 items-center justify-center rounded-lg sm:rounded-xl bg-[var(--color-bg-tertiary)] border border-[var(--color-border-subtle)]">
          <component :is="icon" class="w-4 h-4 sm:w-4.5 sm:h-4.5" :class="iconClass" aria-hidden="true" />
        </div>
      </div>

      <p
        class="font-display text-xl xs:text-2xl sm:text-3xl font-bold text-[var(--color-text-primary)] tabular-nums leading-none transition-colors truncate"
        :class="valueClass"
        style="text-align: left; hyphens: none;"
      >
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
  icon: [Object, Function],
  colorClass: {
    type: String,
    default: 'text-[var(--color-accent)]',
  },
  hoverBorder: {
    type: String,
    default: 'hover:border-[var(--color-accent)]/40',
  },
  prefix: String,
  suffix: String,
  isCurrency: Boolean,
  formatNumber: {
    type: Boolean,
    default: true,
  },
});

const iconClass = computed(() => props.colorClass);
const valueClass = computed(() => `group-hover:${props.colorClass}`);

const formattedValue = computed(() => {
  if (!props.value && props.value !== 0) return 0;
  if (!props.formatNumber) return props.value;
  return new Intl.NumberFormat('en-NG').format(Number(props.value));
});
</script>
