<template>
  <section class="w-full min-w-0 rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] shadow-sm overflow-hidden">
    <!-- Inset Cover Picture Banner -->
    <div class="p-2.5 sm:p-3.5 pb-0">
      <div class="relative w-full h-40 xs:h-44 sm:h-56 lg:h-64 rounded-xl sm:rounded-2xl overflow-hidden border border-[var(--color-border-subtle)] bg-[var(--color-bg-tertiary)] group">
        <template v-if="hasCoverImage && !coverFailed">
          <img
            :src="getFullImageUrl(coverPath)"
            :alt="barber.name"
            class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.02] cursor-pointer"
            data-test="barber-hero-cover"
            @click="$emit('view-cover')"
            @error="$emit('cover-error')"
          />
          <div class="absolute inset-0 bg-gradient-to-t from-black/30 via-transparent to-black/10 pointer-events-none"></div>
        </template>

        <div
          v-else
          class="h-full w-full flex flex-col items-center justify-center gap-1.5 px-4 text-center"
          style="background-image: radial-gradient(circle at 85% 20%, rgba(245, 158, 11, 0.16), transparent 55%), linear-gradient(135deg, var(--color-bg-tertiary) 0%, var(--color-bg-secondary) 100%);"
        >
          <ScissorsIcon class="h-7 w-7 text-[var(--color-accent)]/60" aria-hidden="true" />
          <span class="text-[10px] uppercase tracking-[0.22em] font-semibold text-[var(--color-text-muted)]">
            CandyCutz Master Chair
          </span>
        </div>
      </div>
    </div>

    <!-- Overlapping Bottom-Left Circular Avatar & Right Action Buttons -->
    <div class="relative z-10 flex items-start justify-between gap-2.5 sm:gap-4 px-4 sm:px-6 -mt-12 sm:-mt-16">
      <div class="relative shrink-0">
        <div
          class="relative h-24 w-24 sm:h-32 sm:w-32 rounded-full overflow-hidden border-4 border-[var(--color-bg-secondary)] shadow-md bg-[var(--color-bg-tertiary)] group transition-all"
          :class="hasAvatarImage && !avatarFailed ? 'cursor-pointer hover:ring-2 hover:ring-[var(--color-accent)]/60' : ''"
          :tabindex="hasAvatarImage && !avatarFailed ? 0 : -1"
          :role="hasAvatarImage && !avatarFailed ? 'button' : undefined"
          :title="hasAvatarImage && !avatarFailed ? 'Click to view profile picture' : barber.name"
          data-test="btn-view-avatar"
          @click="hasAvatarImage && !avatarFailed ? $emit('view-avatar') : null"
          @keydown.enter="hasAvatarImage && !avatarFailed ? $emit('view-avatar') : null"
        >
          <img
            v-if="hasAvatarImage && !avatarFailed"
            :src="getFullImageUrl(avatarPath)"
            :alt="barber.name"
            class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
            @error="$emit('avatar-error')"
          />
          <div
            v-else
            class="h-full w-full flex items-center justify-center bg-gradient-to-br from-[var(--color-accent)]/20 to-amber-900/35 text-[var(--color-accent)] text-2xl sm:text-3xl font-display font-bold"
          >
            {{ getInitials(barber.name) }}
          </div>
          <div
            v-if="hasAvatarImage && !avatarFailed"
            class="hidden sm:flex absolute inset-0 bg-black/45 opacity-0 group-hover:opacity-100 items-center justify-center transition-opacity"
          >
            <EyeIcon class="h-6 w-6 text-white drop-shadow" aria-hidden="true" />
          </div>
        </div>

        <!-- Bottom-right status rim badge -->
        <span
          class="absolute bottom-1 right-1 h-6 w-6 sm:h-7 sm:w-7 rounded-full border-2 border-[var(--color-bg-secondary)] flex items-center justify-center shadow-sm"
          :class="isBarberAvailable ? 'bg-emerald-500 text-white' : 'bg-amber-500 text-white'"
          :title="isBarberAvailable ? 'Available For Booking' : 'Chair Busy'"
        >
          <CheckIcon v-if="isBarberAvailable" class="h-3.5 w-3.5 stroke-[2.5]" aria-hidden="true" />
          <ClockIcon v-else class="h-3.5 w-3.5 stroke-[2.5]" aria-hidden="true" />
        </span>
      </div>

      <!-- Right-aligned quick actions below cover banner -->
      <div class="flex flex-wrap items-center justify-end gap-1.5 sm:gap-2 pt-[56px] sm:pt-[74px] min-w-0">
        <button
          v-if="hasCoverImage && !coverFailed"
          type="button"
          @click="$emit('view-cover')"
          class="inline-flex min-h-[36px] sm:min-h-[40px] items-center justify-center gap-1.5 rounded-full border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] px-3 sm:px-3.5 py-1.5 text-xs font-semibold text-[var(--color-text-primary)] hover:border-[var(--color-accent)]/50 hover:text-[var(--color-accent)] transition-colors cursor-pointer whitespace-nowrap"
          data-test="btn-view-cover"
          title="View Cover Picture in full resolution"
        >
          <PhotoIcon class="h-4 w-4 text-[var(--color-accent)] shrink-0" aria-hidden="true" />
          <span>View Cover</span>
        </button>

        <button
          type="button"
          @click="copyProfileLink"
          class="inline-flex h-9 w-9 sm:h-10 sm:w-10 items-center justify-center rounded-full border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] text-[var(--color-text-secondary)] hover:border-[var(--color-accent)]/50 hover:text-[var(--color-accent)] transition-colors cursor-pointer"
          :title="copied ? 'Link copied' : 'Copy profile link'"
          :aria-label="copied ? 'Profile link copied' : 'Copy profile link'"
          data-test="btn-copy-profile-link"
        >
          <CheckIcon v-if="copied" class="h-4 w-4 text-emerald-500" aria-hidden="true" />
          <LinkIcon v-else class="h-4 w-4" aria-hidden="true" />
        </button>

        <a
          v-if="instagramHref"
          :href="instagramHref"
          target="_blank"
          rel="noopener noreferrer"
          class="inline-flex h-9 w-9 sm:h-10 sm:w-10 items-center justify-center rounded-full border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] text-[var(--color-text-secondary)] hover:border-[var(--color-accent)]/50 hover:text-[var(--color-accent)] transition-colors"
          title="Instagram Profile"
          aria-label="Instagram Profile"
          data-test="btn-instagram-link"
        >
          <ArrowTopRightOnSquareIcon class="h-4 w-4" aria-hidden="true" />
        </a>
      </div>
    </div>

    <!-- Identity, Bio Excerpt, Divided Stats Strip & Mobile Primary CTA -->
    <div class="px-4 sm:px-6 pt-3 sm:pt-4 pb-4 sm:pb-6 space-y-4 min-w-0">
      <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-2">
          <h1 class="font-display text-2xl sm:text-3xl font-bold text-[var(--color-text-primary)] leading-tight">
            {{ barber.name }}
          </h1>
          <span
            class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider"
            :class="isBarberAvailable
              ? 'border-emerald-500/25 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'
              : 'border-amber-500/25 bg-amber-500/10 text-amber-600 dark:text-amber-400'"
          >
            <span class="h-1.5 w-1.5 rounded-full" :class="isBarberAvailable ? 'bg-emerald-500' : 'bg-amber-500'"></span>
            <span>{{ isBarberAvailable ? 'Available For Booking' : 'Chair Busy' }}</span>
          </span>
        </div>

        <p
          class="mt-1 text-xs sm:text-sm text-[var(--color-text-muted)]"
          style="text-align: left; hyphens: none;"
        >
          <span v-if="barber.username" class="font-medium">@{{ barber.username }} · </span>
          <span class="font-semibold text-[var(--color-accent)]">Master Barber &amp; Stylist</span>
        </p>

        <p
          class="mt-2.5 text-xs sm:text-sm text-[var(--color-text-secondary)] leading-relaxed line-clamp-2"
          style="text-align: left; hyphens: none;"
        >
          {{ barber.bio || 'Specializing in precision scissor cuts, skin fades, beard shaping, and customized luxury salon experiences.' }}
        </p>
      </div>

      <!-- 3-Column Divided Metrics Strip -->
      <div class="grid grid-cols-3 divide-x divide-[var(--color-border-subtle)] border-y border-[var(--color-border-subtle)] py-3">
        <div class="pr-2 sm:pr-4 min-w-0">
          <span class="block text-[10px] sm:text-xs font-medium text-[var(--color-text-muted)] truncate">Experience</span>
          <span class="mt-0.5 block font-display text-base sm:text-lg font-bold text-[var(--color-text-primary)] tabular-nums">
            {{ barber.experience_years || barber.years_experience || '5+' }} Yrs
          </span>
        </div>
        <div class="px-2 sm:px-4 min-w-0">
          <span class="block text-[10px] sm:text-xs font-medium text-[var(--color-text-muted)] truncate">Rating</span>
          <span class="mt-0.5 inline-flex items-center gap-1 font-display text-base sm:text-lg font-bold text-[var(--color-text-primary)] tabular-nums">
            <span>{{ Number(barber.rating || 5.0).toFixed(1) }}</span>
            <StarIcon class="h-4 w-4 text-amber-500 fill-current shrink-0" aria-hidden="true" />
          </span>
        </div>
        <div class="pl-2 sm:pl-4 min-w-0">
          <span class="block text-[10px] sm:text-xs font-medium text-[var(--color-text-muted)] truncate">Reviews</span>
          <span class="mt-0.5 block font-display text-base sm:text-lg font-bold text-[var(--color-text-primary)] tabular-nums">
            {{ barber.total_reviews || 12 }}
          </span>
        </div>
      </div>

      <!-- Mobile Quick Actions Row (above the fold on phones) -->
      <div class="flex items-center gap-2.5 lg:hidden">
        <button
          v-if="useBookButton"
          type="button"
          data-test="hero-book-barber-btn"
          @click="$emit('book', barber)"
          class="flex-1 min-h-[42px] inline-flex items-center justify-center gap-1.5 rounded-xl bg-[var(--color-accent)] px-4 py-2 text-xs font-bold text-[var(--color-accent-foreground)] shadow-sm hover:bg-[var(--color-accent-hover)] active:scale-[0.98] transition-all cursor-pointer"
        >
          <span>{{ resolvedBookLabel }}</span>
          <ChevronRightIcon class="h-4 w-4 shrink-0" aria-hidden="true" />
        </button>
        <RouterLink
          v-else
          :to="bookTo || { path: '/customer/dashboard/services', query: { barber_id: barber.id } }"
          data-test="hero-book-barber-btn"
          class="flex-1 min-h-[42px] inline-flex items-center justify-center gap-1.5 rounded-xl bg-[var(--color-accent)] px-4 py-2 text-xs font-bold text-[var(--color-accent-foreground)] shadow-sm hover:bg-[var(--color-accent-hover)] active:scale-[0.98] transition-all"
        >
          <span>{{ resolvedBookLabel }}</span>
          <ChevronRightIcon class="h-4 w-4 shrink-0" aria-hidden="true" />
        </RouterLink>

        <button
          v-if="hasGallery"
          type="button"
          @click="$emit('scroll-gallery')"
          class="min-h-[42px] inline-flex items-center justify-center gap-1.5 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] px-3.5 py-2 text-xs font-semibold text-[var(--color-text-primary)] hover:border-[var(--color-accent)]/50 transition-colors cursor-pointer shrink-0"
          data-test="hero-portfolio-btn"
        >
          <PhotoIcon class="h-4 w-4 text-[var(--color-accent)] shrink-0" aria-hidden="true" />
          <span>Portfolio</span>
        </button>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed, onUnmounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { getStorageUrl } from '@/core/utils/url';
import {
  ArrowTopRightOnSquareIcon,
  CheckIcon,
  ChevronRightIcon,
  ClockIcon,
  EyeIcon,
  LinkIcon,
  PhotoIcon,
  ScissorsIcon,
  StarIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
  barber: { type: Object, required: true },
  firstName: { type: String, required: true },
  isBarberAvailable: { type: Boolean, required: true },
  coverFailed: { type: Boolean, default: false },
  avatarFailed: { type: Boolean, default: false },
  bookTo: { type: [String, Object], default: null },
  useBookButton: { type: Boolean, default: false },
  resolvedBookLabel: { type: String, required: true },
  hasGallery: { type: Boolean, default: false },
});

defineEmits(['view-avatar', 'view-cover', 'cover-error', 'avatar-error', 'book', 'scroll-gallery']);

const copied = ref(false);
let copyTimer = null;

const coverPath = computed(() => props.barber?.cover_image || props.barber?.cover_image_url || '');
const avatarPath = computed(() => props.barber?.avatar || props.barber?.avatar_url || '');
const hasCoverImage = computed(() => Boolean(coverPath.value));
const hasAvatarImage = computed(() => Boolean(avatarPath.value));

const instagramHref = computed(() => {
  const raw = props.barber?.instagram_url?.trim();
  if (!raw) return '';
  if (/^https?:\/\//i.test(raw)) return raw;
  const handle = raw.replace(/^@/, '').replace(/^instagram\.com\//i, '');
  return handle ? `https://instagram.com/${handle}` : '';
});

function getFullImageUrl(path) {
  return getStorageUrl(path);
}

function getInitials(name) {
  if (!name) return 'CC';
  return name
    .split(' ')
    .filter(Boolean)
    .map((w) => w[0])
    .join('')
    .substring(0, 2)
    .toUpperCase();
}

async function copyProfileLink() {
  try {
    if (typeof navigator !== 'undefined' && navigator.clipboard?.writeText && typeof window !== 'undefined') {
      await navigator.clipboard.writeText(window.location.href);
    }
    copied.value = true;
    if (copyTimer) clearTimeout(copyTimer);
    copyTimer = setTimeout(() => {
      copied.value = false;
    }, 1800);
  } catch {
    // Clipboard unavailable
  }
}

onUnmounted(() => {
  if (copyTimer) clearTimeout(copyTimer);
});
</script>
