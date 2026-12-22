<template>
  <div class="relative overflow-hidden rounded-2xl sm:rounded-3xl border border-[var(--color-border)] bg-gradient-to-br from-amber-500/10 via-[var(--color-bg-secondary)] to-[var(--color-bg-secondary)] p-3.5 sm:p-6 md:p-8 shadow-sm">
    <div class="absolute -right-16 -top-16 h-64 w-64 rounded-full bg-[var(--color-accent)]/10 blur-3xl pointer-events-none"></div>
    <div class="absolute -left-20 -bottom-20 h-48 w-48 rounded-full bg-[var(--color-accent)]/5 blur-3xl pointer-events-none"></div>

    <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-5 md:gap-6">
      <div class="min-w-0">
        <h1 class="font-display text-xl sm:text-3xl lg:text-4xl text-[var(--color-text-primary)] leading-tight">
          Your <span class="text-transparent bg-clip-text bg-gradient-to-r from-[var(--color-accent)] via-amber-500 to-amber-600 dark:to-amber-200">Booking Overview</span>
        </h1>
        <p class="mt-1 sm:mt-2 max-w-xl text-xs sm:text-sm text-[var(--color-text-secondary)] leading-relaxed">
          Track upcoming appointments, check-in verification codes, and real-time grooming schedules.
        </p>
      </div>

      <div class="flex flex-col gap-2 sm:gap-2.5 shrink-0">
        <p
          data-testid="customer-welcome-greeting"
          class="text-xs sm:text-sm font-semibold text-[var(--color-text-primary)] truncate"
        >
          Hey, <span class="text-[var(--color-accent)]">{{ greetingTarget }}</span>
        </p>

        <div class="flex flex-col xs:flex-row items-stretch xs:items-center gap-2 sm:gap-3">
          <RouterLink
            to="/customer/dashboard/services"
            class="inline-flex min-h-[42px] sm:min-h-[44px] w-full xs:w-auto flex-1 sm:flex-initial items-center justify-center gap-2 rounded-xl bg-[var(--color-accent)] px-4 sm:px-5 py-2 sm:py-3 text-xs sm:text-sm font-bold text-white shadow-lg shadow-[var(--color-accent)]/20 hover:brightness-110 active:scale-[0.98] transition-all"
          >
            <ScissorsIcon class="w-4 h-4 shrink-0" />
            <span>Book New Service</span>
          </RouterLink>
          <RouterLink
            to="/customer/dashboard/directions"
            class="inline-flex min-h-[42px] sm:min-h-[44px] w-full xs:w-auto items-center justify-center gap-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/70 px-4 sm:px-5 py-2 sm:py-3 text-xs sm:text-sm font-semibold text-[var(--color-text-primary)] hover:border-[var(--color-accent)]/50 hover:text-[var(--color-accent)] active:scale-[0.98] transition-all"
          >
            <MapPinIcon class="w-4 h-4 text-[var(--color-accent)] shrink-0" />
            <span>Find Shop</span>
          </RouterLink>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { getActivePinia } from 'pinia';
import { RouterLink } from 'vue-router';
import { ScissorsIcon, MapPinIcon } from '@heroicons/vue/24/outline';
import { useAuthStore } from '@/modules/auth/store/auth.store';

const props = defineProps({
  user: {
    type: Object,
    default: null,
  },
});

const activeUser = computed(() => {
  if (props.user) return props.user;
  if (!getActivePinia()) return null;
  return useAuthStore().user || null;
});

const formatHandle = (raw) => {
  const cleaned = String(raw || '').trim().replace(/^@+/, '');
  return cleaned ? `@${cleaned}` : '';
};

const greetingTarget = computed(() => {
  const u = activeUser.value;
  if (!u) return 'there';

  const rawUsername = String(u.username || '').trim();
  const hasExplicitHandle = Boolean(u.has_username) || rawUsername.startsWith('@');
  if (hasExplicitHandle && rawUsername) {
    return formatHandle(rawUsername) || 'there';
  }

  const fullName = String(u.name || '').trim();
  if (fullName) {
    return fullName;
  }

  if (rawUsername) {
    return formatHandle(rawUsername) || 'there';
  }

  return 'there';
});
</script>
