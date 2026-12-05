<template>
  <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 p-4 rounded-2xl border border-theme-border bg-theme-surface shadow-lg backdrop-blur-xl">
    <!-- Left: Group Tabs -->
    <div class="flex items-center gap-1.5 p-1 rounded-xl bg-theme-surface-subtle border border-theme-border overflow-x-auto max-w-full">
      <button
        @click="$emit('update:activeGroup', 'All')"
        class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all shrink-0"
        :class="activeGroup === 'All' 
          ? 'bg-admin text-obsidian shadow-sm' 
          : 'text-theme-muted hover:text-theme-text hover:bg-theme-surface-subtle'"
      >
        All Resources
      </button>

      <button
        v-for="group in groups"
        :key="group.id"
        @click="$emit('update:activeGroup', group.id)"
        class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all shrink-0"
        :class="activeGroup === group.id 
          ? 'bg-admin text-obsidian shadow-sm' 
          : 'text-theme-muted hover:text-theme-text hover:bg-theme-surface-subtle'"
      >
        {{ group.name }}
      </button>
    </div>

    <!-- Right: Method & Auth Selectors -->
    <div class="flex flex-wrap items-center gap-3">
      <!-- Method Selector -->
      <div class="flex items-center gap-2">
        <label for="method-select" class="text-xs text-theme-muted hidden sm:inline">Method:</label>
        <select
          id="method-select"
          :value="activeMethod"
          @change="$emit('update:activeMethod', $event.target.value)"
          class="bg-theme-surface-subtle border border-theme-border text-xs text-theme-text/80 rounded-xl px-3 py-2 outline-none focus:border-admin/50 transition-colors cursor-pointer"
        >
          <option value="All" class="bg-theme-surface text-theme-text">All Methods</option>
          <option value="GET" class="bg-theme-surface text-theme-text">GET</option>
          <option value="POST" class="bg-theme-surface text-theme-text">POST</option>
          <option value="PUT" class="bg-theme-surface text-theme-text">PUT</option>
          <option value="PATCH" class="bg-theme-surface text-theme-text">PATCH</option>
          <option value="DELETE" class="bg-theme-surface text-theme-text">DELETE</option>
        </select>
      </div>

      <!-- Auth Scope Selector -->
      <div class="flex items-center gap-2">
        <label for="auth-select" class="text-xs text-theme-muted hidden sm:inline">Auth Scope:</label>
        <select
          id="auth-select"
          :value="activeAuth"
          @change="$emit('update:activeAuth', $event.target.value)"
          class="bg-theme-surface-subtle border border-theme-border text-xs text-theme-text/80 rounded-xl px-3 py-2 outline-none focus:border-admin/50 transition-colors cursor-pointer"
        >
          <option value="All" class="bg-theme-surface text-theme-text">All Scopes</option>
          <option value="public" class="bg-theme-surface text-theme-text">Public Access</option>
          <option value="protected" class="bg-theme-surface text-theme-text">Sanctum Token</option>
        </select>
      </div>

      <!-- Reset Filters Button -->
      <button
        v-if="hasActiveFilters"
        @click="$emit('reset')"
        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-theme-border bg-theme-surface-subtle text-xs text-theme-muted hover:text-theme-text hover:bg-theme-surface-subtle transition-colors"
        title="Reset all filters"
      >
        <ArrowPathIcon class="h-3.5 w-3.5" />
        <span class="hidden xs:inline">Reset</span>
      </button>
    </div>
  </div>
</template>

<script setup>
import { ArrowPathIcon } from '@heroicons/vue/24/outline';

defineProps({
  activeGroup: {
    type: String,
    default: 'All'
  },
  activeMethod: {
    type: String,
    default: 'All'
  },
  activeAuth: {
    type: String,
    default: 'All'
  },
  groups: {
    type: Array,
    required: true
  },
  hasActiveFilters: {
    type: Boolean,
    default: false
  }
});

defineEmits(['update:activeGroup', 'update:activeMethod', 'update:activeAuth', 'reset']);
</script>

