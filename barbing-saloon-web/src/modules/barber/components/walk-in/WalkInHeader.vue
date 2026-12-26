<template>
  <header
    class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-6 shadow-sm space-y-3.5 sm:space-y-4 w-full min-w-0"
    style="background-image: radial-gradient(circle at 96% 4%, rgba(245, 158, 11, 0.08), transparent 52%);"
  >
    <!-- Top Identity & Actions -->
    <div class="flex items-start justify-between gap-3 min-w-0">
      <div class="min-w-0 flex-1">
        <div class="flex items-center gap-1.5 sm:gap-2 mb-1 flex-wrap">
          <span
            class="inline-flex h-2 w-2 rounded-full bg-[var(--color-accent)] animate-pulse shrink-0"
            aria-hidden="true"
          ></span>
          <p
            class="text-[11px] font-bold uppercase tracking-[0.15em] sm:tracking-[0.2em] text-[var(--color-accent)] whitespace-nowrap"
            style="text-align: left; hyphens: none;"
          >
            Chair Desk
          </p>
          <span
            class="hidden xs:inline-flex items-center rounded-md border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] px-1.5 py-0.5 text-[10px] font-semibold text-[var(--color-text-muted)]"
          >
            Daily Reset
          </span>
        </div>

        <h1 class="font-display text-xl sm:text-2xl lg:text-3xl font-semibold tracking-tight text-[var(--color-text-primary)] leading-tight">
          Walk-In <span class="text-[var(--color-accent)]">Desk</span>
        </h1>

        <p
          class="mt-1 text-xs sm:text-sm text-[var(--color-text-secondary)] leading-snug"
          style="text-align: left; hyphens: none;"
        >
          Seat walk-ins in 2 taps, track payments, and close completed cuts.
        </p>
      </div>

      <!-- Compact Utility & Queue Actions -->
      <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
        <button
          type="button"
          data-test="refresh-walkin-btn"
          @click="$emit('refresh')"
          :disabled="isRefreshing"
          class="min-h-[40px] min-w-[40px] sm:min-h-[42px] px-2.5 sm:px-3.5 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] text-xs font-semibold text-[var(--color-text-primary)] hover:border-[var(--color-accent)]/40 hover:text-[var(--color-accent)] transition-colors inline-flex items-center justify-center gap-1.5 disabled:opacity-50 cursor-pointer"
          title="Refresh walk-in desk"
          aria-label="Refresh walk-in desk"
        >
          <ArrowPathIcon
            class="w-4 h-4 shrink-0"
            :class="{ 'animate-spin text-[var(--color-accent)]': isRefreshing }"
          />
          <span class="hidden sm:inline">{{ isRefreshing ? 'Refreshing...' : 'Refresh' }}</span>
        </button>

        <component
          :is="hasRouter ? 'router-link' : 'a'"
          :to="hasRouter ? '/barber/appointments' : undefined"
          :href="hasRouter ? undefined : '/barber/appointments'"
          data-test="view-queue-link"
          class="min-h-[40px] sm:min-h-[42px] px-3 sm:px-4 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] text-xs font-semibold text-[var(--color-text-primary)] hover:border-[var(--color-accent)]/40 hover:text-[var(--color-accent)] transition-colors inline-flex items-center justify-center gap-1.5 whitespace-nowrap"
        >
          <QueueListIcon class="w-4 h-4 shrink-0" />
          <span>Queue</span>
        </component>
      </div>
    </div>

    <!-- Bottom Section Switch & Live Ticket Indicator -->
    <div class="pt-3.5 border-t border-[var(--color-border)] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 sm:gap-3">
      <div
        role="tablist"
        aria-label="Walk-in sections"
        class="grid grid-cols-3 sm:inline-flex w-full sm:w-auto items-center p-1 rounded-xl bg-[var(--color-bg-tertiary)] border border-[var(--color-border)]"
      >
        <button
          type="button"
          role="tab"
          data-test="walkin-section-tab-all"
          :aria-selected="activeSection === 'all'"
          @click="$emit('update:activeSection', 'all')"
          class="min-h-[34px] px-2.5 sm:px-3 py-1 rounded-lg text-[11px] sm:text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition-colors cursor-pointer"
          :class="
            activeSection === 'all'
              ? 'bg-[var(--color-bg-secondary)] text-[var(--color-text-primary)] shadow-xs border border-[var(--color-border)]'
              : 'text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)]'
          "
        >
          <span>All</span>
        </button>

        <button
          type="button"
          role="tab"
          data-test="walkin-section-tab-intake"
          :aria-selected="activeSection === 'intake'"
          @click="$emit('update:activeSection', 'intake')"
          class="min-h-[34px] px-2.5 sm:px-3 py-1 rounded-lg text-[11px] sm:text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition-colors cursor-pointer"
          :class="
            activeSection === 'intake'
              ? 'bg-[var(--color-bg-secondary)] text-[var(--color-text-primary)] shadow-xs border border-[var(--color-border)]'
              : 'text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)]'
          "
        >
          <span>Intake</span>
        </button>

        <button
          type="button"
          role="tab"
          data-test="walkin-section-tab-log"
          :aria-selected="activeSection === 'log'"
          @click="$emit('update:activeSection', 'log')"
          class="min-h-[34px] px-2.5 sm:px-3 py-1 rounded-lg text-[11px] sm:text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition-colors cursor-pointer"
          :class="
            activeSection === 'log'
              ? 'bg-[var(--color-bg-secondary)] text-[var(--color-text-primary)] shadow-xs border border-[var(--color-border)]'
              : 'text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)]'
          "
        >
          <span>Log</span>
          <span
            class="rounded-md px-1.5 py-0.5 text-[10px] font-bold tabular-nums leading-none"
            :class="
              unpaidCount > 0
                ? 'bg-amber-500/15 text-amber-700 dark:text-amber-400'
                : 'bg-[var(--color-bg-secondary)] text-[var(--color-text-muted)]'
            "
          >
            {{ recentCount }}
          </span>
        </button>
      </div>

      <div class="flex items-center justify-between sm:justify-end gap-2">
        <span
          class="inline-flex items-center gap-1.5 rounded-lg border border-[var(--color-accent)]/25 bg-[var(--color-accent)]/10 px-2.5 py-1 text-[11px] font-semibold text-[var(--color-accent)] tabular-nums"
        >
          <span class="h-1.5 w-1.5 rounded-full bg-[var(--color-accent)]"></span>
          <span>Next Ticket {{ dailyCounter?.formatted_counter || '#001' }}</span>
        </span>
      </div>
    </div>
  </header>
</template>

<script setup>
import { computed, getCurrentInstance } from 'vue';
import { ArrowPathIcon, QueueListIcon } from '@heroicons/vue/24/outline';

defineProps({
  dailyCounter: {
    type: Object,
    default: null,
  },
  activeSection: {
    type: String,
    default: 'all',
  },
  recentCount: {
    type: Number,
    default: 0,
  },
  unpaidCount: {
    type: Number,
    default: 0,
  },
  isRefreshing: {
    type: Boolean,
    default: false,
  },
});

defineEmits(['refresh', 'update:activeSection']);

const instance = getCurrentInstance();
const hasRouter = computed(() => Boolean(instance?.appContext?.config?.globalProperties?.$router));
</script>
