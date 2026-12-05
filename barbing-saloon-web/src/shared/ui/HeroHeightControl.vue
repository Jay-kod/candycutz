<template>
  <div :class="containerClass">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <label :for="inputId" :class="labelClass">
        <ArrowsUpDownIcon :class="iconClass" />
        <span>{{ label }}</span>
      </label>

      <div class="flex items-center gap-2">
        <span :class="badgeClass">{{ displayValue }}vh</span>
        <div class="relative w-20 shrink-0">
          <input
            :id="inputId"
            :value="displayValue"
            type="number"
            :min="min"
            :max="max"
            step="1"
            aria-label="Header height in viewport percentage"
            :class="numberInputClass"
            @input="onNumberInput"
            @blur="onNumberBlur"
            @keydown.enter.prevent="onNumberBlur"
          />
          <span :class="suffixClass">vh</span>
        </div>
      </div>
    </div>

    <!-- Meter Track & Scale Legend -->
    <div class="space-y-1.5">
      <input
        :value="displayValue"
        type="range"
        :min="min"
        :max="max"
        step="1"
        aria-label="Header height slider"
        :class="sliderClass"
        :style="sliderProgressStyle"
        @input="onRangeInput"
      />
      <div :class="scaleClass">
        <span>{{ min }}vh (Compact)</span>
        <span>Default: {{ defaultHeight }}vh</span>
        <span>{{ max }}vh (Tall)</span>
      </div>
    </div>

    <!-- Preset Buttons -->
    <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
      <span :class="presetLabelClass">Presets:</span>
      <button
        v-for="preset in presets"
        :key="preset"
        type="button"
        :aria-pressed="displayValue === preset"
        :class="presetButtonClass(preset)"
        @click="emitValue(preset)"
      >
        {{ preset }}vh{{ preset === defaultHeight ? ' (Default)' : '' }}
      </button>
    </div>

    <p v-if="hint" :class="hintClass">{{ hint }}</p>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { ArrowsUpDownIcon } from '@heroicons/vue/24/outline';
import {
  clampHeroHeight,
  DEFAULT_HOME_HERO_HEIGHT,
  DEFAULT_PAGE_HERO_HEIGHT,
  HOME_HERO_HEIGHT_PRESETS,
  MAX_HERO_HEIGHT,
  MIN_HERO_HEIGHT,
  PAGE_HERO_HEIGHT_PRESETS,
} from '@/core/utils/heroHeight';

const props = defineProps({
  modelValue: {
    type: [Number, String],
    default: undefined,
  },
  isHome: {
    type: Boolean,
    default: false,
  },
  label: {
    type: String,
    default: 'Header Height',
  },
  hint: {
    type: String,
    default: 'Controls the vertical height (vh) of this page header across desktop and mobile.',
  },
  tone: {
    type: String,
    default: 'theme',
    validator: (val) => ['dark', 'theme'].includes(val),
  },
  min: {
    type: Number,
    default: MIN_HERO_HEIGHT,
  },
  max: {
    type: Number,
    default: MAX_HERO_HEIGHT,
  },
  inputId: {
    type: String,
    default: undefined,
  },
});

const emit = defineEmits(['update:modelValue']);

const defaultHeight = computed(() => (
  props.isHome ? DEFAULT_HOME_HERO_HEIGHT : DEFAULT_PAGE_HERO_HEIGHT
));

const presets = computed(() => (
  props.isHome ? HOME_HERO_HEIGHT_PRESETS : PAGE_HERO_HEIGHT_PRESETS
));

const displayValue = computed(() => clampHeroHeight(props.modelValue, defaultHeight.value, props.min, props.max));

const progressPercent = computed(() => {
  const span = Math.max(1, props.max - props.min);
  const clamped = Math.max(0, Math.min(100, ((displayValue.value - props.min) / span) * 100));
  return Math.round(clamped * 100) / 100;
});

const emitValue = (val) => {
  emit('update:modelValue', clampHeroHeight(val, defaultHeight.value, props.min, props.max));
};

const onRangeInput = (event) => {
  emitValue(event.target.value);
};

const onNumberInput = (event) => {
  const raw = event.target.value;
  if (raw === '') return;
  const parsed = Number(raw);
  if (Number.isFinite(parsed) && parsed >= props.min && parsed <= props.max) {
    emitValue(parsed);
  }
};

const onNumberBlur = (event) => {
  const clamped = clampHeroHeight(event.target.value, defaultHeight.value, props.min, props.max);
  event.target.value = String(clamped);
  emitValue(clamped);
};

const isThemeTone = computed(() => props.tone === 'theme');

const containerClass = computed(() => (
  isThemeTone.value
    ? 'space-y-3 pt-3 border-t border-theme-border'
    : 'space-y-3 pt-3 border-t border-white/[0.08]'
));

const labelClass = computed(() => (
  isThemeTone.value
    ? 'flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-theme-muted'
    : 'flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-white/80'
));

const iconClass = computed(() => (
  isThemeTone.value
    ? 'h-3.5 w-3.5 text-admin-dark dark:text-admin-light shrink-0'
    : 'h-3.5 w-3.5 text-admin shrink-0'
));

const badgeClass = computed(() => (
  isThemeTone.value
    ? 'inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-mono font-bold bg-admin/10 text-admin-dark dark:text-admin-light border border-admin/30'
    : 'inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-mono font-bold bg-admin/15 text-admin border border-admin/30'
));

const numberInputClass = computed(() => (
  isThemeTone.value
    ? 'hero-height-number w-full rounded-lg border border-theme-border bg-theme-surface pl-2 pr-6 py-1 text-center text-xs font-mono font-bold text-theme-text shadow-xs focus:border-admin/70 focus:outline-none focus:ring-2 focus:ring-admin/20'
    : 'hero-height-number w-full rounded-lg border border-white/15 bg-black/50 pl-2 pr-6 py-1 text-center text-xs font-mono font-bold text-white focus:border-admin/70 focus:outline-none focus:ring-2 focus:ring-admin/20'
));

const suffixClass = computed(() => (
  isThemeTone.value
    ? 'absolute right-2 top-1/2 -translate-y-1/2 text-[10px] text-theme-muted pointer-events-none font-mono font-semibold'
    : 'absolute right-2 top-1/2 -translate-y-1/2 text-[10px] text-white/50 pointer-events-none font-mono font-semibold'
));

const sliderClass = computed(() => (
  isThemeTone.value
    ? 'hero-height-slider w-full h-2.5 rounded-full border border-theme-border appearance-none cursor-pointer'
    : 'hero-height-slider w-full h-2.5 rounded-full border border-white/15 appearance-none cursor-pointer'
));

const sliderProgressStyle = computed(() => {
  const unfilled = isThemeTone.value
    ? 'var(--color-surface-subtle, #E8E5DF)'
    : 'rgba(255, 255, 255, 0.14)';
  return {
    background: `linear-gradient(to right, #FF6700 0%, #FF6700 ${progressPercent.value}%, ${unfilled} ${progressPercent.value}%, ${unfilled} 100%)`,
  };
});

const scaleClass = computed(() => (
  isThemeTone.value
    ? 'flex items-center justify-between text-[10px] font-mono text-theme-muted'
    : 'flex items-center justify-between text-[10px] font-mono text-white/50'
));

const presetLabelClass = computed(() => (
  isThemeTone.value
    ? 'text-[10px] uppercase tracking-wider font-bold text-theme-muted mr-1'
    : 'text-[10px] uppercase tracking-wider font-bold text-white/50 mr-1'
));

const hintClass = computed(() => (
  isThemeTone.value
    ? 'text-[11px] text-theme-muted leading-relaxed'
    : 'text-[11px] text-white/50 leading-relaxed'
));

const presetButtonClass = (preset) => {
  const active = displayValue.value === preset;
  if (active) {
    return [
      'px-2.5 py-1 rounded-lg border text-[11px] font-mono font-bold transition-all',
      'bg-admin text-white border-admin shadow-[0_2px_10px_rgba(255,103,0,0.3)]',
    ];
  }
  if (isThemeTone.value) {
    return [
      'px-2.5 py-1 rounded-lg border text-[11px] font-mono font-semibold transition-all shadow-xs',
      'bg-theme-surface text-theme-text/80 border-theme-border hover:border-admin/60 hover:text-admin-dark dark:hover:text-admin-light hover:bg-admin/5',
    ];
  }
  return [
    'px-2.5 py-1 rounded-lg border text-[11px] font-mono font-semibold transition-all',
    'bg-white/[0.06] text-white/80 border-white/15 hover:bg-white/[0.12] hover:border-admin/50 hover:text-white',
  ];
};
</script>

<style scoped>
.hero-height-slider::-webkit-slider-thumb {
  -webkit-appearance: none;
  appearance: none;
  width: 18px;
  height: 18px;
  border-radius: 9999px;
  background: #FF6700;
  border: 2.5px solid #FFFFFF;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.28);
  cursor: pointer;
  transition: transform 120ms ease, box-shadow 120ms ease;
}

.hero-height-slider::-webkit-slider-thumb:hover {
  transform: scale(1.1);
  box-shadow: 0 3px 10px rgba(255, 103, 0, 0.45);
}

.hero-height-slider::-moz-range-thumb {
  width: 18px;
  height: 18px;
  border-radius: 9999px;
  background: #FF6700;
  border: 2.5px solid #FFFFFF;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.28);
  cursor: pointer;
  transition: transform 120ms ease, box-shadow 120ms ease;
}

.hero-height-slider::-moz-range-thumb:hover {
  transform: scale(1.1);
  box-shadow: 0 3px 10px rgba(255, 103, 0, 0.45);
}

.hero-height-number::-webkit-outer-spin-button,
.hero-height-number::-webkit-inner-spin-button {
  -webkit-appearance: none;
  margin: 0;
}

.hero-height-number[type='number'] {
  -moz-appearance: textfield;
}
</style>
