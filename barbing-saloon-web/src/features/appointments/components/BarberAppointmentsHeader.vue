<template>
  <header
    class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-6 shadow-sm space-y-3.5 sm:space-y-4 w-full min-w-0"
    style="background-image: radial-gradient(circle at 96% 4%, rgba(245, 158, 11, 0.08), transparent 52%);"
  >
    <!-- Top Identity & Utility Controls -->
    <div class="flex items-start justify-between gap-3 min-w-0">
      <div class="min-w-0 flex-1">
        <div class="flex items-center gap-2 mb-1">
          <span
            class="inline-flex h-2 w-2 rounded-full bg-[var(--color-accent)] animate-pulse shrink-0"
            aria-hidden="true"
          ></span>
          <p
            class="text-[11px] font-bold uppercase tracking-[0.2em] text-[var(--color-accent)]"
            style="text-align: left; hyphens: none;"
          >
            Chair Queue
          </p>
          <span
            class="hidden xs:inline-flex items-center rounded-md border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] px-1.5 py-0.5 text-[10px] font-semibold text-[var(--color-text-muted)]"
          >
            Live
          </span>
        </div>

        <h1 class="font-display text-xl sm:text-2xl lg:text-3xl font-semibold tracking-tight text-[var(--color-text-primary)] leading-tight">
          Chair <span class="text-[var(--color-accent)]">Appointments</span>
        </h1>

        <p
          class="mt-1 text-xs sm:text-sm text-[var(--color-text-secondary)] leading-snug"
          style="text-align: left; hyphens: none;"
        >
          Manage client check-ins, payment verifications, and completed cuts.
        </p>
      </div>

      <!-- Compact Utility & Walk-In Actions -->
      <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
        <button
          type="button"
          data-test="refresh-appointments-btn"
          @click="$emit('refresh')"
          :disabled="loading || isRefreshing"
          class="min-h-[40px] min-w-[40px] sm:min-h-[42px] px-2.5 sm:px-3.5 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] text-xs font-semibold text-[var(--color-text-primary)] hover:border-[var(--color-accent)]/40 hover:text-[var(--color-accent)] transition-colors inline-flex items-center justify-center gap-1.5 disabled:opacity-50 cursor-pointer"
          title="Refresh appointments"
          aria-label="Refresh appointments"
        >
          <ArrowPathIcon
            class="w-4 h-4 shrink-0"
            :class="{ 'animate-spin text-[var(--color-accent)]': loading || isRefreshing }"
          />
          <span class="hidden sm:inline">{{ isRefreshing ? 'Refreshing...' : 'Refresh' }}</span>
        </button>

        <RouterLink
          to="/barber/walk-in"
          data-test="new-walkin-btn"
          class="min-h-[40px] sm:min-h-[42px] px-3 sm:px-4 rounded-xl bg-[var(--color-accent)] text-[var(--color-accent-foreground)] text-xs font-bold inline-flex items-center justify-center gap-1.5 hover:brightness-110 transition-all shadow-sm whitespace-nowrap"
        >
          <UserPlusIcon class="w-4 h-4 shrink-0" />
          <span><span class="sm:hidden">Walk-In</span><span class="hidden sm:inline">New Walk-In</span></span>
        </RouterLink>
      </div>
    </div>

    <!-- Bottom Channel Switch & Search Toolbar -->
    <div class="pt-3.5 border-t border-[var(--color-border)] flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2.5 sm:gap-3">
      <!-- All / Online / Walk-In Segmented Switch -->
      <div
        role="tablist"
        aria-label="Appointment channel"
        class="grid grid-cols-3 sm:inline-flex w-full sm:w-auto items-center p-1 rounded-xl bg-[var(--color-bg-tertiary)] border border-[var(--color-border)]"
      >
        <button
          v-for="ch in channels"
          :key="ch.value"
          type="button"
          role="tab"
          :data-test="`channel-tab-${ch.value}`"
          :aria-selected="channelFilter === ch.value"
          @click="$emit('update:channelFilter', ch.value)"
          class="min-h-[34px] px-2.5 sm:px-3 py-1 rounded-lg text-[11px] sm:text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition-colors cursor-pointer"
          :class="
            channelFilter === ch.value
              ? 'bg-[var(--color-bg-secondary)] text-[var(--color-text-primary)] shadow-xs border border-[var(--color-border)]'
              : 'text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)]'
          "
        >
          <span>{{ ch.label }}</span>
          <span
            class="rounded-md px-1.5 py-0.5 text-[10px] font-bold tabular-nums leading-none"
            :class="
              channelFilter === ch.value
                ? 'bg-[var(--color-accent)]/15 text-[var(--color-accent)]'
                : 'bg-[var(--color-bg-secondary)] text-[var(--color-text-muted)]'
            "
          >
            {{ channelCounts[ch.value] ?? 0 }}
          </span>
        </button>
      </div>

      <!-- Search Input -->
      <div class="relative flex items-center w-full lg:w-72 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] px-3 min-h-[40px] focus-within:border-[var(--color-accent)]/60 transition-colors">
        <MagnifyingGlassIcon class="h-4 w-4 text-[var(--color-text-muted)] shrink-0" />
        <input
          :value="modelValue"
          @input="$emit('update:modelValue', $event.target.value)"
          type="text"
          data-test="appointments-search-input"
          placeholder="Search client, service, or ref..."
          aria-label="Search appointments"
          class="bg-transparent px-2.5 py-1.5 text-base sm:text-xs text-[var(--color-text-primary)] placeholder:text-[var(--color-text-muted)] outline-none w-full min-w-0"
        />
        <button
          v-if="modelValue"
          type="button"
          data-test="clear-appointments-search"
          @click="$emit('update:modelValue', '')"
          class="p-1 rounded-md text-[var(--color-text-muted)] hover:text-[var(--color-text-primary)] cursor-pointer shrink-0"
          aria-label="Clear search"
        >
          <XMarkIcon class="h-3.5 w-3.5" />
        </button>
      </div>
    </div>
  </header>
</template>

<script setup>
import { RouterLink } from 'vue-router';
import {
  ArrowPathIcon,
  MagnifyingGlassIcon,
  UserPlusIcon,
  XMarkIcon,
} from '@heroicons/vue/24/outline';

defineProps({
  modelValue: {
    type: String,
    default: '',
  },
  loading: {
    type: Boolean,
    default: false,
  },
  isRefreshing: {
    type: Boolean,
    default: false,
  },
  channelFilter: {
    type: String,
    default: 'all',
  },
  channelCounts: {
    type: Object,
    default: () => ({ all: 0, online: 0, walk_in: 0 }),
  },
});

defineEmits(['update:modelValue', 'update:channelFilter', 'refresh']);

const channels = [
  { label: 'All', value: 'all' },
  { label: 'Online', value: 'online' },
  { label: 'Walk-In', value: 'walk_in' },
];
</script>
