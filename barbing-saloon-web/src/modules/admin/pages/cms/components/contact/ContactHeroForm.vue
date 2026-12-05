<template>
  <div class="relative overflow-hidden rounded-2xl border border-theme-border bg-theme-surface p-6 lg:p-8 shadow-xl">
    <!-- Section Header -->
    <div class="flex items-center justify-between pb-6 mb-6 border-b border-theme-border">
      <div class="flex items-center gap-3.5">
        <div class="h-10 w-10 rounded-xl bg-admin/15 border border-admin/30 flex items-center justify-center text-admin-dark dark:text-admin-light shadow-[0_0_15px_rgba(255,103,0,0.15)]">
          <PhotoIcon class="h-5 w-5" />
        </div>
        <div>
          <h2 class="font-display text-xl text-theme-text tracking-tight">Contact Header & Hero Cover</h2>
          <p class="text-xs text-theme-muted mt-0.5">Title, introduction prompt, studio hero cover photography, and lighting overlay dim.</p>
        </div>
      </div>
      <span class="hidden sm:inline-flex items-center px-2.5 py-1 rounded-md text-[10px] font-mono uppercase tracking-wider bg-theme-bg border border-theme-border text-theme-muted">
        Section 01
      </span>
    </div>

    <div class="grid lg:grid-cols-2 gap-8">
      <!-- Left: Form Inputs & Image Controller -->
      <div class="space-y-5">
        <div class="space-y-2">
          <div class="flex items-center justify-between">
            <label class="block text-xs font-bold uppercase tracking-wider text-theme-muted">
              Page Main Headline
            </label>
            <span class="text-[10px] font-mono text-theme-muted">
              {{ (content.contact_title || '').length }} chars
            </span>
          </div>
          <input 
            v-model="content.contact_title" 
            type="text" 
            placeholder="e.g. Talk to CandyCutz" 
            class="w-full rounded-xl border border-theme-border bg-theme-bg px-4 py-3 text-base font-display text-theme-text placeholder:text-theme-muted/60 focus:border-admin/60 focus:bg-theme-surface-subtle focus:ring-2 focus:ring-admin/15 transition-all outline-none"
          />
        </div>

        <div class="space-y-2">
          <div class="flex items-center justify-between">
            <label class="block text-xs font-bold uppercase tracking-wider text-theme-muted">
              Page Introductory Description
            </label>
            <span class="text-[10px] font-mono text-theme-muted">
              {{ (content.contact_subtitle || '').length }} chars
            </span>
          </div>
          <textarea 
            v-model="content.contact_subtitle" 
            rows="3" 
            placeholder="Use the form to ask a question, request availability, or start a booking conversation..." 
            class="w-full rounded-xl border border-theme-border bg-theme-bg px-4 py-3 text-xs sm:text-sm text-theme-text/80 placeholder:text-theme-muted/60 focus:border-admin/60 focus:bg-theme-surface-subtle focus:ring-2 focus:ring-admin/15 transition-all outline-none resize-none leading-relaxed"
          ></textarea>
        </div>

        <!-- Cover Photo Upload & Overlay Controls -->
        <div class="rounded-xl border border-theme-border bg-theme-surface-subtle p-4 space-y-4">
          <div class="space-y-2">
            <label class="block text-xs font-bold uppercase tracking-wider text-theme-muted">
              Hero Cover Image
            </label>
            <input 
              ref="imageInput"
              type="file" 
              accept="image/jpeg,image/png,image/webp" 
              class="w-full rounded-xl border border-theme-border bg-theme-bg px-4 py-2.5 text-xs text-theme-text file:mr-3 file:rounded-lg file:border-0 file:bg-admin/20 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-admin-dark file:dark:text-admin-light transition-all"
              @change="onFileChange" 
            />
            <p class="text-[11px] text-theme-muted">Upload JPG, PNG, or WEBP up to 5MB. Appears behind the public hero title.</p>
          </div>

          <!-- Opacity Slider -->
          <div class="space-y-3 pt-2 border-t border-theme-border">
            <div class="flex items-center justify-between">
              <label class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-theme-muted">
                <AdjustmentsHorizontalIcon class="h-3.5 w-3.5 text-admin-dark dark:text-admin-light" />
                Image Overlay Opacity
              </label>
              <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-mono font-bold bg-admin/15 text-admin-dark dark:text-admin-light border border-admin/30">
                {{ modelHeroOpacity }}%
              </span>
            </div>

            <div class="flex items-center gap-3">
              <input 
                v-model.number="modelHeroOpacity"
                type="range" 
                min="0" 
                max="100" 
                class="w-full h-2 rounded-lg bg-theme-surface-subtle appearance-none cursor-pointer accent-[#FF6700]"
              />
              <span class="text-xs font-mono text-theme-muted w-12 text-right">{{ modelHeroOpacity }}%</span>
            </div>

            <!-- Presets -->
            <div class="flex flex-wrap items-center gap-1.5 pt-1">
              <span class="text-[10px] uppercase tracking-wider font-semibold text-theme-muted mr-1">Presets:</span>
              <button
                v-for="preset in [25, 50, 76, 85, 90, 100]"
                :key="preset"
                type="button"
                @click="modelHeroOpacity = preset"
                class="px-2 py-0.5 rounded text-[10px] font-mono border transition-all"
                :class="modelHeroOpacity === preset 
                  ? 'bg-admin text-obsidian font-bold border-admin' 
                  : 'bg-theme-surface-subtle text-theme-muted border-theme-border hover:bg-theme-surface-subtle hover:text-theme-text'"
              >
                {{ preset }}%
              </button>
            </div>
          </div>

          <!-- Header Height Control -->
          <HeroHeightControl
            v-model="modelHeroHeight"
            tone="theme"
            input-id="contact-hero-height"
          />

          <!-- Remove Image Button -->
          <button 
            v-if="previewImage"
            type="button"
            @click="$emit('clear-image')"
            class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-rose-700 dark:text-rose-400 bg-rose-500/10 border border-rose-500/20 hover:bg-rose-500/20 transition-all"
          >
            <TrashIcon class="h-3.5 w-3.5" />
            <span>Remove Cover Image (Revert to Default)</span>
          </button>
        </div>
      </div>

      <!-- Right: Live Component Preview -->
      <div class="space-y-3">
        <div class="flex items-center justify-between">
          <span class="text-xs font-bold uppercase tracking-wider text-theme-muted flex items-center gap-1.5">
            <EyeIcon class="h-3.5 w-3.5 text-admin-dark dark:text-admin-light" />
            Live Component Simulation
          </span>
          <span class="text-[10px] font-mono text-theme-muted">PageHero Component</span>
        </div>

        <div class="rounded-2xl border border-theme-border bg-theme-bg p-4 sm:p-6 overflow-hidden shadow-inner">
          <PageHero
            page-key="contact"
            :fallback-title="content.contact_title || 'Talk to CandyCutz'"
            :fallback-subtitle="content.contact_subtitle || 'Use the form to ask a question, request availability, or start a booking conversation.'"
            :background-image="previewImage"
            :overlay-opacity="modelHeroOpacity"
            :hero-height="modelHeroHeight"
            :load-settings="false"
          />
        </div>
        <p class="text-[11px] text-theme-muted italic">
          This preview uses the identical PageHero component rendered on your public website.
        </p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { 
  PhotoIcon, 
  AdjustmentsHorizontalIcon, 
  TrashIcon, 
  EyeIcon 
} from '@heroicons/vue/24/outline';
import PageHero from '@/shared/ui/PageHero.vue';
import HeroHeightControl from '@/shared/ui/HeroHeightControl.vue';
import { DEFAULT_PAGE_HERO_HEIGHT } from '@/core/utils/heroHeight';

const props = defineProps({
  content: {
    type: Object,
    required: true
  },
  heroOpacity: {
    type: Number,
    default: 76
  },
  heroHeight: {
    type: Number,
    default: DEFAULT_PAGE_HERO_HEIGHT
  },
  previewImage: {
    type: String,
    default: ''
  }
});

const emit = defineEmits(['update:heroOpacity', 'update:heroHeight', 'image-selected', 'clear-image']);

const imageInput = ref(null);

const modelHeroOpacity = computed({
  get: () => props.heroOpacity,
  set: (val) => emit('update:heroOpacity', val)
});

const modelHeroHeight = computed({
  get: () => props.heroHeight,
  set: (val) => emit('update:heroHeight', val)
});

const onFileChange = (e) => {
  const file = e.target.files?.[0];
  if (file) {
    emit('image-selected', file);
  }
};

defineExpose({
  imageInput
});
</script>

