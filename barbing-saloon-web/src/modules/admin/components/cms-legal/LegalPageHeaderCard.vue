<template>
  <div class="rounded-2xl border border-theme-border bg-theme-surface p-5 sm:p-7 backdrop-blur-xl shadow-xl space-y-4">
    <div class="flex items-center justify-between border-b border-theme-border pb-3">
      <div>
        <h3 class="text-base font-bold text-theme-text">Document Heading</h3>
        <p class="mt-0.5 text-xs text-theme-muted">Primary document title displayed on the public storefront.</p>
      </div>

      <span class="px-2 py-0.5 text-[10px] font-mono text-theme-muted rounded-md bg-theme-surface-subtle border border-theme-border">
        {{ settingPrefix }}_title
      </span>
    </div>

    <div class="space-y-2">
      <div class="flex items-center justify-between">
        <label :for="`${settingPrefix}-title`" class="text-xs font-bold uppercase tracking-wider text-theme-muted">
          Page Title <span class="text-[#FF6700]">*</span>
        </label>
        <span class="text-[10px] font-mono text-theme-muted/60">{{ (modelValue || '').length }}/150</span>
      </div>
      <input
        :id="`${settingPrefix}-title`"
        :value="modelValue"
        @input="$emit('update:modelValue', $event.target.value)"
        type="text"
        maxlength="150"
        required
        placeholder="e.g. Terms of Service, Legal Documentation"
        class="w-full rounded-xl border border-theme-border bg-theme-bg px-4 py-2.5 text-xs text-theme-text placeholder:text-theme-muted/60 outline-none transition-colors focus:border-[#FF6700]/50 focus:ring-1 focus:ring-[#FF6700]/30"
      />
    </div>

    <div class="pt-2 border-t border-theme-border">
      <HeroHeightControl
        :model-value="heroHeight"
        :input-id="`${settingPrefix}-hero-height`"
        @update:model-value="$emit('update:heroHeight', $event)"
      />
    </div>
  </div>
</template>

<script setup>
import HeroHeightControl from '@/shared/ui/HeroHeightControl.vue';
import { DEFAULT_PAGE_HERO_HEIGHT } from '@/core/utils/heroHeight';

defineProps({
  modelValue: {
    type: String,
    required: true
  },
  heroHeight: {
    type: Number,
    default: DEFAULT_PAGE_HERO_HEIGHT
  },
  settingPrefix: {
    type: String,
    required: true
  }
});

defineEmits(['update:modelValue', 'update:heroHeight']);
</script>

