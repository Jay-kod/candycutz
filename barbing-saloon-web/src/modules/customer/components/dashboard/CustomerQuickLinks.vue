<template>
  <article class="min-w-0 rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-6 shadow-sm flex flex-col justify-between">
    <div>
      <div class="pb-3 sm:pb-4 border-b border-[var(--color-border-subtle)]">
        <h2 class="font-display text-base sm:text-xl text-[var(--color-text-primary)] flex items-center gap-2">
          <SparklesIcon class="w-5 h-5 text-[var(--color-accent)] shrink-0" />
          <span>Quick <strong class="text-[var(--color-accent)] font-semibold">Shortcuts</strong></span>
        </h2>
      </div>

      <div class="mt-4 sm:mt-5 grid grid-cols-2 gap-2.5 sm:gap-3 lg:grid-cols-1 lg:gap-2.5">
        <RouterLink 
          v-for="link in quickLinks" 
          :key="link.to" 
          :to="link.to" 
          class="group relative min-w-0 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2.5 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/50 p-3 sm:p-3.5 transition-all duration-300 hover:border-[var(--color-accent)]/40 hover:bg-[var(--color-bg-tertiary)] active:scale-[0.98]"
        >
          <div class="flex flex-col lg:flex-row lg:items-center gap-2.5 lg:gap-3 min-w-0">
            <div class="flex items-center justify-between">
              <div class="p-2 rounded-xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)] text-[var(--color-text-secondary)] group-hover:text-[var(--color-accent)] group-hover:border-[var(--color-accent)]/40 transition-colors shrink-0">
                <component :is="link.icon" class="h-4.5 w-4.5" />
              </div>
              <ChevronRightIcon class="h-4 w-4 text-[var(--color-text-muted)] group-hover:text-[var(--color-accent)] group-hover:translate-x-0.5 transition-all shrink-0 lg:hidden" />
            </div>
            <div class="min-w-0">
              <p class="text-xs sm:text-sm font-semibold text-[var(--color-text-primary)] group-hover:text-[var(--color-accent)] transition-colors truncate">
                {{ link.title }}
              </p>
              <p class="mt-0.5 text-[11px] text-[var(--color-text-muted)] line-clamp-1 lg:truncate">
                {{ link.description }}
              </p>
            </div>
          </div>
          <ChevronRightIcon class="hidden lg:block h-4 w-4 text-[var(--color-text-muted)] group-hover:text-[var(--color-accent)] group-hover:translate-x-1 transition-all shrink-0" />
        </RouterLink>
      </div>
    </div>
  </article>
</template>

<script setup>
import { RouterLink } from 'vue-router';
import {
  SparklesIcon,
  ChevronRightIcon,
  CalendarDaysIcon,
  UserCircleIcon,
  HeartIcon,
  QrCodeIcon,
  UserGroupIcon,
  MapPinIcon,
} from '@heroicons/vue/24/outline';

const quickLinks = [
  { title: 'Our Barbers', description: 'Meet our master stylists', to: '/customer/dashboard/barbers', icon: UserGroupIcon },
  { title: 'My Bookings', description: 'Review & manage appointments', to: '/customer/dashboard/bookings', icon: CalendarDaysIcon },
  { title: 'My Check-In Codes', description: 'QR & check-in verification', to: '/customer/dashboard/my-codes', icon: QrCodeIcon },
  { title: 'Direct Me to Shop', description: 'Live GPS route to the shop', to: '/customer/dashboard/directions', icon: MapPinIcon },
  { title: 'Profile Settings', description: 'Update account preferences', to: '/customer/dashboard/profile', icon: UserCircleIcon },
  { title: 'Saved Styles', description: 'View your favorite haircuts', to: '/customer/dashboard/wishlist', icon: HeartIcon },
];
</script>

