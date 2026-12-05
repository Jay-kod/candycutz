<template>
  <section class="space-y-6 rounded-3xl border border-theme-border bg-theme-surface p-5 shadow-2xl sm:p-7">
    <div class="space-y-2">
      <div class="flex items-center justify-between gap-3">
        <label for="article-title" class="text-xs font-bold uppercase tracking-wider text-theme-text">Article title <span class="text-admin-dark dark:text-admin-light">*</span></label>
        <span class="text-[11px] font-mono" :class="title.length > 70 ? 'text-amber-700 dark:text-amber-400' : 'text-theme-muted'">{{ title.length }} / 70</span>
      </div>
      <input
        id="article-title"
        :value="title"
        type="text"
        required
        class="w-full rounded-2xl border border-theme-border bg-theme-bg px-4 py-3.5 text-base text-theme-text outline-none transition placeholder:text-theme-muted focus:border-admin/50 focus:ring-1 focus:ring-admin/30"
        placeholder="Write a clear, engaging article title"
        @input="$emit('update:title', $event.target.value)"
      />
      <p class="flex items-center gap-2 truncate pt-1 text-[11px] text-theme-muted">
        <LinkIcon class="h-3.5 w-3.5 shrink-0 text-admin-dark dark:text-admin-light" />
        <span class="shrink-0 text-theme-muted">Preview slug:</span>
        <span class="truncate font-mono text-theme-text">{{ previewSlug }}</span>
      </p>
    </div>

    <div class="space-y-2">
      <div class="flex items-center justify-between gap-3">
        <label for="article-excerpt" class="text-xs font-bold uppercase tracking-wider text-theme-text">Excerpt / brief summary</label>
        <span class="text-[11px] font-mono text-theme-muted">{{ excerpt.length }} / 160</span>
      </div>
      <textarea
        id="article-excerpt"
        :value="excerpt"
        rows="3"
        class="w-full resize-none rounded-2xl border border-theme-border bg-theme-bg px-4 py-3 text-sm leading-relaxed text-theme-text outline-none transition placeholder:text-theme-muted focus:border-admin/50 focus:ring-1 focus:ring-admin/30"
        placeholder="A short summary shown on public blog cards and social previews..."
        @input="$emit('update:excerpt', $event.target.value)"
      ></textarea>
    </div>
  </section>
</template>

<script setup>
import { LinkIcon } from '@heroicons/vue/24/outline';

defineProps({
  title: { type: String, default: '' },
  excerpt: { type: String, default: '' },
  previewSlug: { type: String, default: '' },
});

defineEmits(['update:title', 'update:excerpt']);
</script>
