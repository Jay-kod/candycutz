<template>
  <div class="min-w-0 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] shadow-sm overflow-hidden">
    <div class="flex items-center gap-3 border-b border-[var(--color-border-subtle)] px-4 sm:px-6 py-3.5 sm:py-4">
      <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[var(--color-accent)]/12 border border-[var(--color-accent)]/25">
        <UserIcon class="h-4.5 w-4.5 text-[var(--color-accent)]" aria-hidden="true" />
      </div>
      <div class="min-w-0">
        <h2 class="font-display text-base sm:text-lg font-semibold text-[var(--color-text-primary)] truncate">
          Personal &amp; Professional Info
        </h2>
        <p
          class="text-[11px] font-medium text-[var(--color-text-muted)] truncate"
          style="text-align: left; hyphens: none;"
        >
          Your public presentation
        </p>
      </div>
    </div>

    <div class="p-4 sm:p-6 space-y-5">
      <!-- Profile Picture (Avatar) -->
      <div class="flex items-center gap-3.5 sm:gap-5 pb-5 border-b border-[var(--color-border-subtle)]">
        <div class="relative group cursor-pointer shrink-0" @click="$refs.fileInput.click()">
          <div class="h-20 w-20 sm:h-24 sm:w-24 rounded-2xl border-2 border-[var(--color-accent)]/35 bg-[var(--color-bg-tertiary)] overflow-hidden flex items-center justify-center group-hover:border-[var(--color-accent)] transition-colors">
            <img v-if="form.profile_image" :src="form.profile_image" @error="form.profile_image = null" class="h-full w-full object-cover" alt="Barber Portrait" />
            <UserIcon v-else class="h-9 w-9 text-[var(--color-text-muted)]" />
            <div class="absolute inset-0 bg-black/55 opacity-0 group-hover:opacity-100 flex items-center justify-center transition-opacity rounded-2xl">
              <CameraIcon class="h-5 w-5 text-white" />
            </div>
          </div>
          <input
            ref="fileInput"
            type="file"
            class="hidden"
            accept="image/*"
            data-test="input-avatar-file"
            @change="handleFileChange"
          />
        </div>

        <div class="flex-1 min-w-0">
          <h3 class="text-sm font-bold text-[var(--color-text-primary)]">Barber Headshot</h3>
          <p
            class="text-xs text-[var(--color-text-secondary)] mt-0.5 leading-snug"
            style="text-align: left; hyphens: none;"
          >
            PNG, JPG or WebP up to 5MB.
          </p>
          <div class="mt-2.5 flex flex-wrap items-center gap-2">
            <button
              type="button"
              @click="$refs.fileInput.click()"
              class="inline-flex min-h-[36px] items-center justify-center rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] px-3 py-1.5 text-xs font-semibold text-[var(--color-text-primary)] hover:border-[var(--color-accent)]/50 transition-colors cursor-pointer"
              data-test="btn-change-avatar"
            >
              Change Photo
            </button>
            <button
              v-if="form.profile_image"
              type="button"
              @click="openPreview(form.profile_image, 'Barber Headshot')"
              class="inline-flex min-h-[36px] items-center justify-center gap-1.5 rounded-xl border border-[var(--color-accent)]/30 bg-[var(--color-accent)]/12 px-3 py-1.5 text-xs font-bold text-[var(--color-accent)] hover:bg-[var(--color-accent)]/20 transition-colors cursor-pointer"
              data-test="btn-view-avatar-preview"
            >
              <EyeIcon class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
              <span>View Photo</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Cover Picture -->
      <div class="pb-5 border-b border-[var(--color-border-subtle)] space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
          <div class="min-w-0">
            <h3 class="text-sm font-bold text-[var(--color-text-primary)]">Cover Picture</h3>
            <p
              class="text-xs text-[var(--color-text-secondary)] mt-0.5 leading-snug"
              style="text-align: left; hyphens: none;"
            >
              Banner image atop your public profile. PNG, JPG or WebP up to 5MB.
            </p>
          </div>
          <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button
              type="button"
              @click="$refs.coverInput.click()"
              class="inline-flex min-h-[36px] items-center justify-center rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] px-3 py-1.5 text-xs font-semibold text-[var(--color-text-primary)] hover:border-[var(--color-accent)]/50 transition-colors cursor-pointer"
              data-test="btn-change-cover"
            >
              {{ form.cover_image ? 'Change Cover' : 'Upload Cover' }}
            </button>
            <button
              v-if="form.cover_image"
              type="button"
              @click="openPreview(form.cover_image, 'Barber Profile Cover Banner')"
              class="inline-flex min-h-[36px] items-center justify-center gap-1.5 rounded-xl border border-[var(--color-accent)]/30 bg-[var(--color-accent)]/12 px-3 py-1.5 text-xs font-bold text-[var(--color-accent)] hover:bg-[var(--color-accent)]/20 transition-colors cursor-pointer"
              data-test="btn-view-cover-preview"
            >
              <EyeIcon class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
              <span>View Cover</span>
            </button>
          </div>
        </div>

        <!-- Banner Preview Container -->
        <div
          class="relative w-full h-32 sm:h-40 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] overflow-hidden group cursor-pointer flex items-center justify-center transition-colors hover:border-[var(--color-accent)]/45"
          @click="$refs.coverInput.click()"
          data-test="cover-preview-card"
        >
          <img
            v-if="form.cover_image"
            :src="form.cover_image"
            @error="form.cover_image = null"
            alt="Profile Cover Banner"
            class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
            data-test="cover-image-preview"
          />
          <div v-else class="flex flex-col items-center justify-center gap-1.5 px-4 text-center text-[var(--color-text-muted)]">
            <div class="h-9 w-9 rounded-xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)] flex items-center justify-center">
              <PhotoIcon class="h-4.5 w-4.5" aria-hidden="true" />
            </div>
            <p class="text-xs font-medium text-center">Tap to select a cover banner</p>
          </div>

          <div class="absolute inset-0 bg-black/55 opacity-0 group-hover:opacity-100 flex items-center justify-center gap-2 transition-opacity">
            <CameraIcon class="h-5 w-5 text-white" />
            <span class="text-xs font-semibold text-white">Change Cover Banner</span>
          </div>
        </div>

        <input
          ref="coverInput"
          type="file"
          class="hidden"
          accept="image/*"
          data-test="input-cover-file"
          @change="handleCoverChange"
        />
      </div>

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

    <!-- Image Preview Modal -->
    <div
      v-if="previewModal.open"
      class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-4"
      @click.self="closePreview"
      @keydown.esc="closePreview"
      tabindex="0"
      data-test="dashboard-image-preview-modal"
    >
      <div class="relative max-w-3xl w-full flex flex-col items-center">
        <button
          type="button"
          @click="closePreview"
          class="absolute -top-12 right-0 rounded-full bg-white/10 p-2 text-white hover:bg-white/20 transition-colors cursor-pointer"
          data-test="btn-close-preview"
          title="Close Preview"
        >
          <XMarkIcon class="h-6 w-6" />
        </button>

        <img
          :src="previewModal.url"
          :alt="previewModal.title"
          class="max-h-[75vh] w-auto max-w-full rounded-2xl object-contain shadow-2xl border border-white/10"
        />

        <div class="mt-3 text-center">
          <p class="text-sm font-bold text-white text-center">{{ previewModal.title }}</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { getActivePinia } from 'pinia';
import { UserIcon, CameraIcon, PhotoIcon, EyeIcon, XMarkIcon, CheckCircleIcon, ClockIcon } from '@heroicons/vue/24/outline';
import { useAuthStore } from '@/modules/auth/store/auth.store';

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

const emit = defineEmits(['avatar-selected', 'cover-selected']);

const authStore = getActivePinia() ? useAuthStore() : null;
const isEmailVerified = computed(() => {
  if (props.isVerified !== null) {
    return props.isVerified;
  }
  return !!authStore?.user?.is_email_verified || !!authStore?.user?.email_verified_at;
});

const fileInput = ref(null);
const coverInput = ref(null);

const previewModal = ref({
  open: false,
  url: '',
  title: '',
});

function handleFileChange(event) {
  const file = event.target.files[0];
  if (file) {
    emit('avatar-selected', file);
  }
}

function handleCoverChange(event) {
  const file = event.target.files[0];
  if (file) {
    emit('cover-selected', file);
  }
}

function openPreview(url, title) {
  if (!url) return;
  previewModal.value = {
    open: true,
    url,
    title,
  };
}

function closePreview() {
  previewModal.value.open = false;
}
</script>
