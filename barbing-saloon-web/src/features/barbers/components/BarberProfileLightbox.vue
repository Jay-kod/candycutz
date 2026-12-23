<template>
  <div
    v-if="open"
    class="fixed inset-0 z-[100] flex items-center justify-center bg-black/95 backdrop-blur-md p-4"
    @click.self="$emit('close')"
    @keydown.esc="$emit('close')"
    tabindex="0"
    ref="lightboxEl"
    data-test="lightbox-modal"
  >
    <button
      type="button"
      @click="$emit('close')"
      class="absolute top-4 right-4 sm:top-6 sm:right-6 z-10 min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-full bg-white/10 p-2 text-white hover:bg-white/20 transition-colors cursor-pointer"
      data-test="lightbox-close"
      title="Close Preview"
      aria-label="Close Preview"
    >
      <XMarkIcon class="w-6 h-6" />
    </button>

    <!-- Single Image Mode -->
    <template v-if="mode === 'single'">
      <div class="relative max-h-[85vh] max-w-4xl w-full flex flex-col items-center justify-center p-2">
        <img
          :src="singleImage.url"
          :alt="singleImage.title"
          class="max-h-[72vh] w-auto max-w-full rounded-2xl object-contain shadow-2xl border border-white/10"
          data-test="lightbox-single-img"
        />
        <div class="mt-4 text-center text-white">
          <p class="text-xs uppercase tracking-wider text-[var(--color-accent)] font-bold text-center">
            {{ singleImage.subtitle }}
          </p>
          <h2 class="mt-1 font-display text-lg sm:text-xl font-bold">{{ singleImage.title }}</h2>
        </div>
      </div>
    </template>

    <!-- Gallery Mode -->
    <template v-else-if="gallery && gallery.length">
      <button
        type="button"
        @click.stop="$emit('prev')"
        class="absolute left-3 sm:left-6 z-10 min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-full bg-white/10 p-2.5 text-white hover:bg-white/20 transition-colors disabled:opacity-30 cursor-pointer"
        :disabled="currentIdx === 0"
        aria-label="Previous Image"
      >
        <ChevronLeftIcon class="w-6 h-6" />
      </button>

      <div class="relative max-h-[85vh] max-w-3xl w-full flex flex-col items-center justify-center px-10 sm:px-14">
        <img
          v-if="gallery[currentIdx]?.image_path || gallery[currentIdx]?.image_url"
          :src="getFullImageUrl(gallery[currentIdx]?.image_path || gallery[currentIdx]?.image_url)"
          :alt="gallery[currentIdx]?.title"
          class="max-h-[70vh] w-auto max-w-full rounded-2xl object-contain shadow-2xl border border-white/10"
        />
        <div class="mt-4 text-center text-white">
          <p class="text-xs uppercase tracking-wider text-[var(--color-accent)] font-bold text-center">
            {{ gallery[currentIdx]?.category }}
          </p>
          <h2 class="mt-1 font-display text-lg sm:text-xl font-bold">{{ gallery[currentIdx]?.title }}</h2>
          <p
            v-if="gallery[currentIdx]?.description"
            class="mt-1 text-xs text-white/70 max-w-xl mx-auto text-center"
            style="text-align: center; hyphens: none;"
          >
            {{ gallery[currentIdx]?.description }}
          </p>
        </div>
      </div>

      <button
        type="button"
        @click.stop="$emit('next')"
        class="absolute right-3 sm:right-6 z-10 min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-full bg-white/10 p-2.5 text-white hover:bg-white/20 transition-colors disabled:opacity-30 cursor-pointer"
        :disabled="currentIdx === gallery.length - 1"
        aria-label="Next Image"
      >
        <ChevronRightIcon class="w-6 h-6" />
      </button>
    </template>
  </div>
</template>

<script setup>
import { nextTick, ref, watch } from 'vue';
import { getStorageUrl } from '@/core/utils/url';
import { ChevronLeftIcon, ChevronRightIcon, XMarkIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
  open: { type: Boolean, default: false },
  mode: { type: String, default: 'gallery' },
  singleImage: { type: Object, default: () => ({ url: '', title: '', subtitle: '' }) },
  gallery: { type: Array, default: () => [] },
  currentIdx: { type: Number, default: 0 },
});

defineEmits(['close', 'prev', 'next']);

const lightboxEl = ref(null);

watch(
  () => props.open,
  (isOpen) => {
    if (isOpen) {
      nextTick(() => {
        lightboxEl.value?.focus();
      });
    }
  },
);

function getFullImageUrl(path) {
  return getStorageUrl(path);
}
</script>
