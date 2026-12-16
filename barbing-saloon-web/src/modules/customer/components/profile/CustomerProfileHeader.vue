<template>
  <div
    class="relative w-full max-w-full min-w-0 overflow-hidden rounded-2xl md:rounded-3xl border border-[var(--color-border)] dark:border-white/[0.08] bg-[var(--color-bg-secondary)] dark:bg-[#101116] p-5 sm:p-7 md:p-8 shadow-sm md:shadow-xl"
    data-testid="customer-profile-header"
  >
    <!-- Subtle ambient top glow -->
    <div
      class="pointer-events-none absolute -top-24 left-1/2 h-56 w-80 -translate-x-1/2 rounded-full bg-[var(--color-accent)]/12 blur-3xl"
      aria-hidden="true"
    ></div>

    <div class="relative z-10 mx-auto w-full max-w-xl min-w-0">
      <!-- Top Bar: Centered "Profile" title + Settings quick-jump -->
      <div class="relative flex items-center justify-center">
        <h1 class="text-lg sm:text-xl font-bold tracking-tight text-slate-900 dark:text-white text-center">
          Profile
        </h1>
        <button
          type="button"
          class="absolute right-0 flex h-9 w-9 items-center justify-center rounded-full border border-[var(--color-border)] dark:border-white/10 bg-[var(--color-bg-tertiary)]/70 dark:bg-white/[0.06] text-slate-600 dark:text-white/75 transition-colors hover:border-[var(--color-accent)]/50 hover:text-[var(--color-accent)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)] cursor-pointer"
          aria-label="Account Settings & Security"
          title="Account Settings & Security"
          @click="$emit('open-settings')"
        >
          <Cog6ToothIcon class="h-4.5 w-4.5" aria-hidden="true" />
        </button>
      </div>

      <!-- Centered Larger Rounded-Square Avatar with CandyCutz Gold Ring & Camera Trigger -->
      <div class="mt-6 flex flex-col items-center text-center">
        <button
          type="button"
          class="group relative rounded-3xl focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-[var(--color-bg-secondary)] cursor-pointer"
          aria-label="Change profile photo"
          :disabled="uploading"
          @click="$emit('pick-avatar')"
        >
          <div
            data-testid="customer-profile-avatar"
            class="h-44 w-44 sm:h-52 sm:w-52 md:h-56 md:w-56 rounded-3xl ring-4 ring-[var(--color-accent)] shadow-[0_0_40px_rgba(230,118,0,0.3)] overflow-hidden bg-slate-100 dark:bg-[#191B22] transition-transform duration-200 group-hover:scale-[1.02]"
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
              <span class="font-display text-5xl sm:text-6xl font-bold text-[var(--color-accent)]">
                {{ initials }}
              </span>
            </div>
          </div>

          <!-- Anchored Camera Action Button -->
          <span
            class="absolute -bottom-2.5 -right-2.5 flex h-11 w-11 sm:h-12 sm:w-12 items-center justify-center rounded-2xl border-2 border-[var(--color-accent)] bg-slate-900 dark:bg-[#14151B] text-white shadow-lg transition-transform duration-200 group-hover:scale-105"
          >
            <svg
              v-if="uploading"
              class="h-4.5 w-4.5 animate-spin text-[var(--color-accent)]"
              xmlns="http://www.w3.org/2000/svg"
              fill="none"
              viewBox="0 0 24 24"
              aria-hidden="true"
            >
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
            </svg>
            <CameraIcon v-else class="h-4.5 w-4.5 sm:h-5 sm:w-5" aria-hidden="true" />
          </span>
        </button>

        <!-- Identity Summary: Name, Email, Member Since -->
        <h2
          class="mt-4 max-w-full break-words text-xl sm:text-2xl font-bold tracking-tight text-center"
          :class="hasName ? 'text-slate-900 dark:text-white' : 'text-[var(--color-text-muted)] italic'"
        >
          {{ displayName }}
        </h2>
        <p
          class="mt-1 max-w-full break-all text-xs sm:text-sm text-center"
          :class="hasEmail ? 'text-[var(--color-text-secondary)]' : 'text-[var(--color-text-muted)] italic'"
        >
          {{ displayEmail }}
        </p>
        <p v-if="memberSinceFormatted" class="mt-0.5 text-xs text-[var(--color-text-muted)] text-center">
          Member since {{ memberSinceFormatted }}
        </p>
      </div>

      <!-- Personal Information Summary Card OR Inline Edit Slot -->
      <div class="mt-7">
        <slot v-if="isEditing" name="editor" />

        <template v-else>
          <h3 class="mb-2.5 text-sm sm:text-base font-bold tracking-tight text-slate-900 dark:text-white text-left-forced">
            Personal Information
          </h3>

          <div
            class="overflow-hidden rounded-2xl border border-[var(--color-border)] dark:border-white/[0.07] bg-[var(--color-bg-tertiary)]/55 dark:bg-white/[0.035] divide-y divide-[var(--color-border-subtle)] dark:divide-white/[0.06]"
          >
            <div class="flex items-center justify-between gap-4 px-4 py-3.5 text-xs sm:text-sm">
              <span class="shrink-0 text-[var(--color-text-secondary)]">Username</span>
              <span
                class="truncate text-right"
                :class="hasUsername ? 'font-semibold text-slate-900 dark:text-white' : 'italic text-[var(--color-text-muted)]'"
              >
                {{ displayUsername }}
              </span>
            </div>

            <div class="flex items-center justify-between gap-4 px-4 py-3.5 text-xs sm:text-sm">
              <span class="shrink-0 text-[var(--color-text-secondary)]">Gender</span>
              <span
                class="text-right"
                :class="hasGender ? 'font-semibold text-slate-900 dark:text-white' : 'italic text-[var(--color-text-muted)]'"
              >
                {{ displayGender }}
              </span>
            </div>

            <div class="flex items-center justify-between gap-4 px-4 py-3.5 text-xs sm:text-sm">
              <span class="shrink-0 text-[var(--color-text-secondary)]">Mobile Number</span>
              <span
                class="text-right"
                :class="hasPhone ? 'font-semibold text-slate-900 dark:text-white' : 'italic text-[var(--color-text-muted)]'"
              >
                {{ displayPhone }}
              </span>
            </div>

            <div class="flex items-start justify-between gap-4 px-4 py-3.5 text-xs sm:text-sm">
              <span class="shrink-0 text-[var(--color-text-secondary)]">Grooming Notes</span>
              <span
                class="max-w-[65%] line-clamp-2 text-right"
                :class="hasBio ? 'font-semibold text-slate-900 dark:text-white' : 'italic text-[var(--color-text-muted)]'"
              >
                {{ displayBio }}
              </span>
            </div>

            <div class="flex items-center justify-between gap-4 px-4 py-3.5 text-xs sm:text-sm">
              <span class="shrink-0 text-[var(--color-text-secondary)]">Email Status</span>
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
              <span class="shrink-0 text-[var(--color-text-secondary)]">Total Bookings</span>
              <span class="font-semibold text-slate-900 dark:text-white">
                {{ formattedBookings }}
              </span>
            </div>

            <!-- Bottom Centered Edit Trigger -->
            <button
              type="button"
              data-testid="profile-summary-edit-btn"
              class="flex w-full min-h-[48px] items-center justify-center gap-2 px-4 py-3 text-xs sm:text-sm font-bold text-slate-900 dark:text-white transition-colors hover:bg-[var(--color-accent)]/10 hover:text-[var(--color-accent)] active:scale-[0.99] cursor-pointer"
              @click="$emit('edit')"
            >
              <PencilSquareIcon class="h-4 w-4" aria-hidden="true" />
              <span>Edit</span>
            </button>
          </div>
        </template>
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
  bio: { type: String, default: '' },
  memberSince: { type: String, default: '' },
  isEmailVerified: { type: Boolean, default: false },
  totalBookings: { type: Number, default: 0 },
  uploading: { type: Boolean, default: false },
  isEditing: { type: Boolean, default: false },
});

defineEmits(['pick-avatar', 'avatar-error', 'edit', 'open-settings']);

const UNSET_LABEL = 'Not set yet';

const hasName = computed(() => Boolean(String(props.name || '').trim()));
const displayName = computed(() => (hasName.value ? String(props.name).trim() : UNSET_LABEL));

const hasEmail = computed(() => Boolean(String(props.email || '').trim()));
const displayEmail = computed(() => (hasEmail.value ? String(props.email).trim() : UNSET_LABEL));

const hasUsername = computed(() => {
  const cleaned = String(props.username || '').trim();
  return Boolean(cleaned && cleaned !== '@');
});
const displayUsername = computed(() => (hasUsername.value ? String(props.username).trim() : UNSET_LABEL));

const hasGender = computed(() => {
  const val = String(props.gender || '').toLowerCase().trim();
  return ['male', 'female', 'prefer_not_to_say'].includes(val);
});
const displayGender = computed(() => {
  const val = String(props.gender || '').toLowerCase().trim();
  if (val === 'male') return 'Male';
  if (val === 'female') return 'Female';
  if (val === 'prefer_not_to_say') return 'Prefer not to say';
  return UNSET_LABEL;
});

const hasPhone = computed(() => {
  const cleaned = String(props.phone || '').trim();
  return Boolean(cleaned && cleaned.toUpperCase() !== 'N/A');
});
const displayPhone = computed(() => (hasPhone.value ? String(props.phone).trim() : UNSET_LABEL));

const hasBio = computed(() => Boolean(String(props.bio || '').trim()));
const displayBio = computed(() => (hasBio.value ? String(props.bio).trim() : UNSET_LABEL));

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
  if (count === 0) return 'No visits yet';
  return count === 1 ? '1 visit' : `${count} visits`;
});
</script>
