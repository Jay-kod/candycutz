<template>
  <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-3 sm:p-4 shadow-sm dark:border-white/[0.08] dark:bg-[#12161C]/90 dark:backdrop-blur-xl dark:shadow-xl">
    <!-- Filter Tabs -->
    <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar">
      <button
        v-for="tab in tabs"
        :key="tab.value"
        type="button"
        @click="$emit('update:filter', tab.value)"
        class="relative rounded-xl px-4 py-2 text-xs font-bold uppercase tracking-wider transition-all whitespace-nowrap"
        :class="[
          currentFilter === tab.value
            ? 'bg-gradient-to-r from-[#FF6700]/15 to-amber-500/15 text-[#D95700] border border-[#FF6700]/30 shadow-sm dark:from-[#FF6700]/20 dark:to-amber-500/20 dark:text-[#FF6700] dark:shadow-lg dark:shadow-[#FF6700]/10'
            : 'border border-transparent text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)] hover:bg-[var(--color-bg-tertiary)] dark:text-white/50 dark:hover:text-white dark:hover:bg-white/[0.04]'
        ]"
      >
        <span class="relative z-10 flex items-center gap-2">
          {{ tab.label }}
          <span
            v-if="tab.value === 'confirmed' && pendingCount > 0"
            class="h-1.5 w-1.5 rounded-full bg-amber-500 dark:bg-amber-400 animate-pulse"
          ></span>
        </span>
      </button>
    </div>

    <!-- Live Search Bar -->
    <div class="relative w-full sm:w-80">
      <MagnifyingGlassIcon class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-[var(--color-text-muted)] dark:text-white/30" />
      <input
        :value="search"
        @input="$emit('update:search', $event.target.value)"
        type="text"
        placeholder="Search code or customer name..."
        class="w-full rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-primary)] py-2.5 pl-10 pr-9 text-xs text-[var(--color-text-primary)] placeholder:text-[var(--color-text-muted)] outline-none transition-colors focus:border-[#FF6700]/60 focus:bg-[var(--color-bg-secondary)] dark:border-white/[0.08] dark:bg-[#0B0F13]/80 dark:text-white dark:placeholder:text-white/30 dark:focus:border-[#FF6700]/50 dark:focus:bg-[#0B0F13]"
      />
      <button
        v-if="search"
        type="button"
        @click="$emit('update:search', '')"
        class="absolute right-3 top-1/2 -translate-y-1/2 text-[var(--color-text-muted)] hover:text-[var(--color-text-primary)] dark:text-white/40 dark:hover:text-white text-xs"
      >
        ✕
      </button>
    </div>
  </div>
</template>

<script setup>
import { MagnifyingGlassIcon } from '@heroicons/vue/24/outline';

defineProps({
  currentFilter: {
    type: String,
    required: true
  },
  tabs: {
    type: Array,
    required: true
  },
  search: {
    type: String,
    default: ''
  },
  pendingCount: {
    type: Number,
    default: 0
  }
});

defineEmits(['update:filter', 'update:search']);
</script>

<style scoped>
.hide-scrollbar::-webkit-scrollbar { display: none; }
.hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>

