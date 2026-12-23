<template>
  <div class="min-w-0 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] shadow-sm overflow-hidden">
    <!-- Facebook-Style Cover + Bottom-Left Circular Avatar Preview -->
    <ProfileMediaBanner
      :form="form"
      :is-email-verified="isEmailVerified"
      @avatar-selected="$emit('avatar-selected', $event)"
      @cover-selected="$emit('cover-selected', $event)"
    />

    <!-- Section Header -->
    <div class="flex items-center gap-3 border-b border-[var(--color-border-subtle)] px-4 sm:px-6 py-3.5 sm:py-4">
      <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[var(--color-accent)]/12 border border-[var(--color-accent)]/25">
        <UserIcon class="h-4.5 w-4.5 text-[var(--color-accent)]" aria-hidden="true" />
      </div>
      <div class="min-w-0">
        <h3 class="font-display text-base sm:text-lg font-semibold text-[var(--color-text-primary)] truncate">
          Personal &amp; Professional Info
        </h3>
        <p
          class="text-[11px] font-medium text-[var(--color-text-muted)] truncate"
          style="text-align: left; hyphens: none;"
        >
          Your public presentation
        </p>
      </div>
    </div>

    <div class="p-4 sm:p-6 space-y-4 sm:space-y-5">
      <!-- Identity Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
        <div class="min-w-0">
          <label class="block text-[10px] uppercase tracking-wider text-[var(--color-text-muted)] font-bold mb-1.5">
            Full Name <span class="text-[var(--color-accent)]">*</span>
          </label>
          <input
            v-model="form.name"
            class="w-full min-w-0 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-input)] px-3.5 py-2.5 text-sm text-[var(--color-text-primary)] placeholder:text-[var(--color-text-muted)] outline-none focus:border-[var(--color-accent)] transition-colors"
            placeholder="e.g. Obo Shadow"
            required
            data-test="input-name"
          />
        </div>

        <div class="min-w-0">
          <div class="flex flex-wrap items-center justify-between gap-1.5 mb-1.5">
            <label class="block text-[10px] uppercase tracking-wider text-[var(--color-text-muted)] font-bold">
              Email Address <span class="text-[var(--color-accent)]">*</span>
            </label>
            <span
              v-if="isEmailVerified"
              class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-full border border-emerald-500/25 shrink-0"
            >
              <CheckCircleIcon class="w-3 h-3 shrink-0" aria-hidden="true" />
              <span>Verified</span>
            </span>
            <router-link
              v-else
              to="/barber/verify-email"
              class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-700 dark:text-amber-400 bg-amber-500/10 px-2 py-0.5 rounded-full border border-amber-500/25 hover:bg-amber-500/20 transition-colors shrink-0"
            >
              <ClockIcon class="w-3 h-3 shrink-0" aria-hidden="true" />
              <span>Unverified</span>
            </router-link>
          </div>
          <input
            v-model="form.email"
            type="email"
            class="w-full min-w-0 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-input)] px-3.5 py-2.5 text-sm text-[var(--color-text-primary)] placeholder:text-[var(--color-text-muted)] outline-none focus:border-[var(--color-accent)] transition-colors"
            placeholder="barber@candycutz.com"
            required
            data-test="input-email"
          />
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
        <div class="min-w-0">
          <label class="block text-[10px] uppercase tracking-wider text-[var(--color-text-muted)] font-bold mb-1.5">
            Phone Number
          </label>
          <input
            v-model="form.phone"
            class="w-full min-w-0 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-input)] px-3.5 py-2.5 text-sm text-[var(--color-text-primary)] placeholder:text-[var(--color-text-muted)] outline-none focus:border-[var(--color-accent)] transition-colors"
            placeholder="+234 800 123 4567"
          />
        </div>

        <div class="min-w-0">
          <label class="block text-[10px] uppercase tracking-wider text-[var(--color-text-muted)] font-bold mb-1.5">
            Instagram Handle
          </label>
          <div class="relative">
            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs font-semibold text-[var(--color-text-muted)]">@</span>
            <input
              v-model="form.instagram_url"
              class="w-full min-w-0 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-input)] pl-7 pr-3.5 py-2.5 text-sm text-[var(--color-text-primary)] placeholder:text-[var(--color-text-muted)] outline-none focus:border-[var(--color-accent)] transition-colors"
              placeholder="obo_cuts"
            />
          </div>
        </div>
      </div>

      <div class="min-w-0">
        <label class="block text-[10px] uppercase tracking-wider text-[var(--color-text-muted)] font-bold mb-1.5">
          Barber Bio &amp; Philosophy
        </label>
        <textarea
          v-model="form.bio"
          rows="4"
          class="w-full min-w-0 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-input)] px-3.5 py-2.5 text-sm text-[var(--color-text-primary)] placeholder:text-[var(--color-text-muted)] outline-none focus:border-[var(--color-accent)] transition-colors leading-relaxed resize-none"
          placeholder="Brief intro for your clientele..."
        ></textarea>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { getActivePinia } from 'pinia';
import { UserIcon, CheckCircleIcon, ClockIcon } from '@heroicons/vue/24/outline';
import { useAuthStore } from '@/modules/auth/store/auth.store';
import ProfileMediaBanner from './ProfileMediaBanner.vue';

const props = defineProps({
  form: {
    type: Object,
    required: true,
  },
  isVerified: {
    type: Boolean,
    default: null,
  },
});

defineEmits(['avatar-selected', 'cover-selected']);

const authStore = getActivePinia() ? useAuthStore() : null;
const isEmailVerified = computed(() => {
  if (props.isVerified !== null) {
    return props.isVerified;
  }
  return !!authStore?.user?.is_email_verified || !!authStore?.user?.email_verified_at;
});
</script>
