<template>
  <div
    class="relative overflow-hidden rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-6 shadow-sm"
    style="background-image: radial-gradient(circle at 96% 4%, rgba(245, 158, 11, 0.08), transparent 52%);"
  >
    <div class="relative z-10 flex flex-col gap-3.5 sm:gap-5 md:flex-row md:items-center md:justify-between">
      <div class="min-w-0">
        <h1
          data-testid="customer-welcome-greeting"
          class="font-display text-xl sm:text-2xl lg:text-3xl font-semibold text-[var(--color-text-primary)] leading-tight truncate"
        >
          Hey, <span class="text-[var(--color-accent)]">{{ greetingTarget }}</span>
        </h1>
        <p
          class="mt-1 text-xs sm:text-sm text-[var(--color-text-secondary)] leading-snug"
          style="text-align: left; hyphens: none;"
        >
          Manage your bookings, check-in codes, and grooming schedule.
        </p>
      </div>

      <div class="grid grid-cols-2 gap-2.5 sm:flex sm:items-center sm:gap-3 shrink-0">
        <RouterLink
          to="/customer/dashboard/services"
          class="inline-flex min-h-[42px] sm:min-h-[44px] items-center justify-center gap-1.5 sm:gap-2 rounded-xl bg-[var(--color-accent)] px-3 sm:px-5 py-2.5 text-xs sm:text-sm font-bold text-white shadow-sm shadow-[var(--color-accent)]/20 hover:brightness-110 active:scale-[0.98] transition-all whitespace-nowrap"
        >
          <ScissorsIcon class="w-4 h-4 shrink-0" />
          <span>Book New Service</span>
        </RouterLink>
        <RouterLink
          to="/customer/dashboard/directions"
          class="inline-flex min-h-[42px] sm:min-h-[44px] items-center justify-center gap-1.5 sm:gap-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/70 px-3 sm:px-5 py-2.5 text-xs sm:text-sm font-semibold text-[var(--color-text-primary)] hover:border-[var(--color-accent)]/50 hover:text-[var(--color-accent)] active:scale-[0.98] transition-all whitespace-nowrap"
        >
          <MapPinIcon class="w-4 h-4 text-[var(--color-accent)] shrink-0" />
          <span>Find Shop</span>
        </RouterLink>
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
