<template>
  <div
    class="relative overflow-hidden rounded-2xl md:rounded-3xl border border-[var(--color-border)] dark:border-white/[0.08] bg-[var(--color-bg-secondary)] dark:bg-[#101116] p-5 sm:p-7 md:p-8 shadow-sm md:shadow-2xl"
    data-testid="customer-profile-header"
  >
    <!-- Subtle ambient top glow -->
    <div
      class="pointer-events-none absolute -top-24 left-1/2 h-48 w-72 -translate-x-1/2 rounded-full bg-[var(--color-accent)]/10 blur-3xl"
      aria-hidden="true"
    ></div>

    <div class="relative z-10 mx-auto max-w-xl">
      <!-- Top Bar: Centered "Profile" title + Settings quick-jump -->
      <div class="relative flex items-center justify-center">
        <h1 class="text-lg sm:text-xl font-bold tracking-tight text-slate-900 dark:text-white text-center">
          Profile
        </h1>
        <button
          type="button"
          class="absolute right-0 flex h-9 w-9 items-center justify-center rounded-full border border-[var(--color-border)] dark:border-white/10 bg-[var(--color-bg-tertiary)]/70 dark:bg-white/[0.06] text-slate-600 dark:text-white/75 transition-colors hover:border-[var(--color-accent)]/50 hover:text-[var(--color-accent)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)]"
          aria-label="Account Settings & Security"
          title="Account Settings & Security"
          @click="$emit('open-settings')"
        >
          <Cog6ToothIcon class="h-4.5 w-4.5" aria-hidden="true" />
        </button>
      </div>

      <!-- Centered Circular Avatar with CandyCutz Accent Ring & Camera Trigger -->
      <div class="mt-6 flex flex-col items-center text-center">
        <button
          type="button"
          class="group relative rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-[var(--color-bg-secondary)] cursor-pointer"
          aria-label="Change profile photo"
          :disabled="uploading"
          @click="$emit('pick-avatar')"
        >
          <div
            class="h-24 w-24 sm:h-28 sm:w-28 rounded-full ring-[3px] ring-[var(--color-accent)] shadow-[0_0_28px_rgba(230,118,0,0.24)] overflow-hidden bg-slate-100 dark:bg-[#191B22] transition-transform duration-200 group-hover:scale-[1.02]"
          >
            <img
              v-if="avatarPreview"
              :src="avatarPreview"
              :alt="displayName"
              decoding="async"
              fetchpriority="high"
              class="h-full w-full object-cover"
              @error="$emit('avatar-error')"
            />
            <div v-else class="flex h-full w-full items-center justify-center bg-[var(--color-accent)]/12">
              <span class="font-display text-2xl sm:text-3xl font-bold text-[var(--color-accent)]">
                {{ initials }}
              </span>
            </div>
          </div>

          <!-- Anchored Camera Action Button -->
          <span
            class="absolute bottom-0 right-0 flex h-8 w-8 sm:h-9 sm:w-9 items-center justify-center rounded-full border-2 border-[var(--color-accent)] bg-slate-900 dark:bg-[#14151B] text-white shadow-md transition-transform duration-200 group-hover:scale-105"
          >
            <svg
              v-if="uploading"
              class="h-4 w-4 animate-spin text-[var(--color-accent)]"
              xmlns="http://www.w3.org/2000/svg"
              fill="none"
              viewBox="0 0 24 24"
              aria-hidden="true"
            >
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
            </svg>
            <CameraIcon v-else class="h-4 w-4" aria-hidden="true" />
          </span>
        </button>

        <!-- Identity Summary: Name, Email, Member Since -->
        <h2 class="mt-4 text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-white text-center">
          {{ displayName }}
        </h2>
        <p v-if="email" class="mt-1 text-xs sm:text-sm text-[var(--color-text-secondary)] text-center">
          {{ email }}
        </p>
        <p v-if="memberSinceFormatted" class="mt-0.5 text-xs text-[var(--color-text-muted)] text-center">
          Member since {{ memberSinceFormatted }}
        </p>
      </div>

      <!-- Personal Information Grouped Card -->
      <div class="mt-7">
        <h3 class="mb-2.5 text-sm sm:text-base font-bold tracking-tight text-slate-900 dark:text-white text-left-forced">
          Personal Information
        </h3>

        <div
          class="overflow-hidden rounded-2xl border border-[var(--color-border)] dark:border-white/[0.07] bg-[var(--color-bg-tertiary)]/55 dark:bg-white/[0.035] divide-y divide-[var(--color-border-subtle)] dark:divide-white/[0.06]"
        >
          <div class="flex items-center justify-between gap-4 px-4 py-3.5 text-xs sm:text-sm">
            <span class="text-[var(--color-text-secondary)]">Username</span>
            <span class="font-semibold text-slate-900 dark:text-white truncate">
              {{ displayUsername }}
            </span>
          </div>

          <div class="flex items-center justify-between gap-4 px-4 py-3.5 text-xs sm:text-sm">
            <span class="text-[var(--color-text-secondary)]">Gender</span>
            <span class="font-semibold text-slate-900 dark:text-white">
              {{ displayGender }}
            </span>
          </div>

          <div class="flex items-center justify-between gap-4 px-4 py-3.5 text-xs sm:text-sm">
            <span class="text-[var(--color-text-secondary)]">Mobile Number</span>
            <span class="font-semibold text-slate-900 dark:text-white">
              {{ displayPhone }}
            </span>
          </div>

          <div class="flex items-center justify-between gap-4 px-4 py-3.5 text-xs sm:text-sm">
            <span class="text-[var(--color-text-secondary)]">Email Status</span>
            <span
              class="inline-flex items-center gap-1.5 font-semibold"
              :class="isEmailVerified ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400'"
            >
              <span
                class="h-1.5 w-1.5 rounded-full"
                :class="isEmailVerified ? 'bg-emerald-500' : 'bg-amber-500'"
              ></span>
              {{ isEmailVerified ? 'Verified' : 'Unverified' }}
            </span>
          </div>

          <div class="flex items-center justify-between gap-4 px-4 py-3.5 text-xs sm:text-sm">
            <span class="text-[var(--color-text-secondary)]">Total Bookings</span>
            <span class="font-semibold text-slate-900 dark:text-white">
              {{ formattedBookings }}
            </span>
          </div>

          <!-- Bottom Centered Edit Trigger -->
          <button
            type="button"
            data-testid="profile-summary-edit-btn"
            class="flex w-full min-h-[46px] items-center justify-center gap-2 px-4 py-3 text-xs sm:text-sm font-bold text-slate-900 dark:text-white transition-colors hover:bg-[var(--color-accent)]/10 hover:text-[var(--color-accent)] active:scale-[0.99] cursor-pointer"
            @click="$emit('edit')"
          >
            <PencilSquareIcon class="h-4 w-4" aria-hidden="true" />
            <span>Edit</span>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { CameraIcon, Cog6ToothIcon, PencilSquareIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
  avatarPreview: { type: String, default: null },
  initials: { type: String, default: '?' },
  name: { type: String, default: '' },
  email: { type: String, default: '' },
  username: { type: String, default: '' },
  phone: { type: String, default: '' },
  gender: { type: String, default: '' },
  memberSince: { type: String, default: '' },
  isEmailVerified: { type: Boolean, default: false },
  totalBookings: { type: Number, default: 0 },
  uploading: { type: Boolean, default: false },
});

defineEmits(['pick-avatar', 'avatar-error', 'edit', 'open-settings']);

const displayName = computed(() => props.name?.trim() || 'CandyCutz Member');

const displayUsername = computed(() => {
  const cleaned = String(props.username || '').trim();
  return cleaned && cleaned !== '@' ? cleaned : 'Not set';
});

const displayGender = computed(() => {
  const val = String(props.gender || '').toLowerCase().trim();
  if (val === 'male') return 'Male';
  if (val === 'female') return 'Female';
  if (val === 'prefer_not_to_say') return 'Prefer not to say';
  return 'Not set';
});

const displayPhone = computed(() => {
  const cleaned = String(props.phone || '').trim();
  return cleaned || 'Not set';
});

const memberSinceFormatted = computed(() => {
  if (!props.memberSince) return '';
  const date = new Date(props.memberSince);
  if (Number.isNaN(date.getTime())) return '';
  const y = date.getFullYear();
  const m = String(date.getMonth() + 1).padStart(2, '0');
  const d = String(date.getDate()).padStart(2, '0');
  return `${y}-${m}-${d}`;
});

const formattedBookings = computed(() => {
  const count = Number(props.totalBookings || 0);
  return count === 1 ? '1 visit' : `${count} visits`;
});
</script>
