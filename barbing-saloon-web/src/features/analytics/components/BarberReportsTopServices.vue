<template>
  <div class="w-full min-w-0 rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-6 shadow-sm">
    <h2 class="font-display text-base sm:text-lg font-semibold text-[var(--color-text-primary)] mb-4 flex items-center gap-2">
      <SparklesIcon class="h-4.5 w-4.5 text-[var(--color-accent)] shrink-0" aria-hidden="true" />
      <span>Most Popular <span class="text-[var(--color-accent)]">Services</span></span>
    </h2>

    <div class="space-y-2.5 sm:space-y-3" v-if="topServices.length > 0">
      <div
        v-for="(service, index) in topServices"
        :key="service.id || index"
        class="flex items-center justify-between gap-3 p-3 sm:p-4 rounded-xl bg-[var(--color-bg-tertiary)]/55 border border-[var(--color-border-subtle)] hover:border-[var(--color-accent)]/35 transition-colors min-w-0"
      >
        <div class="flex items-center gap-3 min-w-0">
          <div class="flex h-9 w-9 sm:h-10 sm:w-10 shrink-0 items-center justify-center rounded-xl bg-[var(--color-accent)]/12 border border-[var(--color-accent)]/25 text-xs sm:text-sm font-bold text-[var(--color-accent)] tabular-nums">
            #{{ index + 1 }}
          </div>
          <div class="min-w-0">
            <p
              class="text-xs sm:text-sm font-semibold text-[var(--color-text-primary)] truncate"
              style="text-align: left; hyphens: none;"
            >
              {{ service.name }}
            </p>
            <p
              class="text-[11px] sm:text-xs text-[var(--color-text-muted)] tabular-nums"
              style="text-align: left; hyphens: none;"
            >
              {{ service.count }} times booked
            </p>
          </div>
        </div>
        <div class="text-right shrink-0">
          <p
            class="font-display text-sm sm:text-lg font-bold text-emerald-600 dark:text-emerald-400 tabular-nums"
            style="text-align: right; hyphens: none;"
          >
            ₦{{ Number(service.revenue).toLocaleString() }}
          </p>
          <p
            class="text-[10px] sm:text-xs text-[var(--color-text-muted)]"
            style="text-align: right; hyphens: none;"
          >
            Generated revenue
          </p>
        </div>
      </div>
    </div>
    <div v-else class="py-8 text-center text-xs sm:text-sm text-[var(--color-text-muted)]">
      No service data available for this period.
    </div>
  </div>
</template>

<script setup>
import { SparklesIcon } from '@heroicons/vue/24/outline';

defineProps({
  topServices: { type: Array, required: true },
});
</script>
