<template>
  <div class="relative overflow-hidden rounded-2xl border border-theme-border bg-theme-bg py-3 shadow-inner">
    <!-- Mask edges -->
    <div class="pointer-events-none absolute left-0 top-0 bottom-0 z-10 w-10 bg-gradient-to-r from-theme-bg to-transparent"></div>
    <div class="pointer-events-none absolute right-0 top-0 bottom-0 z-10 w-10 bg-gradient-to-l from-theme-bg to-transparent"></div>

    <div class="preview-marquee-wrapper flex select-none overflow-hidden group">
      <div
        v-for="loop in 2"
        :key="loop"
        class="preview-track flex shrink-0 items-stretch"
        :class="direction === 'right' ? 'preview-track-right' : 'preview-track-left'"
        :style="{ animationDuration: `${speed}s` }"
        :aria-hidden="loop === 2 ? 'true' : undefined"
      >
        <div
          v-for="(card, i) in cards"
          :key="`preview-${loop}-${card.id ?? i}`"
          class="w-[260px] sm:w-[300px] shrink-0 border-r border-theme-border p-3.5 flex flex-col justify-between bg-theme-bg"
        >
          <div class="flex items-center justify-between gap-2">
            <span class="text-theme-text-muted/60 font-serif text-sm" aria-hidden="true">”</span>
            <span
              class="inline-flex items-center gap-0.5 rounded-full border border-theme-border bg-theme-surface-subtle px-2 py-0.5 text-[11px] leading-none"
              :aria-label="getRatingLabel(card.rating)"
            >
              <span
                v-for="star in 5"
                :key="star"
                :class="star <= getRating(card.rating) ? 'text-amber-500 dark:text-amber-400' : 'text-theme-text-muted/35'"
                aria-hidden="true"
              >
                {{ star <= getRating(card.rating) ? '★' : '☆' }}
              </span>
            </span>
          </div>
          <p class="text-xs text-theme-text line-clamp-2 my-2 leading-relaxed">
            "{{ card.text }}"
          </p>
          <div class="flex items-center gap-2 pt-1.5 border-t border-theme-border/50">
            <img
              v-if="card.avatar && !failedAvatars.has(card.id ?? i)"
              :src="getStorageUrl(card.avatar)"
              :alt="`${card.author} avatar`"
              class="size-6 rounded-full object-cover border border-theme-border shrink-0"
              loading="lazy"
              @error="markAvatarFailed(card.id ?? i)"
            />
            <div
              v-else
              class="size-6 rounded-full bg-admin/20 border border-admin/30 flex items-center justify-center text-[10px] font-bold text-admin-dark dark:text-admin-light shrink-0"
              aria-hidden="true"
            >
              {{ getInitials(card.author) }}
            </div>
            <div class="min-w-0">
              <p class="text-xs font-semibold text-theme-text truncate">{{ card.author }}</p>
              <p class="text-[10px] text-theme-text-muted truncate">{{ card.role }}</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { getStorageUrl } from '@/core/utils/url';

defineProps({
  cards: {
    type: Array,
    required: true,
  },
  speed: {
    type: Number,
    default: 45,
  },
  direction: {
    type: String,
    default: 'left',
    validator: (v) => ['left', 'right'].includes(v),
  },
});

const failedAvatars = ref(new Set());

const markAvatarFailed = (key) => {
  failedAvatars.value = new Set([...failedAvatars.value, key]);
};

const getInitials = (name) => {
  const words = (name || 'Client').trim().split(/\s+/).filter(Boolean);
  return words.slice(0, 2).map((w) => w[0].toUpperCase()).join('');
};

const getRating = (rating) => {
  const value = Number(rating);
  return Number.isInteger(value) && value >= 1 && value <= 5 ? value : 5;
};

const getRatingLabel = (rating) => `${getRating(rating)} out of 5 stars`;
</script>

<style scoped>
.preview-marquee-wrapper {
  mask-image: linear-gradient(to right, transparent, black 24px, black calc(100% - 24px), transparent);
  -webkit-mask-image: linear-gradient(to right, transparent, black 24px, black calc(100% - 24px), transparent);
}

.preview-track {
  display: flex;
  flex-shrink: 0;
  min-width: 100%;
  will-change: transform;
  transition: none !important;
}

.preview-track-left {
  animation: preview-scroll-left 45s linear infinite;
}

.preview-track-right {
  animation: preview-scroll-right 45s linear infinite;
}

.preview-marquee-wrapper:hover .preview-track {
  animation-play-state: paused;
}

@keyframes preview-scroll-left {
  0% { transform: translateX(0%); }
  100% { transform: translateX(-100%); }
}

@keyframes preview-scroll-right {
  0% { transform: translateX(-100%); }
  100% { transform: translateX(0%); }
}

@media (prefers-reduced-motion: reduce) {
  .preview-track {
    animation: none;
  }
}
</style>
