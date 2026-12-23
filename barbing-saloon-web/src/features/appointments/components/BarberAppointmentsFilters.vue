<template>
  <div class="w-full min-w-0">
    <div
      class="flex items-center gap-2 overflow-x-auto hide-scrollbar pb-1"
      role="tablist"
      aria-label="Filter appointments by status"
      data-test="appointments-status-filters"
    >
      <button
        v-for="tab in tabs"
        :key="tab.value"
        type="button"
        role="tab"
        :data-test="`status-filter-${tab.value}`"
        :aria-selected="currentFilter === tab.value"
        @click="$emit('update:currentFilter', tab.value)"
        class="shrink-0 min-h-[40px] px-3.5 py-1.5 inline-flex items-center justify-center gap-2 rounded-xl border text-xs font-semibold whitespace-nowrap transition-colors cursor-pointer"
        :class="
          currentFilter === tab.value
            ? 'border-[var(--color-accent)] bg-[var(--color-accent)] text-[var(--color-accent-foreground)] shadow-sm'
            : 'border-[var(--color-border)] bg-[var(--color-bg-secondary)] text-[var(--color-text-secondary)] hover:border-[var(--color-accent)]/40 hover:text-[var(--color-text-primary)]'
        "
      >
        <span>{{ tab.label }}</span>
        <span
          class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-md text-[10px] font-bold tabular-nums leading-none"
          :class="
            currentFilter === tab.value
              ? 'bg-black/20 text-[var(--color-accent-foreground)]'
              : 'bg-[var(--color-bg-tertiary)] text-[var(--color-text-muted)]'
          "
        >
          {{ tab.count }}
        </span>
      </button>
    </div>
  </div>
</template>

<script setup>
defineProps({
  tabs: {
    type: Array,
    required: true,
  },
  currentFilter: {
    type: String,
    default: 'all',
  },
});

defineEmits(['update:currentFilter']);
</script>

<style scoped>
.hide-scrollbar::-webkit-scrollbar {
  display: none;
}
.hide-scrollbar {
  -ms-overflow-style: none;
  scrollbar-width: none;
}
</style>
