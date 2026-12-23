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
            Roster &amp; Shifts
          </p>
          <span
            class="hidden xs:inline-flex items-center rounded-md border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] px-1.5 py-0.5 text-[10px] font-semibold text-[var(--color-text-muted)]"
          >
            Weekly
          </span>
        </div>

        <h1 class="font-display text-xl sm:text-2xl lg:text-3xl font-semibold tracking-tight text-[var(--color-text-primary)] leading-tight">
          Working <span class="text-[var(--color-accent)]">Hours</span>
        </h1>

        <p
          class="mt-1 text-xs sm:text-sm text-[var(--color-text-secondary)] leading-snug"
          style="text-align: left; hyphens: none;"
        >
          Manage weekly chair shifts, toggle days off, and track upcoming appointments.
        </p>
      </div>

      <!-- Compact Utility & Save Actions -->
      <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
        <button
          type="button"
          data-test="refresh-schedule-btn"
          @click="$emit('refresh')"
          :disabled="isRefreshing || isSaving"
          class="min-h-[40px] min-w-[40px] sm:min-h-[42px] px-2.5 sm:px-3.5 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] text-xs font-semibold text-[var(--color-text-primary)] hover:border-[var(--color-accent)]/40 hover:text-[var(--color-accent)] transition-colors inline-flex items-center justify-center gap-1.5 disabled:opacity-50 cursor-pointer"
          title="Refresh schedule"
          aria-label="Refresh schedule"
        >
          <ArrowPathIcon
            class="w-4 h-4 shrink-0"
            :class="{ 'animate-spin text-[var(--color-accent)]': isRefreshing }"
          />
          <span class="hidden sm:inline">{{ isRefreshing ? 'Refreshing...' : 'Refresh' }}</span>
        </button>

        <button
          type="button"
          data-test="save-schedule-btn"
          @click="$emit('save')"
          :disabled="isSaving"
          class="min-h-[40px] sm:min-h-[42px] px-3 sm:px-4 rounded-xl bg-[var(--color-accent)] text-[var(--color-accent-foreground)] text-xs font-bold inline-flex items-center justify-center gap-1.5 hover:brightness-110 transition-all shadow-sm disabled:opacity-50 whitespace-nowrap cursor-pointer"
        >
          <ArrowPathIcon v-if="isSaving" class="w-4 h-4 animate-spin shrink-0" />
          <CheckCircleIcon v-else class="w-4 h-4 shrink-0" />
          <span>
            <span class="sm:hidden">{{ isSaving ? 'Saving...' : 'Save' }}</span>
            <span class="hidden sm:inline">{{ isSaving ? 'Saving...' : 'Save Schedule' }}</span>
          </span>
        </button>
      </div>
    </div>

    <!-- Bottom Section Switch & Save Status -->
    <div class="pt-3.5 border-t border-[var(--color-border)] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 sm:gap-3">
      <div
        role="tablist"
        aria-label="Schedule sections"
        class="grid grid-cols-3 sm:inline-flex w-full sm:w-auto items-center p-1 rounded-xl bg-[var(--color-bg-tertiary)] border border-[var(--color-border)]"
      >
        <button
          type="button"
          role="tab"
          data-test="schedule-section-tab-all"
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
          data-test="schedule-section-tab-roster"
          :aria-selected="activeSection === 'roster'"
          @click="$emit('update:activeSection', 'roster')"
          class="min-h-[34px] px-2.5 sm:px-3 py-1 rounded-lg text-[11px] sm:text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition-colors cursor-pointer"
          :class="
            activeSection === 'roster'
              ? 'bg-[var(--color-bg-secondary)] text-[var(--color-text-primary)] shadow-xs border border-[var(--color-border)]'
              : 'text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)]'
          "
        >
          <span>Roster</span>
          <span class="rounded-md px-1.5 py-0.5 text-[10px] font-bold tabular-nums leading-none bg-[var(--color-bg-secondary)] text-[var(--color-text-muted)]">
            7
          </span>
        </button>

        <button
          type="button"
          role="tab"
          data-test="schedule-section-tab-upcoming"
          :aria-selected="activeSection === 'upcoming'"
          @click="$emit('update:activeSection', 'upcoming')"
          class="min-h-[34px] px-2.5 sm:px-3 py-1 rounded-lg text-[11px] sm:text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition-colors cursor-pointer"
          :class="
            activeSection === 'upcoming'
              ? 'bg-[var(--color-bg-secondary)] text-[var(--color-text-primary)] shadow-xs border border-[var(--color-border)]'
              : 'text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)]'
          "
        >
          <span>Upcoming</span>
          <span
            class="rounded-md px-1.5 py-0.5 text-[10px] font-bold tabular-nums leading-none"
            :class="
              upcomingCount > 0
                ? 'bg-[var(--color-accent)]/15 text-[var(--color-accent)]'
                : 'bg-[var(--color-bg-secondary)] text-[var(--color-text-muted)]'
            "
          >
            {{ upcomingCount }}
          </span>
        </button>
      </div>

      <!-- Sync / Dirty Status Pill -->
      <div class="flex items-center justify-between sm:justify-end">
        <span
          v-if="hasUnsavedChanges"
          class="inline-flex items-center gap-1.5 rounded-lg border border-amber-500/30 bg-amber-500/10 px-2.5 py-1 text-[11px] font-semibold text-amber-700 dark:text-amber-400"
        >
          <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
          <span>Unsaved schedule changes</span>
        </span>
        <span
          v-else
          class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[var(--color-text-muted)]"
        >
          <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
          <span>All changes saved</span>
        </span>
      </div>
    </div>
  </header>
</template>

<script setup>
import { ArrowPathIcon, CheckCircleIcon } from '@heroicons/vue/24/outline';

defineProps({
  isSaving: {
    type: Boolean,
    default: false,
  },
  isRefreshing: {
    type: Boolean,
    default: false,
  },
  hasUnsavedChanges: {
    type: Boolean,
    default: false,
  },
  activeSection: {
    type: String,
    default: 'all',
  },
  upcomingCount: {
    type: Number,
    default: 0,
  },
});

defineEmits(['save', 'refresh', 'update:activeSection']);
</script>
