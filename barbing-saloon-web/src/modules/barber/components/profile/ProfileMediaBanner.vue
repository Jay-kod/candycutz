<template>
  <div class="w-full min-w-0">
    <!-- Inset Cover Picture Banner -->
    <div class="px-2.5 pt-2.5 sm:px-3.5 sm:pt-3.5">
      <div
        class="relative w-full h-36 xs:h-40 sm:h-48 rounded-xl sm:rounded-2xl overflow-hidden border border-[var(--color-border-subtle)] bg-[var(--color-bg-tertiary)] group cursor-pointer"
        @click="triggerCoverInput"
        data-test="cover-preview-card"
      >
        <img
          v-if="form.cover_image && !coverFailed"
          :src="form.cover_image"
          @error="coverFailed = true"
          alt="Profile Cover Banner"
          class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.02]"
          data-test="cover-image-preview"
        />
        <div
          v-else
          class="h-full w-full flex flex-col items-center justify-center gap-1.5 px-4 text-center text-[var(--color-text-muted)]"
          style="background-image: linear-gradient(135deg, var(--color-bg-tertiary) 0%, var(--color-bg-secondary) 55%, rgba(230, 118, 0, 0.12) 100%);"
        >
          <div class="h-9 w-9 rounded-xl bg-[var(--color-bg-secondary)]/90 border border-[var(--color-border)] flex items-center justify-center shadow-sm">
            <PhotoIcon class="h-4.5 w-4.5 text-[var(--color-accent)]" aria-hidden="true" />
          </div>
          <p class="text-xs font-medium text-center" style="text-align: center; hyphens: none;">
            Tap to add a cover picture
          </p>
        </div>

        <!-- Subtle vignette for cover button readability -->
        <div
          v-if="form.cover_image && !coverFailed"
          class="absolute inset-0 bg-gradient-to-t from-black/35 via-transparent to-black/15 pointer-events-none"
        ></div>

        <!-- Top-Right Cover Action Pills -->
        <div class="absolute top-2.5 right-2.5 z-10 flex items-center gap-1.5" @click.stop>
          <button
            type="button"
            @click="triggerCoverInput"
            class="inline-flex min-h-[34px] items-center justify-center gap-1.5 rounded-full border border-white/15 bg-black/65 px-2.5 sm:px-3 py-1.5 text-[11px] sm:text-xs font-semibold text-white backdrop-blur-md hover:bg-black/80 transition-colors cursor-pointer whitespace-nowrap"
            data-test="btn-change-cover"
          >
            <CameraIcon class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
            <span>{{ form.cover_image && !coverFailed ? 'Change Cover' : 'Add Cover' }}</span>
          </button>

          <button
            v-if="form.cover_image && !coverFailed"
            type="button"
            @click="openPreview(form.cover_image, 'Barber Profile Cover Banner')"
            class="inline-flex min-h-[34px] items-center justify-center gap-1.5 rounded-full border border-white/15 bg-black/65 px-2.5 py-1.5 text-[11px] sm:text-xs font-semibold text-white backdrop-blur-md hover:bg-black/80 transition-colors cursor-pointer whitespace-nowrap"
            data-test="btn-view-cover-preview"
            aria-label="View Cover"
          >
            <EyeIcon class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
            <span class="hidden xs:inline">View</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Overlapping Bottom-Left Circular Avatar & Right Action Buttons -->
    <div class="relative z-10 flex items-start justify-between gap-2 px-4 sm:px-6 -mt-12 sm:-mt-14">
      <div class="relative shrink-0">
        <div
          class="h-24 w-24 sm:h-28 sm:w-28 rounded-full border-4 border-[var(--color-bg-secondary)] bg-[var(--color-bg-tertiary)] shadow-md overflow-hidden flex items-center justify-center cursor-pointer group"
          @click="handleAvatarSurfaceClick"
          data-test="avatar-preview-trigger"
        >
          <img
            v-if="form.profile_image && !avatarFailed"
            :src="form.profile_image"
            @error="avatarFailed = true"
            class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
            alt="Barber Portrait"
            data-test="avatar-image-preview"
          />
          <UserIcon v-else class="h-10 w-10 text-[var(--color-text-muted)]" aria-hidden="true" />
        </div>

        <button
          type="button"
          @click.stop="triggerAvatarInput"
          class="absolute bottom-0.5 right-0.5 h-8 w-8 rounded-full bg-[var(--color-accent)] text-white border-2 border-[var(--color-bg-secondary)] shadow-sm flex items-center justify-center hover:brightness-110 transition-all cursor-pointer"
          aria-label="Change Profile Photo"
          data-test="btn-avatar-camera"
        >
          <CameraIcon class="h-4 w-4" aria-hidden="true" />
        </button>
      </div>

      <div class="flex flex-wrap items-center justify-end gap-1.5 sm:gap-2 pt-[56px] sm:pt-[64px] min-w-0">
        <button
          type="button"
          @click="triggerAvatarInput"
          class="inline-flex min-h-[36px] items-center justify-center rounded-full border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] px-2.5 sm:px-3 py-1.5 text-[11px] sm:text-xs font-semibold text-[var(--color-text-primary)] hover:border-[var(--color-accent)]/50 transition-colors cursor-pointer whitespace-nowrap"
          data-test="btn-change-avatar"
        >
          Change Photo
        </button>
        <button
          v-if="form.profile_image && !avatarFailed"
          type="button"
          @click="openPreview(form.profile_image, 'Barber Headshot')"
          class="inline-flex min-h-[36px] items-center justify-center gap-1 rounded-full border border-[var(--color-accent)]/30 bg-[var(--color-accent)]/12 px-2.5 sm:px-3 py-1.5 text-[11px] sm:text-xs font-bold text-[var(--color-accent)] hover:bg-[var(--color-accent)]/20 transition-colors cursor-pointer whitespace-nowrap"
          data-test="btn-view-avatar-preview"
        >
          <EyeIcon class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
          <span>View Photo</span>
        </button>
      </div>
    </div>

    <!-- Live Identity Preview Strip -->
    <div class="px-4 sm:px-6 pt-3 pb-4 border-b border-[var(--color-border-subtle)] min-w-0">
      <div class="flex items-center gap-1.5 min-w-0">
        <h2 class="font-display text-lg sm:text-xl font-bold text-[var(--color-text-primary)] truncate">
          {{ form.name || 'Your Display Name' }}
        </h2>
        <CheckBadgeIcon
          v-if="isEmailVerified"
          class="h-4.5 w-4.5 shrink-0 text-[var(--color-accent)]"
          title="Verified Account"
          aria-hidden="true"
        />
      </div>
      <p
        class="text-xs text-[var(--color-text-secondary)] mt-0.5 truncate"
        style="text-align: left; hyphens: none;"
      >
        <span v-if="displayHandle" class="font-medium text-[var(--color-text-muted)]">{{ displayHandle }} · </span>
        <span>Master Barber</span>
      </p>
      <p
        class="text-[11px] sm:text-xs text-[var(--color-text-muted)] mt-1 leading-snug"
        style="text-align: left; hyphens: none;"
      >
        Live preview of your cover &amp; portrait. PNG, JPG or WebP up to 5MB.
      </p>
    </div>

    <!-- Hidden File Inputs -->
    <input
      ref="fileInput"
      type="file"
      class="hidden"
      accept="image/*"
      data-test="input-avatar-file"
      @change="handleFileChange"
    />
    <input
      ref="coverInput"
      type="file"
      class="hidden"
      accept="image/*"
      data-test="input-cover-file"
      @change="handleCoverChange"
    />

    <!-- Image Preview Modal (inline, no Teleport for clean test & stacking isolation) -->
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
import { ref, computed, watch } from 'vue';
import {
  UserIcon,
  CameraIcon,
  PhotoIcon,
  EyeIcon,
  XMarkIcon,
} from '@heroicons/vue/24/outline';
import { CheckBadgeIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
  form: {
    type: Object,
    required: true,
  },
  isEmailVerified: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(['avatar-selected', 'cover-selected']);

const fileInput = ref(null);
const coverInput = ref(null);
const avatarFailed = ref(false);
const coverFailed = ref(false);

watch(
  () => props.form?.profile_image,
  () => {
    avatarFailed.value = false;
  },
);

watch(
  () => props.form?.cover_image,
  () => {
    coverFailed.value = false;
  },
);

const displayHandle = computed(() => {
  const uname = props.form?.username?.trim();
  if (uname) return `@${uname.replace(/^@/, '')}`;
  const ig = props.form?.instagram_url?.trim();
  if (ig) return `@${ig.replace(/^@/, '')}`;
  return '';
});

const previewModal = ref({
  open: false,
  url: '',
  title: '',
});

function triggerAvatarInput() {
  fileInput.value?.click();
}

function triggerCoverInput() {
  coverInput.value?.click();
}

function handleAvatarSurfaceClick() {
  if (props.form?.profile_image && !avatarFailed.value) {
    openPreview(props.form.profile_image, 'Barber Headshot');
  } else {
    triggerAvatarInput();
  }
}

function handleFileChange(event) {
  const file = event.target.files?.[0];
  if (file) {
    emit('avatar-selected', file);
  }
  event.target.value = '';
}

function handleCoverChange(event) {
  const file = event.target.files?.[0];
  if (file) {
    emit('cover-selected', file);
  }
  event.target.value = '';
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
