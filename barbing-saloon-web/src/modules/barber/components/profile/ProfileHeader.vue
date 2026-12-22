<template>
  <div
    class="relative w-full min-w-0 overflow-hidden rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-6 shadow-sm"
    style="background-image: radial-gradient(circle at 96% 4%, rgba(245, 158, 11, 0.08), transparent 52%);"
  >
    <div class="flex flex-col gap-3.5 sm:gap-5 md:flex-row md:items-center md:justify-between">
      <div class="min-w-0">
        <h1 class="font-display text-xl sm:text-2xl lg:text-3xl font-semibold text-[var(--color-text-primary)] leading-tight">
          My <span class="text-[var(--color-accent)]">Profile</span>
        </h1>
        <p
          class="mt-1 text-xs sm:text-sm text-[var(--color-text-secondary)] leading-snug"
          style="text-align: left; hyphens: none;"
        >
          Update your portrait, public bio, specialties, and contact details.
        </p>
      </div>

      <button
        type="button"
        @click="$emit('save')"
        :disabled="saving"
        class="inline-flex min-h-[42px] sm:min-h-[44px] w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-[var(--color-accent)] px-5 py-2.5 text-xs sm:text-sm font-bold text-white shadow-sm shadow-[var(--color-accent)]/20 hover:brightness-110 active:scale-[0.98] transition-all disabled:opacity-50 cursor-pointer shrink-0 whitespace-nowrap"
        data-test="save-profile-btn"
      >
        <span v-if="saving" class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white"></span>
        <CheckCircleIcon v-else class="h-4 w-4 shrink-0" aria-hidden="true" />
        <span>{{ saving ? 'Saving...' : 'Save Profile' }}</span>
      </button>
    </div>
  </div>
</template>

<script setup>
import { CheckCircleIcon } from '@heroicons/vue/24/outline';

defineProps({
  saving: {
    type: Boolean,
    default: false,
  },
});

defineEmits(['save']);
</script>
