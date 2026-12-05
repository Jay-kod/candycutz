<script setup>
import {
  XMarkIcon,
  PlusIcon,
  ArrowPathIcon,
} from '@heroicons/vue/24/outline'

defineProps({
  show: {
    type: Boolean,
    default: false,
  },
  creating: {
    type: Boolean,
    default: false,
  },
})

defineEmits(['close', 'create'])
</script>

<template>
  <Teleport to="body">
    <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <!-- Backdrop -->
      <div
        class="fixed inset-0 bg-black/75 backdrop-blur-sm transition-opacity"
        @click="$emit('close')"
      ></div>

      <!-- Modal Content -->
      <div class="relative w-full max-w-md bg-theme-surface border border-theme-border rounded-2xl p-6 shadow-2xl z-10 space-y-5 animate-fade-in">
        <!-- Header -->
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-[#FF6700]/10 border border-[#FF6700]/25 flex items-center justify-center">
              <PlusIcon class="w-5 h-5 text-[#FF6700]" />
            </div>
            <div>
              <h3 class="text-base font-bold text-theme-text tracking-tight">Generate Database Snapshot</h3>
              <p class="text-xs text-theme-muted">Trigger full mysqldump archive of all tables</p>
            </div>
          </div>
          <button
            type="button"
            @click="$emit('close')"
            class="p-1.5 rounded-lg text-theme-muted hover:text-theme-text hover:bg-theme-surface-subtle transition-colors"
          >
            <XMarkIcon class="w-5 h-5" />
          </button>
        </div>

        <!-- Form Body -->
        <div class="space-y-4">
          <div class="rounded-xl border border-theme-border bg-theme-surface-subtle px-4 py-3">
            <p class="text-xs font-semibold text-theme-text">Automatic filename</p>
            <p class="text-[10px] text-theme-muted mt-1 font-mono">
              The snapshot will be named with the current date and time.
            </p>
          </div>

          <!-- Actions -->
          <div class="flex items-center gap-3 pt-2">
            <button
              type="button"
              @click="$emit('close')"
              class="flex-1 py-2.5 rounded-xl bg-theme-surface-subtle border border-theme-border text-theme-muted text-xs font-semibold hover:text-theme-text hover:bg-theme-surface-subtle transition-all"
            >
              Cancel
            </button>
            <button
              type="button"
              @click="$emit('create')"
              :disabled="creating"
              class="flex-1 py-2.5 rounded-xl bg-gradient-to-r from-[#FF6700] to-amber-600 text-white text-xs font-semibold hover:brightness-110 transition-all shadow-lg shadow-[#FF6700]/20 disabled:opacity-50 flex items-center justify-center gap-2"
            >
              <ArrowPathIcon v-if="creating" class="w-4 h-4 animate-spin" />
              <span>{{ creating ? 'Generating Dump…' : 'Generate Snapshot' }}</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  </Teleport>
</template>

