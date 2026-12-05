<template>
  <div class="relative overflow-hidden rounded-xl sm:rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-3.5 sm:p-6 lg:p-8 shadow-sm sm:shadow-xl">
    <!-- Ambient Luxury Glow -->
    <div class="hidden sm:block absolute -right-16 -top-16 h-64 w-64 rounded-full bg-[var(--color-accent)]/5 blur-3xl pointer-events-none"></div>
    <div class="hidden sm:block absolute -left-20 -bottom-20 h-48 w-48 rounded-full bg-emerald-500/5 blur-3xl pointer-events-none"></div>

    <div class="relative z-10 flex flex-col md:flex-row md:items-end md:justify-between gap-2 sm:gap-4 md:gap-6">
      <div class="min-w-0 flex-1">
        <div class="flex items-start justify-between gap-3">
          <div class="min-w-0">
            <div class="flex items-center gap-1.5 sm:gap-2 mb-1 sm:mb-2">
              <span class="inline-block h-1.5 w-1.5 rounded-full bg-[var(--color-accent)] shrink-0"></span>
              <p class="text-[10px] sm:text-xs uppercase tracking-[0.22em] sm:tracking-[0.3em] text-[var(--color-accent)] font-semibold">Service Catalogue</p>
            </div>
            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1">
              <h1 class="font-display text-xl sm:text-3xl lg:text-4xl text-[var(--color-text-primary)] tracking-tight leading-tight">
                {{ title }}
              </h1>
              <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] sm:text-sm font-semibold bg-[var(--color-accent)]/10 text-[var(--color-accent)] border border-[var(--color-accent)]/20 shrink-0">
                {{ totalServices }} available
              </span>
            </div>
          </div>

          <!-- Compact Mobile Refresh Action -->
          <button
            type="button"
            @click="$emit('refresh')"
            :disabled="isRefreshing"
            class="md:hidden shrink-0 inline-flex h-9 w-9 items-center justify-center rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] text-[var(--color-text-secondary)] hover:text-[var(--color-accent)] hover:border-[var(--color-accent)]/30 hover:bg-[var(--color-accent)]/5 transition-all focus:outline-none disabled:opacity-50"
            title="Refresh Services"
            aria-label="Refresh Catalogue"
          >
            <svg
              xmlns="http://www.w3.org/2000/svg"
              fill="none"
              viewBox="0 0 24 24"
              stroke-width="1.8"
              stroke="currentColor"
              class="h-4 w-4"
              :class="{ 'animate-spin text-[var(--color-accent)]': isRefreshing }"
            >
              <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
            </svg>
          </button>
        </div>

        <p class="mt-1.5 sm:mt-2 max-w-2xl text-xs sm:text-sm text-[var(--color-text-secondary)] leading-relaxed">
          {{ subtitle }}
        </p>
      </div>

      <!-- Desktop Live Sync / Refresh Action -->
      <div class="hidden md:flex items-center gap-3 shrink-0">
        <button
          type="button"
          @click="$emit('refresh')"
          :disabled="isRefreshing"
          class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] text-xs font-semibold text-[var(--color-text-secondary)] hover:text-[var(--color-accent)] hover:border-[var(--color-accent)]/30 hover:bg-[var(--color-accent)]/5 transition-all focus:outline-none disabled:opacity-50"
          title="Refresh Services"
        >
          <svg
            xmlns="http://www.w3.org/2000/svg"
            fill="none"
            viewBox="0 0 24 24"
            stroke-width="1.8"
            stroke="currentColor"
            class="h-4 w-4"
            :class="{ 'animate-spin text-[var(--color-accent)]': isRefreshing }"
          >
            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
          </svg>
          <span>{{ isRefreshing ? 'Refreshing...' : 'Refresh Catalogue' }}</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  title: {
    type: String,
    default: 'Our Services'
  },
  subtitle: {
    type: String,
    default: 'Explore our curated menu of master barbering and luxury grooming services.'
  },
  totalServices: {
    type: Number,
    default: 0
  },
  isRefreshing: {
    type: Boolean,
    default: false
  }
});

defineEmits(['refresh']);
</script>

