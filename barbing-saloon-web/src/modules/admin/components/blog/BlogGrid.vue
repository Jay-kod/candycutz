<template>
  <div>
    <!-- Grid of Articles -->
    <div 
      v-if="posts.length > 0"
      class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6"
    >
      <BlogCard
        v-for="post in posts"
        :key="post.id"
        :post="post"
        @edit="$emit('edit', $event)"
        @toggle-publish="$emit('togglePublish', $event)"
        @delete="$emit('delete', $event)"
      />
    </div>

    <!-- Empty State: Search Results -->
    <div 
      v-else-if="searchQuery"
      class="flex flex-col items-center justify-center py-20 px-4 text-center rounded-3xl border border-dashed border-theme-border bg-theme-surface backdrop-blur-sm"
    >
      <div class="h-16 w-16 rounded-2xl bg-theme-surface-subtle border border-theme-border flex items-center justify-center text-theme-muted mb-4">
        <MagnifyingGlassIcon class="h-8 w-8" />
      </div>
      <h3 class="font-display text-xl text-theme-text font-semibold mb-2">No Matching Articles</h3>
      <p class="text-sm text-theme-muted max-w-md mb-6">
        No articles matched your search query "<span class="text-theme-text font-medium">{{ searchQuery }}</span>". Try different keywords or clear the filter.
      </p>
      <button
        @click="$emit('reset')"
        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl border border-theme-border bg-theme-surface-subtle text-xs font-semibold text-theme-text hover:bg-theme-surface-subtle transition-colors"
      >
        <ArrowPathIcon class="h-4 w-4" />
        <span>Clear Search</span>
      </button>
    </div>

    <!-- Empty State: Drafts Queue -->
    <div 
      v-else-if="statusFilter === 'draft'"
      class="flex flex-col items-center justify-center py-20 px-4 text-center rounded-3xl border border-dashed border-theme-border bg-theme-surface backdrop-blur-sm"
    >
      <div class="h-16 w-16 rounded-2xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-amber-700 dark:text-amber-400 mb-4">
        <CheckCircleIcon class="h-8 w-8" />
      </div>
      <h3 class="font-display text-xl text-theme-text font-semibold mb-2">Drafts Queue Cleared</h3>
      <p class="text-sm text-theme-muted max-w-md mb-6">
        There are currently no unpublished drafts. All your articles are published live to the public blog.
      </p>
      <button
        @click="$emit('reset')"
        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl border border-theme-border bg-theme-surface-subtle text-xs font-semibold text-theme-text hover:bg-theme-surface-subtle transition-colors"
      >
        <span>View All Articles</span>
      </button>
    </div>

    <!-- Empty State: Zero Articles Overall -->
    <div 
      v-else
      class="flex flex-col items-center justify-center py-24 px-4 text-center rounded-3xl border border-dashed border-theme-border bg-theme-surface backdrop-blur-sm"
    >
      <div class="h-20 w-20 rounded-3xl bg-admin/10 border border-admin/20 flex items-center justify-center text-admin-dark dark:text-admin-light mb-5 shadow-[0_0_30px_rgba(255,103,0,0.15)]">
        <DocumentTextIcon class="h-10 w-10" />
      </div>
      <h3 class="font-display text-2xl text-theme-text font-semibold mb-2">No Articles Yet</h3>
      <p class="text-sm text-theme-muted max-w-md mb-6 leading-relaxed">
        Share grooming tips, saloon trends, haircut styling advice and announcements to connect with your clients.
      </p>
      <button
        @click="$emit('newPost')"
        class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-gradient-to-r from-admin to-admin-light text-obsidian text-xs font-bold shadow-[0_4px_25px_rgba(255,103,0,0.3)] hover:shadow-[0_6px_35px_rgba(255,103,0,0.45)] hover:scale-105 transition-all"
      >
        <PlusIcon class="h-4 w-4 stroke-[2.5]" />
        <span>Create First Article</span>
      </button>
    </div>
  </div>
</template>

<script setup>
import { 
  MagnifyingGlassIcon, 
  ArrowPathIcon, 
  CheckCircleIcon, 
  DocumentTextIcon, 
  PlusIcon 
} from '@heroicons/vue/24/outline';
import BlogCard from './BlogCard.vue';

defineProps({
  posts: {
    type: Array,
    required: true
  },
  searchQuery: {
    type: String,
    default: ''
  },
  statusFilter: {
    type: String,
    default: 'all'
  }
});

defineEmits(['edit', 'togglePublish', 'delete', 'reset', 'newPost']);
</script>

