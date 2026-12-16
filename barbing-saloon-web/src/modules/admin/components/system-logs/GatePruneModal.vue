<template>
  <div
    v-if="isOpen"
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-md"
  >
    <div class="relative mx-auto w-full max-w-md max-h-[calc(100dvh-2rem)] overflow-y-auto rounded-2xl border border-theme-border bg-theme-bg p-5 sm:p-6 shadow-2xl space-y-4">
      <div class="flex items-center gap-3">
        <div class="p-2.5 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-700 dark:text-rose-400">
          <TrashIcon class="w-5 h-5" />
        </div>
        <div>
          <h3 class="text-base font-bold text-theme-text">Prune Gate Telemetry</h3>
          <p class="text-xs text-theme-muted">Clean up historical API and DB conversation logs.</p>
        </div>
      </div>

      <p class="text-xs text-theme-text/70 leading-relaxed">
        Select the retention period. Logs older than the chosen number of days will be permanently removed from the database to keep storage lean and telemetry fast.
      </p>

      <div class="space-y-1.5">
        <label class="text-xs font-semibold text-theme-text/80">Retain Logs For:</label>
        <select
          :value="days"
          @change="$emit('update:days', Number($event.target.value))"
          class="w-full rounded-xl bg-theme-surface-subtle border border-theme-border p-2.5 text-xs text-theme-text outline-none focus:border-[#FF6700]/50"
        >
          <option :value="1" class="bg-theme-bg">Older than 24 hours</option>
          <option :value="7" class="bg-theme-bg">Older than 7 days (Recommended)</option>
          <option :value="14" class="bg-theme-bg">Older than 14 days</option>
          <option :value="30" class="bg-theme-bg">Older than 30 days</option>
        </select>
      </div>

      <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-theme-border">
        <button
          type="button"
          @click="$emit('close')"
          class="px-4 py-2 rounded-xl text-xs font-semibold text-theme-muted hover:text-theme-text hover:bg-theme-surface-subtle transition-colors"
        >
          Cancel
        </button>
        <button
          type="button"
          @click="$emit('confirm')"
          :disabled="isPruning"
          class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold text-white bg-rose-500 hover:bg-rose-600 shadow-lg shadow-rose-500/20 transition-all disabled:opacity-50"
        >
          <ArrowPathIcon v-if="isPruning" class="w-3.5 h-3.5 animate-spin" />
          <TrashIcon v-else class="w-3.5 h-3.5" />
          <span>{{ isPruning ? 'Pruning...' : 'Confirm & Prune' }}</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { TrashIcon, ArrowPathIcon } from '@heroicons/vue/24/outline';

defineProps({
  isOpen: {
    type: Boolean,
    default: false
  },
  days: {
    type: Number,
    default: 7
  },
  isPruning: {
    type: Boolean,
    default: false
  }
});

defineEmits(['close', 'confirm', 'update:days']);
</script>

