<template>
  <section class="space-y-5 rounded-3xl border border-theme-border bg-theme-surface p-5 shadow-2xl sm:p-7">
    <div class="space-y-2">
      <label for="article-author" class="text-xs font-bold uppercase tracking-wider text-theme-text">Author / source display</label>
      <input
        id="article-author"
        :value="authorDisplay"
        type="text"
        class="w-full rounded-2xl border border-theme-border bg-theme-bg px-4 py-3 text-sm text-theme-text outline-none transition placeholder:text-theme-muted focus:border-admin/50 focus:ring-1 focus:ring-admin/30"
        placeholder="Defaults to CandyCutz Team"
        @input="$emit('update:authorDisplay', $event.target.value)"
      />
    </div>

    <div>
      <h2 class="mb-3 text-xs font-bold uppercase tracking-wider text-theme-text">Publication status</h2>
      <div class="grid gap-3 sm:grid-cols-2">
        <button
          type="button"
          class="flex items-start gap-3 rounded-2xl border p-4 text-left transition"
          :class="isPublished ? 'border-emerald-500/50 bg-emerald-500/10' : 'border-theme-border bg-theme-bg hover:border-theme-border'"
          :aria-pressed="isPublished"
          @click="$emit('update:isPublished', true)"
        >
          <EyeIcon class="mt-0.5 h-5 w-5 shrink-0" :class="isPublished ? 'text-emerald-700 dark:text-emerald-400' : 'text-theme-muted'" />
          <span>
            <span class="block text-xs font-bold text-theme-text">Publish live</span>
            <span class="mt-1 block text-[11px] leading-relaxed text-theme-muted">Visible to clients on the public website.</span>
          </span>
        </button>
        <button
          type="button"
          class="flex items-start gap-3 rounded-2xl border p-4 text-left transition"
          :class="!isPublished ? 'border-amber-500/50 bg-amber-500/10' : 'border-theme-border bg-theme-bg hover:border-theme-border'"
          :aria-pressed="!isPublished"
          @click="$emit('update:isPublished', false)"
        >
          <EyeSlashIcon class="mt-0.5 h-5 w-5 shrink-0" :class="!isPublished ? 'text-amber-700 dark:text-amber-400' : 'text-theme-muted'" />
          <span>
            <span class="block text-xs font-bold text-theme-text">Save as draft</span>
            <span class="mt-1 block text-[11px] leading-relaxed text-theme-muted">Keep private until you publish it.</span>
          </span>
        </button>
      </div>
    </div>

    <div class="flex gap-3 border-t border-theme-border pt-4">
      <router-link to="/admin/blog" class="rounded-xl border border-theme-border px-4 py-3 text-xs font-bold text-theme-text transition hover:bg-theme-surface-subtle">
        Cancel
      </router-link>
      <button type="submit" :disabled="saving" class="flex-1 rounded-xl bg-gradient-to-r from-admin to-admin-light px-4 py-3 text-xs font-bold text-obsidian transition hover:shadow-lg hover:shadow-admin/20 disabled:opacity-50">
        {{ saving ? 'Saving article...' : isEditing ? 'Update article' : 'Save article' }}
      </button>
    </div>
  </section>
</template>

<script setup>
import { EyeIcon, EyeSlashIcon } from '@heroicons/vue/24/outline';

defineProps({
  authorDisplay: { type: String, default: '' },
  isPublished: { type: Boolean, default: false },
  saving: { type: Boolean, default: false },
  isEditing: { type: Boolean, default: false },
});

defineEmits(['update:authorDisplay', 'update:isPublished']);
</script>
