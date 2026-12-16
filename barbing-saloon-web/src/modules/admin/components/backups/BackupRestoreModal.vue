<script setup>
import {
  ExclamationTriangleIcon,
  XMarkIcon,
  ArrowPathIcon,
} from '@heroicons/vue/24/outline'
import AlertIconBadge from '@/core/components/AlertIconBadge.vue'

defineProps({
  show: {
    type: Boolean,
    default: false,
  },
  restoring: {
    type: Boolean,
    default: false,
  },
  selectedBackup: {
    type: Object,
    default: null,
  },
  formatTime: {
    type: Function,
    required: true,
  },
})

defineEmits(['close', 'restore'])
</script>

<template>
  <Teleport to="body">
    <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <!-- Backdrop -->
      <div
        class="fixed inset-0 bg-black/45 dark:bg-black/75 backdrop-blur-[3px] transition-opacity"
        @click="$emit('close')"
      ></div>

      <!-- Modal Content -->
      <div class="relative mx-auto w-full max-w-[360px] md:max-w-md max-h-[calc(100dvh-2rem)] overflow-y-auto bg-white dark:bg-[#181920] border border-neutral-200/85 dark:border-white/[0.11] rounded-[28px] md:rounded-2xl px-6 pt-7 pb-6 md:p-6 shadow-[0_24px_56px_-14px_rgba(17,24,39,0.24)] dark:shadow-[0_28px_68px_-14px_rgba(0,0,0,0.88)] z-10 space-y-5 animate-fade-in">
        <!-- Header -->
        <div class="flex flex-col items-center text-center md:flex-row md:items-center md:justify-between md:text-left">
          <div class="flex flex-col items-center gap-3 md:flex-row">
            <AlertIconBadge type="error" tone="danger" category="backup" size="lg" class="md:hidden" />
            <AlertIconBadge type="error" tone="danger" category="backup" size="sm" class="hidden md:inline-flex" />
            <div>
              <h3 class="text-[19px] md:text-base font-bold text-neutral-900 dark:text-white tracking-tight">Confirm Database Restore</h3>
              <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold">Irreversible Destructive Operation</p>
            </div>
          </div>
          <button
            type="button"
            @click="$emit('close')"
            class="hidden md:inline-flex p-1.5 rounded-lg text-neutral-400 hover:text-neutral-800 dark:hover:text-white hover:bg-neutral-100 dark:hover:bg-white/10 transition-colors cursor-pointer"
          >
            <XMarkIcon class="w-5 h-5" />
          </button>
        </div>

        <!-- Warning Alert Body -->
        <div class="rounded-xl bg-rose-500/10 border border-rose-500/25 p-4">
          <div class="flex items-start gap-3">
            <ExclamationTriangleIcon class="w-5 h-5 text-rose-700 dark:text-rose-400 shrink-0 mt-0.5" />
            <div class="text-xs text-theme-text space-y-2">
              <p>
                <strong class="text-rose-700 dark:text-rose-400">Critical Warning:</strong> Restoring this snapshot will <strong>completely overwrite all current tables and active data</strong> in the production relational database.
              </p>
              <div class="space-y-1 font-mono text-[11px] pt-1">
                <p>Target: <span class="text-theme-text font-bold">{{ selectedBackup?.filename }}</span></p>
                <p>Size: <span class="text-theme-text">{{ selectedBackup?.size_formatted }}</span></p>
                <p>Snapshot Date: <span class="text-theme-text">{{ formatTime(selectedBackup?.created_at) }}</span></p>
              </div>
            </div>
          </div>
        </div>

        <!-- Action Buttons -->
        <div class="grid grid-cols-2 gap-3 pt-1">
          <button
            type="button"
            @click="$emit('close')"
            class="w-full py-3 md:py-2.5 rounded-full md:rounded-xl bg-neutral-100 hover:bg-neutral-200/80 dark:bg-white/[0.08] dark:hover:bg-white/[0.14] text-neutral-800 dark:text-neutral-200 text-xs font-semibold transition-colors cursor-pointer"
          >
            Cancel
          </button>
          <button
            type="button"
            @click="$emit('restore')"
            :disabled="restoring"
            class="w-full py-3 md:py-2.5 rounded-full md:rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold shadow-sm transition-all disabled:opacity-50 flex items-center justify-center gap-2 cursor-pointer"
          >
            <ArrowPathIcon v-if="restoring" class="w-4 h-4 animate-spin" />
            <span>{{ restoring ? 'Restoring Database…' : 'Confirm & Restore' }}</span>
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

