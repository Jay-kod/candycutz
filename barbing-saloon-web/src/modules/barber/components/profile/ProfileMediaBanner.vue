<template>
  <div class="w-full min-w-0">
    <!-- Tall Edge-to-Edge Hero Cover Banner (Tap to preview or upload) -->
    <div
      class="relative w-full h-64 sm:h-72 overflow-hidden bg-[#141820] group cursor-pointer"
      @click="handleCoverSurfaceClick"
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
        class="h-full w-full flex flex-col items-center justify-start pt-10 sm:pt-12 gap-1.5 px-4 text-center text-white/80"
        style="background-image: linear-gradient(135deg, #161b24 0%, #241f18 58%, #6b3808 100%);"
      >
        <div class="h-9 w-9 rounded-xl bg-white/10 border border-white/15 flex items-center justify-center shadow-sm">
          <PhotoIcon class="h-4.5 w-4.5 text-amber-300" aria-hidden="true" />
        </div>
        <p class="text-xs font-medium text-center text-white/85" style="text-align: center; hyphens: none;">
          Tap to add a cover picture
        </p>
      </div>

      <!-- Subtle bottom backdrop-blur layer (gradual mask, no .pointer-events-none) -->
      <div
        class="absolute inset-x-0 bottom-0 h-[56%] z-[5]"
        style="backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px); mask-image: linear-gradient(to top, black 0%, black 46%, transparent 100%); -webkit-mask-image: linear-gradient(to top, black 0%, black 46%, transparent 100%);"
        aria-hidden="true"
      ></div>

      <!-- Dark bottom gradient scrim -->
      <div
        class="absolute inset-x-0 bottom-0 h-[65%] z-[6]"
        style="background: linear-gradient(to top, rgba(7, 9, 13, 0.90) 0%, rgba(7, 9, 13, 0.56) 52%, rgba(7, 9, 13, 0) 100%);"
        aria-hidden="true"
      ></div>

      <!-- Single Cover Edit Control (Top-Right) -->
      <button
        type="button"
        @click.stop="triggerCoverInput"
        class="absolute top-3 right-3 z-20 inline-flex min-h-[34px] items-center justify-center gap-1.5 rounded-full border border-white/20 bg-black/60 px-3 py-1.5 text-[11px] font-semibold text-white backdrop-blur-md hover:bg-black/80 transition-colors cursor-pointer whitespace-nowrap"
        data-test="btn-change-cover"
      >
        <CameraIcon class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
        <span>{{ form.cover_image && !coverFailed ? 'Edit Cover' : 'Add Cover' }}</span>
      </button>

      <!-- Bottom Overlay Row ON the Cover Image: Identity + Joined Date (Left) & Circular Avatar (Right) -->
      <div class="absolute inset-x-0 bottom-0 z-20 flex items-end justify-between gap-3 px-4 pb-4 sm:px-6 sm:pb-5">
        <!-- Bottom-Left: Barber Identity & Joined Date -->
        <div class="min-w-0 flex-1 space-y-0.5" @click.stop>
          <div class="flex items-center gap-1.5 min-w-0">
            <h2 class="font-display text-lg sm:text-2xl font-bold text-white truncate drop-shadow-xs leading-tight">
              {{ form.name || 'Your Display Name' }}
            </h2>
            <CheckBadgeIcon
              v-if="isEmailVerified"
              class="h-4.5 w-4.5 sm:h-5 sm:w-5 shrink-0 text-[var(--color-accent)]"
              title="Verified Account"
              aria-hidden="true"
            />
          </div>

          <p
            class="text-xs sm:text-sm text-white/85 truncate"
            style="text-align: left; hyphens: none;"
          >
            <span v-if="displayHandle" class="font-medium text-white/75">{{ displayHandle }} · </span>
            <span>Master Barber</span>
          </p>

          <div
            v-if="formattedJoinedDate"
            data-test="barber-joined-date"
            class="pt-1 inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-black/35 px-2.5 py-0.5 text-[11px] sm:text-xs font-medium text-white/85 backdrop-blur-sm"
          >
            <CalendarIcon class="w-3.5 h-3.5 text-amber-300 shrink-0" aria-hidden="true" />
            <span>Joined {{ formattedJoinedDate }}</span>
          </div>
        </div>

        <!-- Bottom-Right: Circular Profile Picture ON the Cover Image -->
        <div class="relative shrink-0" @click.stop>
          <div
            class="h-20 w-20 sm:h-24 sm:w-24 rounded-full ring-3 ring-white/90 dark:ring-[var(--color-bg-secondary)] bg-[var(--color-bg-tertiary)] shadow-xl overflow-hidden flex items-center justify-center cursor-pointer group/avatar"
            @click.stop="handleAvatarSurfaceClick"
            data-test="avatar-preview-trigger"
          >
            <img
              v-if="form.profile_image && !avatarFailed"
              :src="form.profile_image"
              @error="avatarFailed = true"
              class="h-full w-full object-cover transition-transform duration-300 group-hover/avatar:scale-105"
              alt="Barber Portrait"
              data-test="avatar-image-preview"
            />
            <UserIcon v-else class="h-9 w-9 sm:h-10 sm:w-10 text-[var(--color-text-muted)]" aria-hidden="true" />
          </div>

          <button
            type="button"
            @click.stop="triggerAvatarInput"
            class="absolute -bottom-0.5 -right-0.5 h-8 w-8 rounded-full bg-[var(--color-accent)] text-white ring-2 ring-black/60 shadow-md flex items-center justify-center hover:brightness-110 transition-all cursor-pointer"
            aria-label="Change Profile Photo"
            data-test="btn-avatar-camera"
          >
            <CameraIcon class="h-4 w-4" aria-hidden="true" />
          </button>
        </div>
      </div>
    </div>

    <!-- Subtle Compact Hint Strip Below Cover -->
    <div class="px-4 sm:px-6 py-2.5 border-b border-[var(--color-border-subtle)] bg-[var(--color-bg-tertiary)]/35 min-w-0">
      <p
        class="text-[11px] sm:text-xs text-[var(--color-text-muted)] leading-snug"
        style="text-align: left; hyphens: none;"
      >
        Tap any photo to preview · Tap camera to update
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

    <!-- Image Preview Lightbox Modal -->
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

        <div class="mt-3.5 flex flex-wrap items-center justify-center gap-3">
          <p class="text-sm font-bold text-white text-center" style="text-align: center; hyphens: none;">
            {{ previewModal.title }}
          </p>
          <button
            type="button"
            @click="triggerModalMediaChange"
            class="inline-flex min-h-[36px] items-center gap-1.5 rounded-full bg-[var(--color-accent)] px-4 py-1.5 text-xs font-bold text-white hover:brightness-110 transition-all cursor-pointer"
            data-test="btn-modal-change-media"
          >
            <CameraIcon class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
            <span>{{ previewModal.kind === 'cover' ? 'Change Cover' : 'Change Photo' }}</span>
          </button>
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
  CalendarIcon,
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

const formattedJoinedDate = computed(() => {
  const raw = props.form?.created_at;
  if (!raw) return '';
  const d = new Date(raw);
  if (Number.isNaN(d.getTime())) return '';
  return d.toLocaleDateString('en-US', {
    month: 'short',
    day: 'numeric',
    year: 'numeric',
  });
});

const previewModal = ref({
  open: false,
  url: '',
  title: '',
  kind: 'avatar',
});

function triggerAvatarInput() {
  fileInput.value?.click();
}

function triggerCoverInput() {
  coverInput.value?.click();
}

function handleAvatarSurfaceClick() {
  if (props.form?.profile_image && !avatarFailed.value) {
    openPreview(props.form.profile_image, 'Profile Photo', 'avatar');
  } else {
    triggerAvatarInput();
  }
}

function handleCoverSurfaceClick() {
  if (props.form?.cover_image && !coverFailed.value) {
    openPreview(props.form.cover_image, 'Cover Photo', 'cover');
  } else {
    triggerCoverInput();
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

function openPreview(url, title, kind = 'avatar') {
  if (!url) return;
  previewModal.value = {
    open: true,
    url,
    title,
    kind,
  };
}

function triggerModalMediaChange() {
  const kind = previewModal.value.kind;
  closePreview();
  if (kind === 'cover') {
    triggerCoverInput();
  } else {
    triggerAvatarInput();
  }
}

function closePreview() {
  previewModal.value.open = false;
}
</script>
