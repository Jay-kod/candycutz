<template>
  <div
    v-if="isOpen"
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/45 dark:bg-black/75 backdrop-blur-[3px]"
  >
    <div class="relative mx-auto w-full max-w-[360px] md:max-w-md max-h-[calc(100dvh-2rem)] overflow-y-auto rounded-[28px] md:rounded-2xl border border-neutral-200/85 dark:border-white/[0.11] bg-white dark:bg-[#181920] px-6 pt-7 pb-6 md:p-6 shadow-[0_24px_56px_-14px_rgba(17,24,39,0.24)] dark:shadow-[0_28px_68px_-14px_rgba(0,0,0,0.88)] space-y-4">
      <div class="flex flex-col items-center text-center md:flex-row md:items-center md:text-left gap-3">
        <AlertIconBadge type="error" tone="danger" category="destructive" size="lg" class="md:hidden" />
        <AlertIconBadge type="error" tone="danger" category="destructive" size="sm" class="hidden md:inline-flex" />
        <div>
          <h3 class="text-[19px] md:text-base font-bold text-neutral-900 dark:text-white">Prune Gate Telemetry</h3>
          <p class="text-xs text-neutral-500 dark:text-neutral-400">Clean up historical API and DB conversation logs.</p>
        </div>
      </div>

      <p class="text-xs text-neutral-600 dark:text-neutral-400 leading-relaxed text-center md:text-left">
        Select the retention period. Logs older than the chosen number of days will be permanently removed from the database to keep storage lean and telemetry fast.
      </p>

      <div class="space-y-1.5">
        <label class="text-xs font-semibold text-neutral-700 dark:text-neutral-300">Retain Logs For:</label>
        <select
          :value="days"
          @change="$emit('update:days', Number($event.target.value))"
          class="w-full rounded-xl bg-neutral-50 dark:bg-white/[0.06] border border-neutral-200 dark:border-white/10 p-2.5 text-xs text-neutral-900 dark:text-white outline-none focus:border-[#FF6700]/50"
        >
          <option :value="1" class="bg-white dark:bg-[#181920]">Older than 24 hours</option>
          <option :value="7" class="bg-white dark:bg-[#181920]">Older than 7 days (Recommended)</option>
          <option :value="14" class="bg-white dark:bg-[#181920]">Older than 14 days</option>
          <option :value="30" class="bg-white dark:bg-[#181920]">Older than 30 days</option>
        </select>
      </div>

      <div class="grid grid-cols-2 gap-3 pt-2 md:flex md:items-center md:justify-end md:gap-2.5 md:pt-3 md:border-t md:border-neutral-200/80 md:dark:border-white/[0.08]">
        <button
          type="button"
          @click="$emit('close')"
          class="w-full md:w-auto px-4 py-3 md:py-2 rounded-full md:rounded-xl text-xs font-semibold bg-neutral-100 hover:bg-neutral-200/80 dark:bg-white/[0.08] dark:hover:bg-white/[0.14] text-neutral-800 dark:text-neutral-200 transition-colors cursor-pointer"
        >
          Cancel
        </button>
        <button
          type="button"
          @click="$emit('confirm')"
          :disabled="isPruning"
          class="inline-flex w-full md:w-auto items-center justify-center gap-1.5 px-4 py-3 md:py-2 rounded-full md:rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-500 shadow-sm transition-all disabled:opacity-50 cursor-pointer"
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
import AlertIconBadge from '@/core/components/AlertIconBadge.vue';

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
