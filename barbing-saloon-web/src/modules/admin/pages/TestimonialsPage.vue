<template>
  <AdminLayout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
      <!-- Loading Skeleton Preloader for Zero CLS -->
      <TestimonialsSkeleton v-if="isLoading" />

      <!-- Interactive Testimonials Moderation Content -->
      <div v-else class="space-y-6 animate-fade-in pb-10">
        <!-- 1. Luxury Control Header with Real-Time Clock -->
        <TestimonialsHeader
          v-model="search"
          :total-items="testimonials.length"
          :is-refreshing="isRefreshing"
          @refresh="loadTestimonials(true)"
        />

        <!-- 2. High-Level KPI Metric Cards -->
        <TestimonialsStats :stats="stats" />

        <!-- 3. Testimonial Flow Motion Controls (Speed & Direction) -->
        <TestimonialsFlowSettingsCard :testimonials="testimonials" />

        <!-- 4. Status Tabs, Services & Rating Filters -->
        <TestimonialsFilters
          v-model:activeStatusFilter="activeStatusFilter"
          v-model:activeServiceFilter="activeServiceFilter"
          v-model:activeRatingFilter="activeRatingFilter"
          v-model:sortOrder="sortOrder"
          :services="services"
          :total-items="testimonials.length"
          :pending-count="pendingCount"
          :approved-count="approvedCount"
          :featured-count="featuredCount"
        />

        <!-- 4b. Live Website Status & Bulk Moderation Bar -->
        <div
          class="flex flex-col gap-3 rounded-2xl border border-theme-border bg-theme-surface px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between shadow-sm"
        >
          <div class="flex flex-wrap items-center gap-2.5 text-xs">
            <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/25 bg-emerald-500/10 px-3 py-1 font-bold text-emerald-700 dark:text-emerald-400">
              <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
              {{ liveWebsiteCount }} Live on Website
            </span>
            <a
              href="/"
              target="_blank"
              rel="noopener noreferrer"
              class="inline-flex items-center gap-1 rounded-full border border-theme-border bg-theme-surface-subtle px-3 py-1 font-semibold text-theme-text transition hover:border-admin/40 hover:text-admin"
            >
              View Homepage ↗
            </a>
          </div>

          <div v-if="filteredTestimonials.length > 0" class="flex flex-wrap items-center gap-2">
            <button
              type="button"
              class="rounded-xl border border-theme-border bg-theme-surface-subtle px-3 py-1.5 text-xs font-semibold text-theme-text transition hover:border-admin/40 cursor-pointer"
              @click="allVisibleSelected ? clearSelection() : selectAllVisible()"
            >
              {{ allVisibleSelected ? 'Deselect All' : `Select All (${filteredTestimonials.length})` }}
            </button>
            <button
              v-if="selectedIds.size > 0"
              type="button"
              :disabled="isBulkDeleting"
              class="inline-flex items-center gap-1.5 rounded-xl bg-rose-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-sm transition hover:bg-rose-500 disabled:opacity-50 cursor-pointer"
              @click="bulkDeleteSelected"
            >
              {{ isBulkDeleting ? 'Deleting...' : `Delete Selected (${selectedIds.size})` }}
            </button>
          </div>
        </div>

        <!-- 5. Reviews Moderation List with Empty States -->
        <TestimonialsList
          :items="filteredTestimonials"
          :moderating-ids="moderatingIds"
          :selected-ids="selectedIds"
          :has-active-filters="hasActiveFilters"
          :search="search"
          :active-status-filter="activeStatusFilter"
          @toggle-approval="toggleApproval"
          @toggle-visibility="toggleWebsiteVisibility"
          @toggle-select="toggleSelect"
          @delete="deleteReview"
          @reset-filters="resetFilters"
        />
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, onMounted } from 'vue';
import AdminLayout from '@/portals/admin/layouts/AdminLayout.vue';
import TestimonialsHeader from '../components/testimonials/TestimonialsHeader.vue';
import TestimonialsStats from '../components/testimonials/TestimonialsStats.vue';
import TestimonialsFilters from '../components/testimonials/TestimonialsFilters.vue';
import TestimonialsList from '../components/testimonials/TestimonialsList.vue';
import TestimonialsSkeleton from '../components/testimonials/TestimonialsSkeleton.vue';
import TestimonialsFlowSettingsCard from '../components/TestimonialsFlowSettingsCard.vue';
import { useAdminTestimonials } from '../composables/useAdminTestimonials';

const {
  testimonials,
  services,
  isLoading,
  isRefreshing,
  moderatingIds,
  selectedIds,
  isBulkDeleting,
  search,
  activeStatusFilter,
  activeServiceFilter,
  activeRatingFilter,
  sortOrder,
  pendingCount,
  approvedCount,
  featuredCount,
  liveWebsiteCount,
  stats,
  filteredTestimonials,
  loadServices,
  loadTestimonials,
  toggleApproval,
  toggleWebsiteVisibility,
  deleteReview,
  toggleSelect,
  selectAllVisible,
  clearSelection,
  bulkDeleteSelected,
  resetFilters
} = useAdminTestimonials();

const allVisibleSelected = computed(() => {
  if (filteredTestimonials.value.length === 0) return false;
  return filteredTestimonials.value.every((item) => selectedIds.value.has(item.id));
});

const hasActiveFilters = computed(() => {
  return search.value.trim() !== '' || 
    activeStatusFilter.value !== 'all' || 
    activeServiceFilter.value !== 'all' || 
    activeRatingFilter.value !== 'all';
});

onMounted(() => {
  loadServices();
  loadTestimonials();
});
</script>

<style scoped>
.animate-fade-in {
  animation: fadeIn 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(8px); }
  to { opacity: 1; transform: translateY(0); }
}
</style>
