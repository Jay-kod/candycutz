<template>
  <div class="space-y-6">
    <!-- Header / Context -->
    <div class="flex items-center justify-between border-b border-theme-border pb-4">
      <div>
        <h3 class="text-sm font-bold text-theme-text">Hero Configuration</h3>
        <p class="text-xs text-theme-muted">Customise title, subtitle, cover photo, and overlay contrast for {{ pageLabel }}.</p>
      </div>
      <span class="inline-flex items-center rounded-lg border border-theme-border bg-theme-surface-subtle px-2.5 py-1 text-xs font-mono font-medium text-theme-text/70">
        {{ pageLabel }}
      </span>
    </div>

    <!-- Hero Title -->
    <div class="space-y-2">
      <label class="text-xs font-bold uppercase tracking-wider text-theme-muted">Headline Title</label>
      <input
        v-model="form.title"
        type="text"
        maxlength="180"
        required
        placeholder="e.g. Precision Cuts. Made for You."
        class="w-full rounded-xl border border-theme-border bg-theme-bg px-4 py-2.5 text-xs text-theme-text placeholder:text-theme-muted/60 outline-none transition-colors focus:border-[#FF6700]/50 focus:ring-1 focus:ring-[#FF6700]/30"
      />
    </div>

    <!-- Hero Subtitle -->
    <div class="space-y-2">
      <label class="text-xs font-bold uppercase tracking-wider text-theme-muted">Supporting Subtitle</label>
      <textarea
        v-model="form.subtitle"
        rows="3"
        maxlength="1000"
        placeholder="e.g. Expert barbers. Fresh fades. A better kind of barbershop experience."
        class="w-full rounded-xl border border-theme-border bg-theme-bg p-3.5 text-xs text-theme-text placeholder:text-theme-muted/60 outline-none transition-colors focus:border-[#FF6700]/50 focus:ring-1 focus:ring-[#FF6700]/30 resize-none leading-relaxed"
      ></textarea>
    </div>

    <!-- Hero Cover Image Upload & Thumbnail -->
    <div class="space-y-3 pt-2 border-t border-theme-border">
      <div class="flex items-center justify-between">
        <label class="text-xs font-bold uppercase tracking-wider text-theme-muted">Cover Image</label>
        <span v-if="previewImage" class="text-[11px] text-emerald-700 dark:text-emerald-400 font-mono">Custom photo active</span>
        <span v-else class="text-[11px] text-theme-muted font-mono">Using default gradient banner</span>
      </div>

      <div v-if="previewImage" class="relative rounded-xl border border-theme-border bg-theme-bg p-2 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3">
          <img
            :src="previewImage"
            alt="Hero thumbnail"
            class="h-12 w-20 rounded-lg object-cover border border-theme-border"
          />
          <div>
            <div class="text-xs font-semibold text-theme-text truncate max-w-[180px]">
              {{ selectedFile ? selectedFile.name : 'Uploaded Cover' }}
            </div>
            <div class="text-[10px] text-theme-muted font-mono">
              {{ selectedFile ? `${(selectedFile.size / 1024).toFixed(1)} KB` : 'Active on site' }}
            </div>
          </div>
        </div>

        <div class="flex items-center gap-2">
          <button
            type="button"
            @click="triggerFileInput"
            class="rounded-lg border border-theme-border bg-theme-surface-subtle px-2.5 py-1.5 text-[11px] font-semibold text-theme-text/70 hover:bg-theme-surface-subtle hover:text-theme-text transition-colors"
          >
            Replace
          </button>
          <button
            type="button"
            @click="$emit('clear-image')"
            class="rounded-lg border border-rose-500/20 bg-rose-500/10 p-1.5 text-rose-700 dark:text-rose-400 hover:bg-rose-500/20 transition-colors"
            title="Remove cover photo"
          >
            <TrashIcon class="h-4 w-4" />
          </button>
        </div>
      </div>

      <div
        v-else
        @click="triggerFileInput"
        class="border-2 border-dashed border-theme-border hover:border-[#FF6700]/50 rounded-xl p-5 flex flex-col items-center justify-center cursor-pointer transition-colors bg-theme-bg hover:bg-theme-bg group text-center"
      >
        <div class="h-9 w-9 rounded-full bg-theme-surface-subtle group-hover:bg-[#FF6700]/10 border border-theme-border flex items-center justify-center text-theme-muted group-hover:text-[#FF6700] mb-2 transition-colors">
          <PhotoIcon class="h-5 w-5" />
        </div>
        <div class="text-xs font-semibold text-theme-text">Click to upload cover image</div>
        <div class="text-[11px] text-theme-muted mt-0.5">JPEG, PNG, WebP up to 5MB</div>
      </div>

      <input
        ref="fileInputRef"
        type="file"
        accept="image/jpeg,image/png,image/webp"
        class="hidden"
        @change="handleFileChange"
      />
    </div>

    <!-- Overlay Color Picker -->
    <div class="space-y-2 pt-2 border-t border-theme-border">
      <div class="flex items-center justify-between">
        <label class="text-xs font-bold uppercase tracking-wider text-theme-muted">
          {{ isHome ? 'Hero Overlay Tone' : 'Overlay Color Tint' }}
        </label>
        <span class="inline-flex items-center gap-1.5 font-mono text-[11px] text-theme-text/70">
          <span class="h-2 w-2 rounded-full border border-theme-border" :style="{ backgroundColor: form.color }"></span>
          <span>{{ form.color }}</span>
        </span>
      </div>

      <div class="flex items-center gap-2">
        <div class="relative h-8 w-8 rounded-lg overflow-hidden border border-theme-border cursor-pointer shadow-sm shrink-0">
          <input
            v-model="form.color"
            type="color"
            aria-label="Pick overlay color"
            class="absolute -inset-2 w-12 h-12 cursor-pointer bg-transparent border-0"
          />
        </div>
        <input
          v-model="form.color"
          type="text"
          maxlength="7"
          placeholder="#D4AF37"
          aria-label="Overlay hex color"
          class="w-24 rounded-lg border border-theme-border bg-theme-bg px-2.5 py-1 text-xs font-mono font-bold text-theme-text uppercase focus:border-[#FF6700]/50 focus:outline-none"
        />
        <div class="flex flex-wrap items-center gap-1.5 ml-2">
          <button
            v-for="preset in (isHome ? homePresets : darkPresets)"
            :key="preset.value"
            type="button"
            @click="form.color = preset.value"
            class="h-6 w-6 rounded-md border border-theme-border hover:scale-110 transition-transform"
            :style="{ backgroundColor: preset.value }"
            :title="preset.label"
          ></button>
        </div>
      </div>
    </div>

    <!-- Overlay Opacity Slider -->
    <div class="space-y-3 pt-2 border-t border-theme-border">
      <div class="flex items-center justify-between">
        <label class="text-xs font-bold uppercase tracking-wider text-theme-muted">
          {{ isHome ? 'Gold Overlay Intensity' : 'Dark Overlay Contrast' }}
        </label>
        <span class="inline-flex items-center rounded-md border border-[#FF6700]/30 bg-[#FF6700]/10 px-2 py-0.5 text-[11px] font-bold font-mono text-[#FF6700]">
          {{ form.opacity }}%
        </span>
      </div>

      <input
        v-model.number="form.opacity"
        type="range"
        min="0"
        max="100"
        step="1"
        aria-label="Overlay opacity slider"
        class="w-full h-2 rounded-lg bg-theme-surface-subtle appearance-none cursor-pointer accent-[#FF6700]"
      />

      <div class="flex items-center justify-between text-[10px] text-theme-muted font-mono">
        <span>0% (Transparent)</span>
        <span>Default: {{ isHome ? '45%' : '76%' }}</span>
        <span>100% (Solid)</span>
      </div>
    </div>

    <!-- Header Height Slider -->
    <HeroHeightControl
      v-model="form.height"
      :is-home="isHome"
      input-id="page-heroes-height"
    />

    <!-- Reset Actions -->
    <div class="pt-3 border-t border-theme-border flex items-center justify-between">
      <button
        type="button"
        @click="$emit('reset-text')"
        class="text-xs font-semibold text-theme-muted hover:text-theme-text transition-colors"
      >
        Reset Copy to Defaults
      </button>

      <button
        v-if="previewImage"
        type="button"
        @click="$emit('clear-image')"
        class="text-xs font-semibold text-rose-700 dark:text-rose-400 hover:text-rose-700 transition-colors"
      >
        Remove Cover Image
      </button>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { PhotoIcon, TrashIcon } from '@heroicons/vue/24/outline';
import { DEFAULT_OVERLAY_PRESETS } from '@/core/utils/heroOverlay';
import HeroHeightControl from '@/shared/ui/HeroHeightControl.vue';

const props = defineProps({
  form: {
    type: Object,
    required: true
  },
  selectedFile: {
    type: Object,
    default: null
  },
  previewImage: {
    type: String,
    default: ''
  },
  pageLabel: {
    type: String,
    required: true
  }
});

const emit = defineEmits(['select-image', 'clear-image', 'reset-text']);

const isHome = computed(() => (props.pageLabel || '').toLowerCase() === 'home');
const homePresets = DEFAULT_OVERLAY_PRESETS;
const darkPresets = [
  { label: 'Obsidian', value: '#111827' },
  { label: 'Dark Onyx', value: '#0D0D0D' },
  { label: 'Luxury Gold', value: '#D4AF37' },
  { label: 'Emerald', value: '#059669' }
];

const fileInputRef = ref(null);

const triggerFileInput = () => {
  if (fileInputRef.value) {
    fileInputRef.value.click();
  }
};

const handleFileChange = (e) => {
  const file = e.target.files?.[0] || null;
  if (file) {
    emit('select-image', file);
  }
};
</script>
