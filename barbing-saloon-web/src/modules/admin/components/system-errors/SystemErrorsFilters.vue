<script setup>
import {
  MagnifyingGlassIcon,
  XMarkIcon,
  FunnelIcon,
} from '@heroicons/vue/24/outline'

defineProps({
  search: {
    type: String,
    default: '',
  },
  statusFilter: {
    type: String,
    default: '',
  },
  severityFilter: {
    type: String,
    default: '',
  },
  categoryFilter: {
    type: String,
    default: '',
  },
})

defineEmits([
  'update:search',
  'update:statusFilter',
  'update:severityFilter',
  'update:categoryFilter',
  'clearFilters',
])
</script>

<template>
  <div class="flex flex-wrap gap-3 items-center">
    <!-- Search Field -->
    <div class="relative flex-1 min-w-[240px]">
      <MagnifyingGlassIcon class="w-4 h-4 text-theme-muted absolute left-3.5 top-1/2 -translate-y-1/2" />
      <input
        :value="search"
        @input="$emit('update:search', $event.target.value)"
        type="text"
        placeholder="Filter error signatures, messages, exceptions…"
        class="w-full pl-10 pr-9 py-2.5 rounded-xl bg-theme-surface border border-theme-border text-theme-text text-xs placeholder-zinc-500 focus:outline-none focus:border-theme-border transition-colors"
      />
      <button
        v-if="search"
        type="button"
        @click="$emit('update:search', '')"
        class="absolute right-3 top-1/2 -translate-y-1/2 p-0.5 text-theme-muted hover:text-theme-text transition-colors"
      >
        <XMarkIcon class="w-3.5 h-3.5" />
      </button>
    </div>

    <!-- Status Selector -->
    <div class="relative">
      <select
        :value="statusFilter"
        @change="$emit('update:statusFilter', $event.target.value)"
        class="px-3.5 py-2.5 rounded-xl bg-theme-surface border border-theme-border text-theme-text text-xs focus:outline-none focus:border-theme-border cursor-pointer appearance-none pr-8 transition-colors"
      >
        <option value="">All Statuses</option>
        <option value="open">Open</option>
        <option value="acknowledged">Acknowledged</option>
        <option value="resolved">Resolved</option>
        <option value="ignored">Ignored</option>
      </select>
      <FunnelIcon class="w-3 h-3 text-theme-muted absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
    </div>

    <!-- Severity Selector -->
    <div class="relative">
      <select
        :value="severityFilter"
        @change="$emit('update:severityFilter', $event.target.value)"
        class="px-3.5 py-2.5 rounded-xl bg-theme-surface border border-theme-border text-theme-text text-xs focus:outline-none focus:border-theme-border cursor-pointer appearance-none pr-8 transition-colors"
      >
        <option value="">All Severities</option>
        <option value="critical">Critical</option>
        <option value="error">Error</option>
        <option value="warning">Warning</option>
        <option value="info">Info</option>
      </select>
      <FunnelIcon class="w-3 h-3 text-theme-muted absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
    </div>

    <!-- Category Selector -->
    <div class="relative">
      <select
        :value="categoryFilter"
        @change="$emit('update:categoryFilter', $event.target.value)"
        class="px-3.5 py-2.5 rounded-xl bg-theme-surface border border-theme-border text-theme-text text-xs focus:outline-none focus:border-theme-border cursor-pointer appearance-none pr-8 transition-colors"
      >
        <option value="">All Categories</option>
        <option value="infra">Infrastructure &amp; Server</option>
        <option value="rate_limit">Rate Limits &amp; Spikes</option>
        <option value="auth">Auth &amp; Security</option>
        <option value="validation">Validation</option>
        <option value="booking">Booking Service</option>
        <option value="payment">Payment Gateway</option>
        <option value="upload">Asset Uploads</option>
        <option value="client">Client Browser</option>
        <option value="routing">Routing / 404</option>
      </select>
      <FunnelIcon class="w-3 h-3 text-theme-muted absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
    </div>

    <!-- Clear Filters Button -->
    <button
      v-if="search || statusFilter || severityFilter || categoryFilter"
      type="button"
      data-test="reset-filters"
      @click="$emit('clearFilters')"
      class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-theme-surface-subtle border border-theme-border text-theme-muted hover:text-theme-text hover:bg-theme-surface-subtle text-xs transition-colors"
    >
      <XMarkIcon class="w-3.5 h-3.5" />
      <span>Reset Filters</span>
    </button>
  </div>
</template>
