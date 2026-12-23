<template>
  <div
    class="relative w-full min-w-0 overflow-hidden rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-3.5 sm:p-5 shadow-sm"
    style="background-image: radial-gradient(circle at 96% 4%, rgba(245, 158, 11, 0.08), transparent 52%);"
  >
    <div class="flex flex-wrap items-center justify-between gap-2.5 sm:gap-4">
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

      <span
        v-if="hasUnsavedChanges"
        class="inline-flex items-center gap-1.5 rounded-full border border-[var(--color-accent)]/30 bg-[var(--color-accent)]/10 px-2.5 py-1 text-[11px] font-semibold text-[var(--color-accent)] shrink-0"
        data-test="header-unsaved-badge"
      >
        <span class="h-1.5 w-1.5 rounded-full bg-[var(--color-accent)] animate-pulse" aria-hidden="true"></span>
        <span>Unsaved changes</span>
      </span>
    </div>
  </div>
</template>

<script setup>
defineProps({
  hasUnsavedChanges: {
    type: Boolean,
    default: false,
  },
});
</script>
