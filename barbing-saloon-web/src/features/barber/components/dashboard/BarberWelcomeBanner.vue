<template>
  <div
    class="relative w-full min-w-0 overflow-hidden rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-6 shadow-sm"
    style="background-image: radial-gradient(circle at 96% 4%, rgba(245, 158, 11, 0.08), transparent 52%);"
  >
    <div class="flex flex-col gap-3.5 sm:gap-5 md:flex-row md:items-center md:justify-between">
      <div class="min-w-0 flex-1">
        <div class="flex items-start justify-between gap-2">
          <h1
            data-testid="barber-welcome-greeting"
            class="font-display text-xl sm:text-2xl lg:text-3xl font-semibold text-[var(--color-text-primary)] leading-tight truncate"
          >
            Hey, <span class="text-[var(--color-accent)]">{{ firstName }}</span>
          </h1>
          <div class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/70 px-2.5 py-1 text-[10px] sm:text-[11px] font-semibold tabular-nums text-[var(--color-text-secondary)]">
            <span class="text-[var(--color-text-primary)]">{{ currentTime }}</span>
            <span aria-hidden="true" class="text-[var(--color-border)]">·</span>
            <span class="truncate max-w-[92px] sm:max-w-none">{{ currentDate }}</span>
          </div>
        </div>
        <p
          class="mt-1 text-xs sm:text-sm text-[var(--color-text-secondary)] leading-snug"
          style="text-align: left; hyphens: none;"
        >
          Manage today's chair queue, payment receipts, and availability.
        </p>
      </div>

      <!-- Chair Status Segmented Control -->
      <div class="w-full md:w-auto shrink-0 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/60 p-1.5">
        <div class="flex items-center justify-between gap-2 px-2 pb-1.5 text-[10px] font-semibold uppercase tracking-wider text-[var(--color-text-muted)]">
          <span>Chair Status</span>
          <span
            class="inline-flex items-center gap-1.5 font-bold"
            :class="statusTextClass"
          >
            <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full" :class="statusDotClass" />
            {{ formatStatus(myStatus) }}
          </span>
        </div>

        <div
          v-if="myStatus === 'active' || myStatus === 'on_leave'"
          class="grid grid-cols-2 gap-1.5 sm:inline-flex sm:items-center"
        >
          <button
            type="button"
            @click="$emit('toggle-status', 'active')"
            class="inline-flex min-h-[38px] items-center justify-center rounded-lg px-3 py-1.5 text-xs font-bold whitespace-nowrap transition-all cursor-pointer"
            :class="
              myStatus === 'active'
                ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border border-emerald-500/35 shadow-xs'
                : 'border border-transparent text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)] hover:bg-[var(--color-bg-secondary)]/60'
            "
          >
            Available
          </button>
          <button
            type="button"
            @click="$emit('toggle-status', 'on_leave')"
            class="inline-flex min-h-[38px] items-center justify-center rounded-lg px-3 py-1.5 text-xs font-bold whitespace-nowrap transition-all cursor-pointer"
            :class="
              myStatus === 'on_leave'
                ? 'bg-amber-500/15 text-amber-700 dark:text-amber-400 border border-amber-500/35 shadow-xs'
                : 'border border-transparent text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)] hover:bg-[var(--color-bg-secondary)]/60'
            "
          >
            Break / Leave
          </button>
        </div>

        <div
          v-else
          class="flex min-h-[38px] items-center justify-center rounded-lg border px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider"
          :class="myStatus === 'suspended' ? 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/25' : 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/25'"
        >
          {{ myStatus === 'suspended' ? 'Account Suspended' : 'Pending Approval' }}
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { getActivePinia } from 'pinia';
import { useAuthStore } from '@/modules/auth/store/auth.store';

const props = defineProps({
  currentTime: { type: String, required: true },
  currentDate: { type: String, required: true },
  myStatus: { type: String, required: true },
  formatStatus: { type: Function, required: true },
});

defineEmits(['toggle-status']);

const authStore = computed(() => (getActivePinia() ? useAuthStore() : null));

const firstName = computed(() => {
  const rawName = String(authStore.value?.user?.name || '').trim();
  const token = rawName.split(/\s+/).filter(Boolean)[0] || '';
  return token || 'Barber';
});

const statusTextClass = computed(() => {
  if (props.myStatus === 'active') return 'text-emerald-600 dark:text-emerald-400';
  if (props.myStatus === 'suspended') return 'text-rose-600 dark:text-rose-400';
  return 'text-amber-600 dark:text-amber-400';
});

const statusDotClass = computed(() => {
  if (props.myStatus === 'active') return 'bg-emerald-500';
  if (props.myStatus === 'suspended') return 'bg-rose-500';
  return 'bg-amber-500';
});
</script>
